<?php

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\PeriodClosing;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Fase 3 Butir 2 (PRD F09 dan F10) — pencatatan transaksi keuangan
 * dan posting jurnal.
 *
 * Semua mutasi transaksi HARUS lewat service ini (bukan mass update
 * query), supaya guard status di model, penomoran bukti, jurnal
 * seimbang, dan audit trail selalu terjaga.
 */
class AccountingService
{
    /** Percobaan maksimal bila nomor bukti bentrok unique (kompetisi antar proses). */
    public const MAX_NUMBER_ATTEMPTS = 5;

    /**
     * Jenis transaksi yang dikenal (PRD F09: umum + penerimaan SPP tunai/
     * transfer). 'koreksi' dipakai transaksi pembalik/pengganti hasil
     * koreksi yang disetujui (Fase 4 Butir 1) — dibuat hanya oleh
     * CorrectionService lewat jalur create+post yang sama.
     */
    public const TRANSACTION_TYPES = ['umum', 'spp_tunai', 'spp_transfer', 'koreksi'];

    // ---------------------------------------------------------------------
    // Validasi
    // ---------------------------------------------------------------------

    protected function validate(array $data): array
    {
        $validated = validator($data, [
            'transaction_type' => ['required', 'string', 'in:'.implode(',', self::TRANSACTION_TYPES)],
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'debit_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'credit_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'payment_id' => ['nullable', 'integer', 'exists:payments,id'],
        ])->validate();

        if ($validated['debit_account_id'] === $validated['credit_account_id']) {
            throw ValidationException::withMessages([
                'credit_account_id' => 'Akun debit dan akun kredit tidak boleh sama.',
            ]);
        }

        foreach (['debit_account_id' => 'Akun Debit', 'credit_account_id' => 'Akun Kredit'] as $key => $label) {
            $account = ChartOfAccount::find($validated[$key]);
            if (! $account || ! $account->is_active) {
                throw ValidationException::withMessages([
                    $key => $label.' tidak aktif. Pilih akun lain yang aktif.',
                ]);
            }
        }

        return $validated;
    }

    // ---------------------------------------------------------------------
    // Create
    // ---------------------------------------------------------------------

    /**
     * Fase 3 (PRD v1.4 F09) — simpan SPP Tunai sebagai Draft.
     * Berbeda dengan recordSppCashPayment (langsung posted), ini menyimpan
     * draft dulu. Posting dilakukan via post() yang sudah ada.
     * invoice_id disimpan di field description sementara sampai posting.
     */
    public function createSppDraft(array $data, User $user, int $invoiceId): Transaction
    {
        $validated = $this->validate($data);

        return DB::transaction(function () use ($validated, $user, $invoiceId) {
            $transaction = $this->persistWithUniqueNumber(function () use ($validated, $user, $invoiceId) {
                $t = new Transaction;
                $t->fill([
                    'transaction_type'  => $validated['transaction_type'],
                    'transaction_date'  => $validated['transaction_date'],
                    'description'       => $validated['description'],
                    'amount'            => $validated['amount'],
                    'status'            => TransactionStatus::Draft,
                    'debit_account_id'  => $validated['debit_account_id'],
                    'credit_account_id' => $validated['credit_account_id'],
                    'payment_id'        => null, // belum ada payment; dibuat saat Posting
                    'created_by'        => $user->id,
                ]);
                // Simpan invoice_id di meta sementara lewat description JSON.
                // Simpan invoice_id sebagai notes — gunakan kolom description dgn prefix khusus.
                // Lebih bersih: simpan di transaction table langsung. Gunakan description yg sudah ada.
                return $t;
            });

            // Simpan invoice_id di properties untuk Posting (lewat memo di description).
            // Karena tidak ada kolom khusus, encode di description: "[INV:{id}] deskripsi"
            $transaction->description = "[INV:{$invoiceId}] ".$transaction->description;
            $transaction->save();

            AuditLogger::log(
                'create_spp_draft',
                $transaction,
                "Draft SPP tunai {$transaction->transaction_number} untuk tagihan #{$invoiceId} sebesar Rp ".number_format((float) $transaction->amount, 0, ',', '.'),
                $user,
            );

            return $transaction;
        });
    }

