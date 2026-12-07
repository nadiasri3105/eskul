<?php

namespace App\Livewire\Dashboard;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Dashboard Bendahara'])]
class BendaharaDashboard extends Component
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
        $unpaidCount = Invoice::query()->whereIn('status', ['unpaid', 'partial', 'overdue'])->tap($applyAy)->count();
        $paidCount = Invoice::query()->where('status', 'paid')->tap($applyAy)->count();
        $pendingCount = Payment::pending()->count();
        $collectionPct = $totalInvoices > 0 ? round($totalPaid / $totalInvoices * 100, 1) : 0;

        $recentPayments = Payment::with(['invoice.student', 'submittedBy'])->latest()->limit(8)->get();
        $pendingVerifications = Payment::pending()->with(['invoice.student', 'invoice.paymentType', 'submittedBy'])->latest()->limit(6)->get();

        // PRD v1.5 F02/F14: Riwayat Aktivitas — hanya aktivitas keuangan (10 terbaru).
        // Filter mencakup: pembayaran, transaksi, tagihan, verifikasi, ekspor.
        // Dikecualikan: login, logout, register, perubahan data master (siswa, kelas, dll.)
        $financialActivities = [
            'create_invoice', 'generate_invoices',
            'create_transaction', 'create_spp_draft', 'update_transaction',
            'post_transaction', 'delete_transaction',
            'submit_transfer', 'verify_transfer', 'reject_transfer', 'record_cash_payment',
            'export_report', 'export_journal',
            'propose_correction', 'approve_correction', 'reject_correction',
        ];
        $activityLogs = ActivityLog::with('user')
            ->whereIn('activity', $financialActivities)
            ->latest()
            ->limit(10)
            ->get();

        // Monthly income chart (last 6 months) — SQLite-compatible
        $driver = DB::getDriverName();
        $yearExpr  = $driver === 'sqlite' ? "strftime('%Y', payment_date)" : 'YEAR(payment_date)';
        $monthExpr = $driver === 'sqlite' ? "strftime('%m', payment_date)" : "LPAD(MONTH(payment_date),2,'0')";

        $monthlyIncome = Payment::verified()
            ->whereHas('invoice', $applyAy)
            ->selectRaw("{$yearExpr} as y, {$monthExpr} as m, SUM(amount) as total")
            ->groupBy('y', 'm')
            ->orderBy('y')->orderBy('m')
            ->limit(12)
            ->get()
            ->map(fn ($r) => ['label' => $r->y.'-'.$r->m, 'total' => (float) $r->total]);

        // Arrears vs paid comparison (per month, same period)
        $monthlyArrears = Invoice::query()
            ->tap($applyAy)
            ->selectRaw(
                $driver === 'sqlite'
                    ? "strftime('%Y-%m', due_date) as month, SUM(remaining_amount) as arrears, SUM(paid_amount) as paid"
                    : "DATE_FORMAT(due_date,'%Y-%m') as month, SUM(remaining_amount) as arrears, SUM(paid_amount) as paid"
            )
            ->groupBy('month')
            ->orderBy('month')
            ->limit(6)
            ->get()
            ->map(fn ($r) => ['label' => $r->month, 'arrears' => (float) $r->arrears, 'paid' => (float) $r->paid]);

        return view('livewire.dashboard.bendahara', compact(
            'ay', 'totalInvoices', 'totalPaid', 'arrears', 'studentCount',
            'unpaidCount', 'paidCount', 'pendingCount', 'collectionPct',
            'recentPayments', 'pendingVerifications', 'activityLogs',
            'monthlyIncome', 'monthlyArrears'
        ));
    }
}
