<?php

namespace App\Services;

use App\Enums\CorrectionStatus;
use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Models\ChartOfAccount;
use App\Models\Transaction;
use App\Models\TransactionCorrection;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Fase 4 Butir 1 (PRD workflow C, rule 13–15, 17) — mekanisme koreksi
 * transaksi posted dengan persetujuan Kepala Sekolah.
 *
 * Keputusan C2: koreksi hanya untuk transaksi bertipe 'umum'. Transaksi
 * spp_tunai / spp_transfer ditolak (pembatalan pembayaran SPP akan
 * tersedia pada pembaruan berikutnya, butir terpisah karena
 * payments.status di MySQL adalah ENUM).
 *
 * Prinsip:
 * - Jurnal yang sudah diposting tidak pernah diubah. Koreksi diterapkan
 *   sebagai transaksi baru bertipe 'koreksi': jurnal pembalik (debit/
 *   kredit ditukar) dan, bila ada data_after, jurnal pengganti.
 * - Tanggal jurnal pembalik dan pengganti = tanggal persetujuan (hari
 *   persetujuan), bukan tanggal transaksi asal. Catatan: perilaku ini
 *   perlu dikonfirmasi bendahara sekolah dan disesuaikan saat fitur
 *   tutup buku dikerjakan.
 * - Semua mutasi dalam satu DB::transaction dengan lockForUpdate pada
 *   baris transaksi asal, termasuk penegakan "satu pengajuan aktif per
 *   transaksi" dan "tidak ada koreksi baru setelah koreksi disetujui".
 */
class CorrectionService
{
    /**
     * Pesan untuk transaksi SPP: pembatalan pembayaran adalah butir
     * tersendiri (C1) dan ditunda karena payments.status MySQL ENUM.
     */
    public const SPP_MESSAGE = 'Pembatalan pembayaran SPP akan tersedia pada pembaruan berikutnya.';

    /**
     * Alasan sebuah transaksi TIDAK bisa diajukan koreksi, atau null bila
     * bisa. Dipakai service (backend) dan UI (tooltip/alasan tombol
     * nonaktif) supaya tidak ada logika ganda.
     */
    public function assessProposable(Transaction $transaction): ?string
    {
        if ($transaction->status !== TransactionStatus::Posted) {
            return 'Hanya transaksi yang sudah diposting yang dapat dikoreksi.';
        }

        if ($transaction->isSpp()) {
            return self::SPP_MESSAGE;
        }

        if ($transaction->transaction_type === 'koreksi' && $transaction->isReversal()) {
            return 'Transaksi pembalik hasil koreksi tidak dapat dikoreksi lagi.';
        }

        // Tipe 'koreksi' yang berperan sebagai pengganti boleh dikoreksi
        // seperti transaksi biasa (mulai pemeriksaan di bawah).

        if ($transaction->corrections()->where('status', CorrectionStatus::Diajukan->value)->exists()) {
            return 'Masih ada pengajuan koreksi yang menunggu persetujuan untuk transaksi ini.';
        }

        if ($transaction->corrections()->where('status', CorrectionStatus::Disetujui->value)->exists()) {
            return 'Transaksi ini sudah pernah dikoreksi dan disetujui; tidak dapat diajukan koreksi lagi.';
        }

        return null;
    }

    /**
     * Bendahara mengajukan koreksi transaksi posted bertipe 'umum'.
     *
     * $dataAfter nullable: null = koreksi pembatalan murni (hanya jurnal
     * pembalik). Bila diisi, berisi keterangan, nominal, akun debit, akun
     * kredit pengganti (tanggal ditetapkan saat disetujui).
     */
    public function propose(Transaction $transaction, ?array $dataAfter, string $reason, User $bendahara): TransactionCorrection
    {
        if ($bendahara->role !== Role::Bendahara) {
            throw new RuntimeException('Hanya Bendahara yang dapat mengajukan koreksi transaksi.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan koreksi wajib diisi.',
            ]);
        }

        if ($dataAfter !== null) {
            $dataAfter = $this->validateDataAfter($dataAfter);
        }

