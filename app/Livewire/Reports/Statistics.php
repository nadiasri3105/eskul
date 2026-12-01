<?php

namespace App\Livewire\Reports;

use App\Livewire\Concerns\RequiresBendaharaOrKepala;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Statistik Pembayaran'])]
class Statistics extends Component
{
    use RequiresBendaharaOrKepala;

    public ?int $filterAy = null;

    public function mount(): void
    {
        $this->filterAy = AcademicYear::active()->first()?->id;
    }

    public function render()
    {
        $applyAy = fn ($q) => $this->filterAy ? $q->where('academic_year_id', $this->filterAy) : $q;

        $totalInvoices = Invoice::query()->tap($applyAy)->sum('amount');
        $totalPaid = Payment::verified()->whereHas('invoice', $applyAy)->sum('payments.amount');
        $paymentPct = $totalInvoices > 0 ? round($totalPaid / $totalInvoices * 100, 1) : 0;

        // Per-class breakdown
        $classes = SchoolClass::active()->orderBy('name')->get()->map(function ($class) {
            $invs = Invoice::whereHas('student', fn ($q) => $q->where('class_id', $class->id))
                ->when($this->filterAy, fn ($q) => $q->where('academic_year_id', $this->filterAy));
            $total = (clone $invs)->sum('amount');
            $paid = Payment::verified()->whereHas('invoice', fn ($q) => $q->where('academic_year_id', $this->filterAy)->whereHas('student', fn ($qs) => $qs->where('class_id', $class->id)))->sum('payments.amount');
            $class->total = $total;
            $class->paid = $paid;
            $class->remaining = max(0, $total - $paid);
            $class->pct = $total > 0 ? round($paid / $total * 100, 1) : 0;

            return $class;
        });

        // Monthly trend
        $driver = \Illuminate\Support\Facades\DB::getDriverName();
        $yearExpr  = $driver === 'sqlite' ? "strftime('%Y', payment_date)" : 'YEAR(payment_date)';
        $monthExpr = $driver === 'sqlite' ? "strftime('%m', payment_date)" : "LPAD(MONTH(payment_date),2,'0')";

        $monthly = Payment::verified()
            ->whereHas('invoice', $applyAy)
            ->selectRaw("{$yearExpr} y, {$monthExpr} m, SUM(amount) total")
            ->groupBy('y', 'm')->orderBy('y')->orderBy('m')->get()
            ->map(fn ($r) => ['label' => $r->y.'-'.$r->m, 'total' => (float) $r->total]);

        $studentCount = Student::count();

        return view('livewire.reports.statistics', [
            'totalInvoices' => $totalInvoices,
            'totalPaid' => $totalPaid,
            'paymentPct' => $paymentPct,
            'classes' => $classes,
            'monthly' => $monthly,
            'studentCount' => $studentCount,
            'academicYears' => AcademicYear::orderByDesc('name')->get(),
        ]);
    }
}
