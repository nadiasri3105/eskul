<?php

namespace App\Livewire\Dashboard;

use App\Models\Invoice;
use App\Models\Payment;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Dashboard Wali'])]
class WaliDashboard extends Component
{
    public function render()
    {
        $guardian = auth()->user()->guardian;
        $studentIds = $guardian ? $guardian->students()->pluck('students.id') : collect();

        $scoped = fn ($q) => $q->whereIn('student_id', $studentIds);

        $totalInvoices = Invoice::query()->tap($scoped)->sum('amount');
        $totalPaid = Payment::verified()->whereHas('invoice', $scoped)->sum('amount');
        $arrears = Invoice::query()->where('status', '!=', 'paid')->where('due_date', '<', today())->tap($scoped)->sum('remaining_amount');
        $unpaidCount = Invoice::query()->whereIn('status', ['unpaid', 'partial', 'overdue'])->tap($scoped)->count();

        $students = $guardian?->students()->with('class', 'academicYear')->get() ?? collect();
        $dueSoon = Invoice::query()->whereIn('status', ['unpaid', 'partial'])->where('due_date', '>=', today())->tap($scoped)->orderBy('due_date')->limit(5)->get();
        $pendingTransfers = Payment::pending()->whereHas('invoice', $scoped)->with(['invoice.student.paymentType'])->latest()->limit(5)->get();
        $recentPayments = Payment::verified()->whereHas('invoice', $scoped)->with(['invoice.student.paymentType'])->latest()->limit(5)->get();

        return view('livewire.dashboard.wali', compact(
            'guardian', 'totalInvoices', 'totalPaid', 'arrears', 'unpaidCount',
            'students', 'dueSoon', 'pendingTransfers', 'recentPayments'
        ));
    }
}
