<?php

namespace App\Livewire\Dashboard;

use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PeriodClosing;
use App\Models\ReversalRequest;
use App\Models\Student;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Dashboard Kepala Sekolah'])]
class KepalaDashboard extends Component
{
    public function render()
    {
        $ay = AcademicYear::active()->first();
        $ayId = $ay?->id;

        $applyAy = fn ($q) => $ayId ? $q->where('academic_year_id', $ayId) : $q;

        $totalInvoices = Invoice::query()->tap($applyAy)->sum('amount');
        $totalPaid = Payment::verified()->whereHas('invoice', $applyAy)->sum('amount');
        $arrears = Invoice::query()->where('status', '!=', 'paid')->where('due_date', '<', today())->tap($applyAy)->sum('remaining_amount');
        $studentCount = Student::count();
        $paymentPct = $totalInvoices > 0 ? round($totalPaid / $totalInvoices * 100, 1) : 0;
        $transactionCount = Payment::verified()->count();

        $pendingApprovals = ReversalRequest::pending()->count();
        $closedPeriods    = PeriodClosing::count();

        // Monthly verified income for the current academic year (for trend chart)
        $driver = \Illuminate\Support\Facades\DB::getDriverName();
        $yearExpr  = $driver === 'sqlite' ? "strftime('%Y', payment_date)" : 'YEAR(payment_date)';
        $monthExpr = $driver === 'sqlite' ? "strftime('%m', payment_date)" : 'LPAD(MONTH(payment_date),2,\'0\')';

        $monthlyIncome = Payment::verified()
            ->whereHas('invoice', $applyAy)
            ->selectRaw("{$yearExpr} as y, {$monthExpr} as m, SUM(amount) as total")
            ->groupBy('y', 'm')
            ->orderBy('y')->orderBy('m')
            ->get()
            ->map(fn ($r) => ['label' => $r->y.'-'.$r->m, 'total' => (float) $r->total]);

        return view('livewire.dashboard.kepala', compact(
            'ay', 'totalInvoices', 'totalPaid', 'arrears', 'studentCount',
            'paymentPct', 'transactionCount', 'pendingApprovals', 'monthlyIncome'
        ));
    }
}
