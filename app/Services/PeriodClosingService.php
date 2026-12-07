<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\JournalEntry;
use App\Models\PeriodClosing;
use App\Models\ReversalRequest;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * PRD v1.5 F12 — Tutup Buku.
 *
 * Validasi sebelum tutup:
 *  1. Tidak ada transaksi Draft pada periode.
 *  2. Tidak ada jurnal pembalik berstatus 'diajukan' yang jatuh ke periode ini.
 *  3. Semua jurnal pada periode seimbang (total debit = total kredit).
 *
 * Efek tutup buku:
 *  - Baris period_closings dibuat.
 *  - Dicatat di audit trail dan Riwayat Aktivitas.
 *  - Laporan "dikirim" ke Kepala Sekolah (otomatis tampil via period_closings).
 */
class PeriodClosingService
{
    /**
     * Validasi periode sebelum tutup. Kembalikan array pesan kesalahan (kosong = boleh tutup).
     *
     * @return string[]
     */
    public function validatePeriod(int $academicYearId, string $month): array
    {
        $errors = [];

        // 1. Draft pada periode
        $draftCount = Transaction::where('status', 'draft')
            ->whereYear('transaction_date', substr($month, 0, 4))
            ->whereMonth('transaction_date', substr($month, 5, 2))
            ->count();

        if ($draftCount > 0) {
            $errors[] = "Masih ada {$draftCount} transaksi berstatus Draft pada periode ini. Posting atau batalkan sebelum menutup buku.";
        }

        // 2. Jurnal pembalik yang menunggu dan jatuh ke periode ini
        $pendingReversals = ReversalRequest::where('status', 'diajukan')
            ->whereYear('reversal_date', substr($month, 0, 4))
            ->whereMonth('reversal_date', substr($month, 5, 2))
            ->count();

        if ($pendingReversals > 0) {
            $errors[] = "Masih ada {$pendingReversals} jurnal pembalik yang menunggu persetujuan dan jatuh ke periode ini.";
        }

        // 3. Semua jurnal seimbang
        $entries = JournalEntry::with('lines')
            ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
            ->whereYear('entry_date', substr($month, 0, 4))
            ->whereMonth('entry_date', substr($month, 5, 2))
            ->get();

        foreach ($entries as $entry) {
            $debit  = (string) $entry->lines->sum('debit');
            $credit = (string) $entry->lines->sum('credit');
            if (bccomp($debit, $credit, 2) !== 0) {
                $errors[] = "Jurnal {$entry->transaction?->transaction_number} tidak seimbang (Debit: Rp ".number_format((float)$debit,0,',','.').", Kredit: Rp ".number_format((float)$credit,0,',','.').'). Perbaiki sebelum menutup buku.';
                break; // Laporkan satu, sudah cukup untuk menghentikan tutup buku.
            }
        }

        return $errors;
    }

    /**
     * Ringkasan periode untuk ditampilkan sebelum tutup buku.
     */
    public function summary(int $academicYearId, string $month): array
    {
        $entries = JournalEntry::with('lines')
            ->whereHas('transaction', fn ($q) => $q->where('status', 'posted'))
            ->whereYear('entry_date', substr($month, 0, 4))
            ->whereMonth('entry_date', substr($month, 5, 2))
            ->get();

        $totalPosted = $entries->count();
        $grandDebit  = '0.00';
        $grandCredit = '0.00';
        foreach ($entries as $entry) {
            $grandDebit  = bcadd($grandDebit,  (string)$entry->lines->sum('debit'),  2);
            $grandCredit = bcadd($grandCredit, (string)$entry->lines->sum('credit'), 2);
        }

        $draftCount = Transaction::where('status', 'draft')
            ->whereYear('transaction_date', substr($month, 0, 4))
            ->whereMonth('transaction_date', substr($month, 5, 2))
            ->count();

        return compact('totalPosted', 'grandDebit', 'grandCredit', 'draftCount');
    }

    /**
     * Tutup periode. Melempar ValidationException jika validasi gagal.
     */
    public function close(int $academicYearId, string $month, User $user, ?string $notes = null): PeriodClosing
    {
        if (! $user->isBendahara()) {
            throw new RuntimeException('Hanya Bendahara yang dapat menutup buku.');
        }

        $errors = $this->validatePeriod($academicYearId, $month);
        if (! empty($errors)) {
            throw ValidationException::withMessages([
                'period' => $errors,
            ]);
        }

        // Sudah ditutup?
        if (PeriodClosing::isClosed($academicYearId, $month)) {
            throw ValidationException::withMessages([
                'period' => ["Periode {$month} sudah ditutup sebelumnya."],
            ]);
        }

        $closing = PeriodClosing::create([
            'academic_year_id' => $academicYearId,
            'month'            => $month,
            'closed_by'        => $user->id,
            'closed_at'        => now(),
            'notes'            => $notes,
        ]);

        $ay = AcademicYear::find($academicYearId);
        AuditLogger::log(
            'close_period',
            $closing,
            "Tutup buku periode {$month} tahun ajaran ".($ay?->name ?? $academicYearId)." oleh {$user->name}.",
            $user,
        );

        return $closing;
    }

    /**
     * Apakah tanggal yang diberikan jatuh ke periode yang sudah ditutup?
     * Dipakai guard di AccountingService, PaymentService, dsb.
     */
    public function isDateInClosedPeriod(string|\DateTimeInterface $date): bool
    {
        $month = PeriodClosing::monthFrom($date);
        // Cek apakah ada baris period_closings dengan month = bulan tersebut
        // (untuk semua tahun ajaran — jika salah satu tahun ajaran menutup
        // bulan itu, dianggap tertutup).
        return PeriodClosing::where('month', $month)->exists();
    }
}
