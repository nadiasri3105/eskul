<?php

namespace App\Services;

use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\ReversalRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * PRD v1.5 F16 — Jurnal Pembalik.
 *
 * Alur: draft → diajukan → disetujui / ditolak / dibatalkan.
 * Hanya Kepala Sekolah yang bisa approve/reject.
 * Bendahara bisa buat, ajukan, batalkan.
 * Satu jurnal hanya bisa dibalik satu kali.
 */
class ReversalService
{
    /**
     * Buat draft jurnal pembalik baru.
     */
    public function create(array $data, User $user): ReversalRequest
    {
        $this->assertBendahara($user);

        $sourceEntry = JournalEntry::with('lines')->find((int) ($data['source_journal_entry_id'] ?? 0));

        if (! $sourceEntry) {
            throw ValidationException::withMessages([
                'source_journal_entry_id' => 'Jurnal tidak ditemukan.',
            ]);
        }

        // Pastikan jurnal asal sudah diposting
        if (! $sourceEntry->transaction || $sourceEntry->transaction->status->value !== 'posted') {
            throw ValidationException::withMessages([
                'source_journal_entry_id' => 'Hanya jurnal dari transaksi yang sudah Diposting yang dapat dibalik.',
            ]);
        }

        // Jurnal pembalik tidak bisa dibalik lagi
        if ($sourceEntry->transaction->transaction_type === 'reversal') {
            throw ValidationException::withMessages([
                'source_journal_entry_id' => 'Jurnal pembalik tidak dapat dibalik lagi.',
            ]);
        }

        // Sudah dibalik / sedang dalam proses
        if (ReversalRequest::sourceAlreadyReversed($sourceEntry->id)) {
            throw ValidationException::withMessages([
                'source_journal_entry_id' => 'Jurnal ini sudah diajukan untuk dibalik atau sudah disetujui.',
            ]);
        }

        $this->validateData($data);

        return ReversalRequest::create([
            'source_journal_entry_id' => $sourceEntry->id,
            'reversal_date'           => $data['reversal_date'],
            'reason'                  => $data['reason'],
            'status'                  => 'draft',
            'created_by'              => $user->id,
        ]);
    }

    /**
     * Update draft (tanggal dan alasan saja).
     */
    public function update(ReversalRequest $request, array $data, User $user): ReversalRequest
    {
        $this->assertBendahara($user);
        $this->assertCreator($request, $user);

        if (! $request->canBeSubmitted()) {
            throw new RuntimeException('Hanya draft atau yang ditolak yang dapat diubah.');
        }

        $this->validateData($data);

        $request->update([
            'reversal_date' => $data['reversal_date'],
            'reason'        => $data['reason'],
        ]);

        AuditLogger::log('update_reversal', $request, 'Memperbarui draft jurnal pembalik #'.$request->id, $user);

        return $request->fresh();
    }