    public function create(array $data, User $user): Transaction
    {
        $validated = $this->validate($data);

        // Guard: periode tertutup (PRD v1.5 F12)
        if (app(\App\Services\PeriodClosingService::class)->isDateInClosedPeriod($validated['transaction_date'])) {
            throw ValidationException::withMessages([
                'transaction_date' => 'Periode '.substr($validated['transaction_date'], 0, 7).' sudah ditutup. Transaksi tidak dapat dibuat pada periode tertutup.',
            ]);
        }

        return DB::transaction(function () use ($validated, $user) {
            $transaction = $this->persistWithUniqueNumber(function () use ($validated, $user) {
                $transaction = new Transaction;
                $transaction->fill([
                    'transaction_type' => $validated['transaction_type'],
                    'transaction_date' => $validated['transaction_date'],
                    'description' => $validated['description'],
                    'amount' => $validated['amount'],
                    'status' => TransactionStatus::Draft,
                    'debit_account_id' => $validated['debit_account_id'],
                    'credit_account_id' => $validated['credit_account_id'],
                    'payment_id' => $validated['payment_id'] ?? null,
                    'created_by' => $user->id,
                ]);

                return $transaction;
            });

            AuditLogger::log(
                'create_transaction',
                $transaction,
                'Mencatat transaksi '.$transaction->transaction_number.' ('.TransactionStatus::Draft->label()
                .') sebesar Rp '.number_format((float) $transaction->amount, 0, ',', '.')
                .' oleh '.$user->name.'.',
                $user,
            );

            return $transaction;
        });
    }

    // ---------------------------------------------------------------------
    // Update (hanya draft)
    // ---------------------------------------------------------------------

