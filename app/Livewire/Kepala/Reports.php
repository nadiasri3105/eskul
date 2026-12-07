<?php

namespace App\Livewire\Kepala;

use App\Livewire\Concerns\RequiresKepalaSekolah;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PeriodClosing;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * PRD v1.5 F17 — Laporan Kepala Sekolah.
 *
 * Menampilkan daftar periode yang sudah ditutup Bendahara.
 * Kepala bisa buka ringkasan per periode dan unduh PDF.
 * Tidak ada ekspor, unduh, atau Tutup Buku.
 */
#[Layout('layouts.app', ['title' => 'Laporan'])]
class Reports extends Component
{
    use RequiresKepalaSekolah, WithPagination;

    /** ID PeriodClosing yang sedang dibuka detailnya (null = daftar). */
    public ?int $openPeriodId = null;

    // Filter detail periode
    public ?int $filterAy     = null;
    public string $filterMonth = '';

    public function openPeriod(int $id): void
    {
        $closing = PeriodClosing::with(['academicYear', 'closedBy'])->find($id);
        if (! $closing) return;

        $this->openPeriodId = $id;
        $this->filterAy     = $closing->academic_year_id;
        $this->filterMonth  = $closing->month;
    }

    public function backToList(): void
    {
        $this->openPeriodId = null;
        $this->filterAy     = null;
        $this->filterMonth  = '';
    }

    public function render()
    {
        $closings = PeriodClosing::with(['academicYear', 'closedBy'])
            ->orderByDesc('closed_at')
            ->paginate(15);

        $detailClosing = null;
        $invoices      = collect();
        $totalInvoices = 0;
        $totalPaid     = 0;
        $totalRemaining = 0;
        $count         = 0;

        if ($this->openPeriodId !== null && $this->filterAy && $this->filterMonth) {
            $detailClosing = PeriodClosing::with(['academicYear', 'closedBy'])->find($this->openPeriodId);

            $baseQuery = Invoice::query()
                ->with(['student.class', 'paymentType', 'academicYear'])
                ->where('academic_year_id', $this->filterAy)
                ->whereYear('due_date', substr($this->filterMonth, 0, 4))
                ->whereMonth('due_date', substr($this->filterMonth, 5, 2));

            $invoices      = (clone $baseQuery)->latest()->paginate(20);
            $totalInvoices = (clone $baseQuery)->sum('amount');
            $totalRemaining = (clone $baseQuery)->sum('remaining_amount');
            $count         = (clone $baseQuery)->count();
            $invoiceIds    = (clone $baseQuery)->pluck('invoices.id');
            $totalPaid     = Payment::verified()
                ->whereHas('invoice', fn ($q) => $q->whereIn('invoices.id', $invoiceIds))
                ->sum('payments.amount');
        }

        return view('livewire.kepala.reports', compact(
            'closings', 'detailClosing', 'invoices',
            'totalInvoices', 'totalPaid', 'totalRemaining', 'count'
        ));
    }
}