    /**
     * Ajukan ke Kepala Sekolah.
     */
    public function submit(ReversalRequest $request, User $user): ReversalRequest
    {
        $this->assertBendahara($user);
        $this->assertCreator($request, $user);

        if (! $request->canBeSubmitted()) {
            throw new RuntimeException('Permintaan ini tidak dapat diajukan.');
        }

        // Periksa ulang: belum ada yang diajukan/disetujui untuk jurnal yang sama
        if (ReversalRequest::sourceAlreadyReversed($request->source_journal_entry_id)) {
            throw ValidationException::withMessages([
                'source_journal_entry_id' => 'Jurnal ini sudah diajukan atau disetujui oleh permintaan lain.',
            ]);
        }

        $request->update([
            'status'       => 'diajukan',
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        AuditLogger::log('submit_reversal', $request, 'Mengajukan jurnal pembalik #'.$request->id, $user);

        return $request->fresh();
    }

    /**
     * Batalkan (hanya draft atau ditolak).
     */
    public function cancel(ReversalRequest $request, User $user): ReversalRequest
    {
        $this->assertBendahara($user);
        $this->assertCreator($request, $user);

        if (! $request->canBeCancelled()) {
            throw new RuntimeException('Permintaan ini tidak dapat dibatalkan.');
        }

        $request->update(['status' => 'dibatalkan']);

        AuditLogger::log('cancel_reversal', $request, 'Membatalkan jurnal pembalik #'.$request->id, $user);

        return $request->fresh();
    }

    /**
     * Kepala Sekolah menyetujui: posting jurnal pembalik ke Jurnal Umum.
     */
    public function approve(ReversalRequest $request, User $user): ReversalRequest
    {
        $this->assertKepala($user);

        if (! $request->canBeReviewed()) {
            throw new RuntimeException('Permintaan ini tidak dalam status Diajukan.');
        }

        $request->load('sourceEntry.lines.account', 'sourceEntry.transaction');

        $sourceEntry = $request->sourceEntry;

        DB::transaction(function () use ($request, $user, $sourceEntry) {
            // 1. Tentukan tanggal jurnal pembalik
            // Jika tanggal yang diajukan jatuh ke periode tertutup, pakai
            // tanggal hari ini (tanggal persetujuan) — PRD v1.5 F12 asumsi.
            $reversalDate = $request->reversal_date;
            $closingService = app(\App\Services\PeriodClosingService::class);
            if ($closingService->isDateInClosedPeriod($reversalDate)) {
                $reversalDate = now()->toDate();
            }

            // 2. Buat transaksi baru bertipe 'reversal' (diposting langsung)
            $sourceTx = $sourceEntry->transaction;

            $reversalTx = Transaction::create([
                'transaction_number' => $this->generateReversalNumber(),
                'transaction_type'   => 'reversal',
                'transaction_date'   => $reversalDate,
                'description'        => 'Jurnal Pembalik: '.$sourceEntry->description.' (alasan: '.$request->reason.')',
                'amount'             => $sourceTx->amount,
                'status'             => 'posted',
                // Balik akun debit ↔ kredit
                'debit_account_id'   => $sourceTx->credit_account_id,
                'credit_account_id'  => $sourceTx->debit_account_id,
                'created_by'         => $user->id,
                'posted_by'          => $user->id,
                'posted_at'          => now(),
            ]);

            // 3. Buat JournalEntry pembalik dengan baris yang dibalik
            $reversalJournal = JournalEntry::create([
                'transaction_id' => $reversalTx->id,
                'entry_date'     => $reversalDate,
                'description'    => $reversalTx->description,
            ]);

            foreach ($sourceEntry->lines as $line) {
                JournalEntryLine::create([
                    'journal_entry_id'  => $reversalJournal->id,
                    'chart_of_account_id' => $line->chart_of_account_id,
                    'debit'             => $line->credit,   // balik
                    'credit'            => $line->debit,    // balik
                ]);
            }

            // 3. Update request
            $request->update([
                'status'                   => 'disetujui',
                'reversal_journal_entry_id'=> $reversalJournal->id,
                'reviewed_by'              => $user->id,
                'reviewed_at'              => now(),
            ]);

            AuditLogger::log('approve_reversal', $request, 'Menyetujui jurnal pembalik #'.$request->id, $user);
        });

        return $request->fresh();
    }

    /**
     * Kepala Sekolah menolak.
     */
    public function reject(ReversalRequest $request, User $user, string $reason): ReversalRequest
    {
        $this->assertKepala($user);

        if (! $request->canBeReviewed()) {
            throw new RuntimeException('Permintaan ini tidak dalam status Diajukan.');
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        $request->update([
            'status'           => 'ditolak',
            'reviewed_by'      => $user->id,
            'reviewed_at'      => now(),
            'rejection_reason' => $reason,
        ]);

        AuditLogger::log('reject_reversal', $request, 'Menolak jurnal pembalik #'.$request->id.': '.$reason, $user);

        return $request->fresh();
    }

    // ---- Helpers ----

    private function assertBendahara(User $user): void
    {
        if (! $user->isBendahara()) {
            throw new RuntimeException('Hanya Bendahara yang dapat mengelola jurnal pembalik.');
        }
    }

    private function assertKepala(User $user): void
    {
        if (! $user->isKepalaSekolah()) {
            throw new RuntimeException('Hanya Kepala Sekolah yang dapat menyetujui atau menolak jurnal pembalik.');
        }
    }

    private function assertCreator(ReversalRequest $request, User $user): void
    {
        if ($request->created_by !== $user->id) {
            throw new RuntimeException('Anda bukan pembuat permintaan ini.');
        }
    }

    private function validateData(array $data): void
    {
        validator($data, [
            'reversal_date' => ['required', 'date'],
            'reason'        => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'reversal_date.required' => 'Tanggal pembalik wajib diisi.',
            'reason.required'        => 'Alasan jurnal pembalik wajib diisi.',
            'reason.min'             => 'Alasan minimal 5 karakter.',
        ])->validate();
    }

    private function generateReversalNumber(): string
    {
        $prefix = 'REV-'.now()->format('Ym').'-';
        $last   = Transaction::where('transaction_number', 'like', $prefix.'%')
            ->orderByDesc('transaction_number')
            ->value('transaction_number');
        $seq = $last ? ((int) substr($last, -6)) + 1 : 1;

        return $prefix.str_pad($seq, 6, '0', STR_PAD_LEFT);
    }
}