        return DB::transaction(function () use ($transaction, $dataAfter, $reason, $bendahara) {
            // Kunci baris transaksi: semua pemeriksaan dan penulisan
            // pengajuan untuk transaksi ini terjadi di bawah kunci yang
            // sama, jadi dua pengajuan bersamaan tidak mungkin lolos.
            $t = Transaction::whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $block = $this->assessProposable($t);

            if ($block !== null) {
                throw new RuntimeException($block);
            }

            $correction = TransactionCorrection::create([
                'transaction_id' => $t->getKey(),
                'reason' => $reason,
                'data_before' => [
                    'transaction_number' => $t->transaction_number,
                    'transaction_type' => $t->transaction_type,
                    'transaction_date' => $t->transaction_date->format('Y-m-d'),
                    'description' => (string) $t->description,
                    'amount' => (string) $t->amount,
                    'debit_account_id' => $t->debit_account_id,
                    'credit_account_id' => $t->credit_account_id,
                ],
                'data_after' => $dataAfter,
                'status' => CorrectionStatus::Diajukan,
                'proposed_by' => $bendahara->id,
            ]);

            AuditLogger::log(
                'propose_correction',
                $correction,
                'Mengajukan koreksi transaksi '.$t->transaction_number.' oleh '.$bendahara->name.'. Alasan: '.$reason,
                $bendahara,
            );

            return $correction;
        });
    }

    /**
     * Kepala Sekolah menyetujui koreksi: dibuat jurnal pembalik dan
     * (bila ada data_after) jurnal pengganti, semua tanggal hari ini,
     * semua dalam satu transaksi database. Transaksi asal tidak disentuh.
     */
    public function approve(TransactionCorrection $correction, User $kepala): TransactionCorrection
    {
        $this->assertReviewer($correction, $kepala);

        return DB::transaction(function () use ($correction, $kepala) {
            $c = TransactionCorrection::whereKey($correction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $c->isPending()) {
                throw new RuntimeException('Pengajuan koreksi ini sudah tidak menunggu persetujuan.');
            }

            // Kunci transaksi asal juga (nomor bukti baru dihitung dari
            // max sequence bulan berjalan di bawah kunci yang sama).
            $t = Transaction::whereKey($c->transaction_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($t->status !== TransactionStatus::Posted) {
                throw new RuntimeException('Transaksi asal sudah tidak posted; koreksi dibatalkan.');
            }

            $accounting = app(AccountingService::class);
            $today = now()->toDateString();

            // 1) Jurnal pembalik: akun debit/kredit ditukar, nominal sama,
            //    keterangan memuat nomor bukti asal.
            $reversal = $accounting->create([
                'transaction_type' => 'koreksi',
                'transaction_date' => $today,
                'description' => 'Pembalik '.$t->transaction_number.' — koreksi disetujui: '.$c->reason,
                'amount' => (string) $t->amount,
                'debit_account_id' => $t->credit_account_id,
                'credit_account_id' => $t->debit_account_id,
            ], $kepala);

            $reversal = $accounting->post($reversal, $kepala);

            // 2) Jurnal pengganti bila koreksi mengubah nilai.
            $replacement = null;

            if ($c->data_after !== null) {
                $replacement = $accounting->create([
                    'transaction_type' => 'koreksi',
                    'transaction_date' => $today,
                    'description' => 'Pengganti '.$t->transaction_number.' — koreksi disetujui: '.$c->reason,
                    'amount' => $c->data_after['amount'],
                    'debit_account_id' => $c->data_after['debit_account_id'],
                    'credit_account_id' => $c->data_after['credit_account_id'],
                ], $kepala);

                $replacement = $accounting->post($replacement, $kepala);
            }

            $c->status = CorrectionStatus::Disetujui;
            $c->reviewed_by = $kepala->id;
            $c->reviewed_at = now();
            $c->reversal_transaction_id = $reversal->getKey();
            $c->replacement_transaction_id = $replacement?->getKey();
            $c->save();

            AuditLogger::log(
                'approve_correction',
                $c,
                'Menyetujui koreksi transaksi '.$t->transaction_number
                .'. Jurnal pembalik '.$reversal->transaction_number
                .($replacement !== null ? ', jurnal pengganti '.$replacement->transaction_number : '')
                .'.',
                $kepala,
            );

            return $c->fresh();
        });
    }

    /**
     * Kepala Sekolah menolak koreksi. Transaksi tetap memakai data lama;
     * tidak ada jurnal baru.
     */
    public function reject(TransactionCorrection $correction, User $kepala, string $reason): TransactionCorrection
    {
        $this->assertReviewer($correction, $kepala);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($correction, $kepala, $reason) {
            $c = TransactionCorrection::whereKey($correction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $c->isPending()) {
                throw new RuntimeException('Pengajuan koreksi ini sudah tidak menunggu persetujuan.');
            }

            $number = $c->transaction?->transaction_number ?? '#'.$c->transaction_id;

            $c->status = CorrectionStatus::Ditolak;
            $c->reviewed_by = $kepala->id;
            $c->reviewed_at = now();
            $c->rejection_reason = $reason;
            $c->save();

            AuditLogger::log(
                'reject_correction',
                $c,
                'Menolak koreksi transaksi '.$number.'. Alasan: '.$reason,
                $kepala,
            );

            return $c->fresh();
        });
    }

    // ---------------------------------------------------------------------
    // Validasi & guard internal
    // ---------------------------------------------------------------------

    /**
     * Peninjau wajib Kepala Sekolah dan bukan pengaju (bendahara tidak
     * dapat menyetujui koreksinya sendiri).
     */
    protected function assertReviewer(TransactionCorrection $correction, User $reviewer): void
    {
        if ($reviewer->role !== Role::KepalaSekolah) {
            throw new RuntimeException('Hanya Kepala Sekolah yang dapat meninjau koreksi transaksi.');
        }

        if ((int) $reviewer->id === (int) $correction->proposed_by) {
            throw new RuntimeException('Bendahara tidak dapat menyetujui koreksinya sendiri.');
        }
    }

    /**
     * Validasi backend data pengganti: nominal > 0 (bccomp), akun debit
     * dan kredit aktif dan berbeda, keterangan wajib. Jurnal pengganti
     * dua baris dengan nominal sama otomatis seimbang; keseimbangan
     * ditegakkan lagi AccountingService::post saat disetujui.
     *
     * @return array{description: string, amount: string, debit_account_id: int, credit_account_id: int}
     */
    protected function validateDataAfter(array $dataAfter): array
    {
        $validated = validator($dataAfter, [
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'debit_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'credit_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
        ], [
            'description.required' => 'Keterangan pengganti wajib diisi.',
            'description.max' => 'Keterangan pengganti terlalu panjang (maksimal 1000 karakter).',
            'amount.required' => 'Nominal pengganti wajib diisi.',
            'amount.numeric' => 'Nominal pengganti harus berupa angka.',
            'amount.gt' => 'Nominal pengganti harus lebih besar dari nol.',
            'debit_account_id.required' => 'Akun Debit pengganti wajib dipilih.',
            'credit_account_id.required' => 'Akun Kredit pengganti wajib dipilih.',
        ])->validate();

        if (bccomp((string) $validated['amount'], '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pengganti harus lebih besar dari nol.',
            ]);
        }

        if ((int) $validated['debit_account_id'] === (int) $validated['credit_account_id']) {
            throw ValidationException::withMessages([
                'credit_account_id' => 'Akun debit dan akun kredit pengganti tidak boleh sama.',
            ]);
        }

        foreach (['debit_account_id' => 'Akun Debit', 'credit_account_id' => 'Akun Kredit'] as $key => $label) {
            $account = ChartOfAccount::find($validated[$key]);

            if ($account === null || ! $account->is_active) {
                throw ValidationException::withMessages([
                    $key => $label.' pengganti tidak aktif. Pilih akun lain yang aktif.',
                ]);
            }
        }

        return [
            'description' => $validated['description'],
            'amount' => (string) $validated['amount'],
            'debit_account_id' => (int) $validated['debit_account_id'],
            'credit_account_id' => (int) $validated['credit_account_id'],
        ];
    }
}