    public function update(Transaction $transaction, array $data, User $user): Transaction
    {
        $this->assertNotSpp($transaction, 'diubah');

        if ($transaction->status !== TransactionStatus::Draft) {
            throw new RuntimeException(
                'Transaksi '.$transaction->transaction_number.' sudah diposting dan tidak dapat diubah. Gunakan mekanisme koreksi transaksi.'
            );
        }

        $validated = $this->validate($data);

        // Guard: periode tertutup (PRD v1.5 F12)
        $closingService = app(\App\Services\PeriodClosingService::class);
        if ($closingService->isDateInClosedPeriod($transaction->transaction_date)) {
            throw ValidationException::withMessages([
                'transaction_date' => 'Periode transaksi sudah ditutup. Transaksi tidak dapat diubah.',
            ]);
        }
        if ($closingService->isDateInClosedPeriod($validated['transaction_date'])) {
            throw ValidationException::withMessages([
                'transaction_date' => 'Periode '.substr($validated['transaction_date'], 0, 7).' sudah ditutup. Tidak dapat memindahkan transaksi ke periode tertutup.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $validated, $user) {
            // Ambil ulang dengan kunci supaya transaksi yang baru saja
            // diposting proses lain tidak bisa diubah di sini.
            $t = Transaction::whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($t->status !== TransactionStatus::Draft) {
                throw new RuntimeException(
                    'Transaksi '.$t->transaction_number.' sudah diposting dan tidak dapat diubah. Gunakan mekanisme koreksi transaksi.'
                );
            }

            // Bila bulan tanggal berubah, nomor bukti dibuat ulang sesuai
            // bulan baru (nomor posted tidak pernah berubah; di atas sudah
            // ditolak). Nomor baru juga dijaga unik dengan retry savepoint.
            $monthChanged = Carbon::parse($t->transaction_date)->format('Ym')
                !== Carbon::parse($validated['transaction_date'])->format('Ym');

            $t = $this->persistWithUniqueNumber(
                function () use ($t, $validated) {
                    $t->fill([
                        'transaction_type' => $validated['transaction_type'],
                        'transaction_date' => $validated['transaction_date'],
                        'description' => $validated['description'],
                        'amount' => $validated['amount'],
                        'debit_account_id' => $validated['debit_account_id'],
                        'credit_account_id' => $validated['credit_account_id'],
                        'payment_id' => $validated['payment_id'] ?? null,
                    ]);

                    return $t;
                },
                $monthChanged ? $validated['transaction_date'] : null,
            );

            AuditLogger::log(
                'update_transaction',
                $t,
                'Mengubah transaksi draft '.$t->transaction_number
                .' sebesar Rp '.number_format((float) $t->amount, 0, ',', '.')
                .' oleh '.$user->name.'.',
                $user,
            );

            return $t;
        });
    }

    // ---------------------------------------------------------------------
    // Post (draft -> posted + jurnal)
    // ---------------------------------------------------------------------

    /**
     * Posting transaksi draft: membuat jurnal dua baris seimbang lalu
     * mengunci transaksi (status posted). Posting kedua kali ditolak.
     *
     * Semua dalam satu DB::transaction; baris transaksi dikunci
     * (lockForUpdate) dan semua syarat dicek ulang di dalam kunci.
     */
    public function post(Transaction $transaction, User $user): Transaction
    {
        return DB::transaction(function () use ($transaction, $user) {
            $t = Transaction::whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($t->status !== TransactionStatus::Draft) {
                throw new RuntimeException(
                    'Transaksi '.$t->transaction_number.' sudah diposting dan tidak dapat diposting lagi.'
                );
            }

            // Guard: periode tertutup (PRD v1.5 F12)
            if (app(\App\Services\PeriodClosingService::class)->isDateInClosedPeriod($t->transaction_date)) {
                throw new RuntimeException(
                    'Periode '.PeriodClosing::monthFrom($t->transaction_date).' sudah ditutup. Transaksi '.$t->transaction_number.' tidak dapat diposting.'
                );
            }

            $this->assertPostable($t);

            $debitAccount = ChartOfAccount::whereKey($t->debit_account_id)->lockForUpdate()->firstOrFail();
            $creditAccount = ChartOfAccount::whereKey($t->credit_account_id)->lockForUpdate()->firstOrFail();

            if (! $debitAccount->is_active || ! $creditAccount->is_active) {
                throw new RuntimeException(
                    'Transaksi '.$t->transaction_number.' tidak dapat diposting: akun debit atau akun kredit sudah tidak aktif.'
                );
            }

            if ($debitAccount->getKey() === $creditAccount->getKey()) {
                throw new RuntimeException(
                    'Transaksi '.$t->transaction_number.' tidak dapat diposting: akun debit dan kredit tidak boleh sama.'
                );
            }

            // Jurnal dua baris: debit di akun debit, kredit di akun kredit.
            $entry = JournalEntry::create([
                'transaction_id' => $t->getKey(),
                'entry_date' => $t->transaction_date,
                'description' => $t->description,
            ]);

            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'chart_of_account_id' => $debitAccount->getKey(),
                'debit' => $t->amount,
                'credit' => 0,
            ]);

            JournalEntryLine::create([
                'journal_entry_id' => $entry->id,
                'chart_of_account_id' => $creditAccount->getKey(),
                'debit' => 0,
                'credit' => $t->amount,
            ]);

            // Keseimbangan wajib: total debit === total kredit (bccomp).
            $totalDebit = (string) $entry->lines()->sum('debit');
            $totalCredit = (string) $entry->lines()->sum('credit');

            if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                throw new RuntimeException(
                    'Jurnal transaksi '.$t->transaction_number.' tidak seimbang (debit Rp '.$totalDebit.', kredit Rp '.$totalCredit.').'
                );
            }

            // Jika transaksi SPP tunai dari draft (ada prefix [INV:id]),
            // selesaikan pembayaran SEBELUM transisi posted supaya
            // payment_id tersimpan dalam satu save (observer Transaction
            // menolak save kedua setelah posted).
            if ($t->transaction_type === 'spp_tunai' && $t->payment_id === null) {
                $this->completeSppDraftPosting($t, $user);
            }

            // Transisi draft -> posted: hanya status, posted_at, posted_by.
            $t->status = TransactionStatus::Posted;
            $t->posted_at = now();
            $t->posted_by = $user->id;
            $t->save();

            AuditLogger::log(
                'post_transaction',
                $t,
                'Posting transaksi '.$t->transaction_number
                .' sebesar Rp '.number_format((float) $t->amount, 0, ',', '.')
                .' oleh '.$user->name.'.',
                $user,
            );

            return $t->fresh();
        });
    }

    /**
     * Saat memposting draft SPP tunai (ada prefix [INV:id] di description),
     * selesaikan: buat payment terverifikasi, update invoice, tautkan payment ke transaksi.
     */
    protected function completeSppDraftPosting(Transaction $t, User $user): void
    {
        // Ekstrak invoice_id dari description prefix "[INV:{id}]".
        if (! preg_match('/^\[INV:(\d+)\]/', (string) $t->description, $m)) {
            return; // Tidak ada prefix — transaksi SPP otomatis lama, skip.
        }

        $invoiceId = (int) $m[1];
        $invoice   = \App\Models\Invoice::lockForUpdate()->find($invoiceId);

        if (! $invoice) {
            throw new RuntimeException("Tagihan #{$invoiceId} tidak ditemukan saat memposting SPP tunai.");
        }

        if ((float) $invoice->remaining_amount < (float) $t->amount - 0.0001) {
            throw new RuntimeException(
                "Nominal Rp ".number_format((float) $t->amount, 0, ',', '.')
                ." melebihi sisa tagihan Rp ".number_format((float) $invoice->remaining_amount, 0, ',', '.')."."
            );
        }

        $paymentService = app(\App\Services\PaymentService::class);
        $payment = $paymentService->recordCashPayment($invoice, (float) $t->amount, $user);

        // Set payment_id di model (belum save — akan tersave bersama
        // transisi posted di post(); save terpisah akan ditolak observer).
        $t->payment_id = $payment->id;
    }

    /**
     * Syarat posting yang tidak bergantung kunci baris transaksi.
     */
    protected function assertPostable(Transaction $t): void
    {
        if (bccomp((string) $t->amount, '0', 2) <= 0) {
            throw new RuntimeException(
                'Transaksi '.$t->transaction_number.' tidak dapat diposting: nominal harus lebih besar dari nol.'
            );
        }
    }

    /**
     * Fase 3 Butir 2 Tahap B — pertahanan kedua: transaksi SPP
     * (spp_tunai / spp_transfer) dibuat otomatis oleh PaymentService
     * dan bersifat read-only. Ditolak di service, bukan hanya
     * disembunyikan tombolnya di UI.
     */
    protected function assertNotSpp(Transaction $transaction, string $verb): void
    {
        // SPP otomatis (sudah punya payment_id) tidak bisa diubah.
        // SPP draft (payment_id null, type spp_tunai) BISA diubah selama Draft.
        if ($transaction->isSpp() && $transaction->payment_id !== null) {
            throw new RuntimeException(
                'Transaksi '.$transaction->transaction_number.' ('.$transaction->typeLabel().') sudah diposting dan memiliki pembayaran terkait; tidak dapat '.$verb.'.'
            );
        }
    }

    // ---------------------------------------------------------------------
    // Delete (hanya draft)
    // ---------------------------------------------------------------------

    public function delete(Transaction $transaction, User $user): void
    {
        $this->assertNotSpp($transaction, 'dihapus');

        DB::transaction(function () use ($transaction, $user) {
            $t = Transaction::whereKey($transaction->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($t->status !== TransactionStatus::Draft) {
                throw new RuntimeException(
                    'Transaksi '.$t->transaction_number.' sudah diposting dan tidak dapat dihapus. Gunakan mekanisme koreksi transaksi.'
                );
            }

            // Guard: periode tertutup (PRD v1.5 F12)
            if (app(\App\Services\PeriodClosingService::class)->isDateInClosedPeriod($t->transaction_date)) {
                throw new RuntimeException(
                    'Periode '.PeriodClosing::monthFrom($t->transaction_date).' sudah ditutup. Transaksi '.$t->transaction_number.' tidak dapat dibatalkan.'
                );
            }

            $number = $t->transaction_number;
            $amount = $t->amount;

            AuditLogger::log(
                'delete_transaction',
                $t,
                'Menghapus transaksi draft '.$number
                .' sebesar Rp '.number_format((float) $amount, 0, ',', '.')
                .' oleh '.$user->name.'.',
                $user,
            );

            $t->delete();
        });
    }

    // ---------------------------------------------------------------------
    // Penomoran dengan retry savepoint
    // ---------------------------------------------------------------------

    /**
     * Simpan transaksi dengan nomor bukti unik.
     *
     * Setiap percobaan dibungkus DB::transaction bersarang (savepoint)
     * supaya bentrok unique hanya membatalkan percobaan itu, bukan
     * transaksi luar. $date untuk nomor baru (null = pertahankan nomor
     * lama; dipakai saat bulan tidak berubah).
     */
    protected function persistWithUniqueNumber(\Closure $makeTransaction, ?string $regenerateDate = null): Transaction
    {
        $attempt = 0;

        do {
            $attempt++;

            try {
                return DB::transaction(function () use ($makeTransaction, $regenerateDate) {
                    $transaction = $makeTransaction();

                    if ($regenerateDate !== null) {
                        $transaction->transaction_number = Transaction::generateNumber($regenerateDate);
                    } elseif ($transaction->transaction_number === null) {
                        $transaction->transaction_number = Transaction::generateNumber($transaction->transaction_date);
                    }

                    $transaction->save();

                    return $transaction;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::MAX_NUMBER_ATTEMPTS) {
                    throw new RuntimeException(
                        'Gagal membuat nomor bukti unik setelah '.self::MAX_NUMBER_ATTEMPTS.' percobaan. Silakan coba lagi.',
                        0,
                        $e
                    );
                }
            }
        } while (true);
    }
}
