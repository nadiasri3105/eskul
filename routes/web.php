<?php

use App\Livewire\Auth\Login;
use App\Livewire\Dashboard\BendaharaDashboard;
use App\Livewire\Dashboard\KepalaDashboard;
use App\Livewire\Dashboard\WaliDashboard;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (Auth::check()) {
        return redirect(match (Auth::user()->role->value) {
            'admin'         => route('dashboard.admin'),
            'bendahara'     => route('dashboard.bendahara'),
            'wali'          => route('wali.dashboard'),
            'kepala_sekolah'=> route('dashboard.kepala'),
            default         => route('login'),
        });
    }
    return redirect()->route('login');
})->name('home');

Route::get('/login', Login::class)->name('login')->middleware('guest');

// Pendaftaran mandiri Orang Tua/Wali (PRD v1.4 F01).
Route::get('/register', \App\Livewire\Auth\Register::class)->name('register')->middleware('guest');

Route::post('/logout', function (\Illuminate\Http\Request $request) {
    $user = $request->user();
    if ($user) {
        AuditLogger::log('logout', null, 'Logout', $user);
    }
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout')->middleware('auth');

// QRIS preview — semua pengguna terautentikasi (Wali butuh ini untuk pop-up pembayaran).
Route::middleware('auth')
    ->get('/admin/qris-preview', \App\Http\Controllers\QrisPreviewController::class)
    ->name('admin.qris.preview');

// Secure proof file download (bendahara or the wali who submitted it).
Route::middleware('auth')
    ->get('/payments/{payment}/proof', \App\Http\Controllers\PaymentProofController::class)
    ->name('payments.proof');

// Printable receipt — bendahara and wali only.
Route::middleware(['auth', 'role:bendahara,wali'])
    ->get('/receipts/{payment}', \App\Livewire\Wali\Receipt::class)
    ->name('payments.receipt');

// Fase 2b: unduh kwitansi sebagai PDF (dompdf).
Route::middleware(['auth', 'role:bendahara,wali'])
    ->get('/receipts/{payment}/pdf', \App\Http\Controllers\ReceiptPdfController::class)
    ->name('payments.receipt.pdf');

/*
|--------------------------------------------------------------------------
| Admin routes (data induk sekolah)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/dashboard', \App\Livewire\Dashboard\AdminDashboard::class)->name('dashboard.admin');

    Route::get('/students',            \App\Livewire\Students\Index::class)->name('students.index');
    Route::get('/students/import',     \App\Livewire\Students\Import::class)->name('students.import');
    Route::get('/students/promotion',  \App\Livewire\Students\Promotion::class)->name('students.promotion');
    Route::get('/classes',            \App\Livewire\Classes\Index::class)->name('classes.index');
    Route::get('/guardians',          \App\Livewire\Guardians\Index::class)->name('guardians.index');
    Route::get('/guardians/import',   \App\Livewire\Guardians\Import::class)->name('guardians.import');
    Route::get('/academic-years',     \App\Livewire\AcademicYears\Index::class)->name('academic-years.index');
    Route::get('/payment-types',      \App\Livewire\PaymentTypes\Index::class)->name('payment-types.index');
    Route::get('/chart-of-accounts',  \App\Livewire\ChartOfAccounts\Index::class)->name('chart-of-accounts.index');
    Route::get('/payment-rates',      \App\Livewire\PaymentRates\Index::class)->name('payment-rates.index');
    Route::get('/guardian-link-requests', \App\Livewire\GuardianLinkRequests\Index::class)->name('guardian-link-requests.index');
    Route::get('/school-settings',    \App\Livewire\Admin\SchoolSettings::class)->name('school-settings.index');
});

/*
|--------------------------------------------------------------------------
| Bendahara routes (operasional keuangan)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:bendahara'])->group(function () {
    Route::get('/bendahara/dashboard', BendaharaDashboard::class)->name('dashboard.bendahara');

    // Tampilan Data Siswa read-only untuk Bendahara (PRD v1.4 F03 butir 10).
    Route::get('/bendahara/students', \App\Livewire\Students\BendaharaIndex::class)->name('bendahara.students.index');

    // Billing
    Route::get('/invoices',          \App\Livewire\Invoices\Index::class)->name('invoices.index');
    Route::get('/invoices/create',   \App\Livewire\Invoices\Create::class)->name('invoices.create');
    Route::get('/invoices/{invoice}',\App\Livewire\Invoices\Show::class)->name('invoices.show');

    // Payments & verification
    // Fase 3: alur SPP tunai dipindah ke Input Transaksi; /payments redirect.
    Route::redirect('/payments', '/transactions')->name('payments.index');
    Route::get('/verifications', \App\Livewire\Verifications\Index::class)->name('verifications.index');

    // Accounting (Fase 3 Butir 2 — PRD F09/F10)
    Route::get('/transactions', \App\Livewire\Transactions\Index::class)->name('transactions.index');
    Route::get('/transactions/{transaction}', \App\Livewire\Transactions\Show::class)->name('transactions.show');
    Route::get('/journals',     \App\Livewire\Journals\Index::class)->name('journals.index');
    Route::get('/journals/pdf', \App\Http\Controllers\JournalExportController::class.'@pdf')->name('journals.export.pdf');
    Route::get('/journals/excel', \App\Http\Controllers\JournalExportController::class.'@excel')->name('journals.export.excel');
    Route::get('/ledger',       \App\Livewire\Ledger\Index::class)->name('ledger.index');

    // Reporting & audit
    Route::get('/reports',            \App\Livewire\Reports\Index::class)->name('reports.index');
    Route::get('/reports/income',     \App\Livewire\Reports\Income::class)->name('reports.income');
    Route::get('/reports/arrears',    \App\Livewire\Reports\Arrears::class)->name('reports.arrears');
    Route::get('/reports/statistics', \App\Livewire\Reports\Statistics::class)->name('reports.statistics');
    Route::get('/activity-logs',      \App\Livewire\ActivityLogs\Index::class)->name('activity-logs.index');

    // Ekspor laporan tagihan — Excel (.xlsx); CSV dihapus (PRD v1.4 F11).
    Route::get('/reports/invoices/export', [\App\Http\Controllers\ReportExportController::class, 'invoices'])->name('reports.invoices.export');
});

// Laporan keuangan — PDF (hanya transaksi Diposting, PRD v1.4 F10/F11).
// Bendahara dan Kepala Sekolah; otorisasi di controller.
Route::middleware('auth')
    ->get('/reports/financial/pdf', \App\Http\Controllers\FinancialReportPdfController::class)
    ->name('reports.financial.pdf');

/*
|--------------------------------------------------------------------------
| Wali routes (scoped to own students only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:wali'])->prefix('wali')->name('wali.')->group(function () {
    Route::get('/dashboard',          WaliDashboard::class)->name('dashboard');   // → wali.dashboard
    Route::get('/students',           \App\Livewire\Wali\Students::class)->name('students');
    Route::get('/invoices',           \App\Livewire\Wali\Invoices::class)->name('invoices');
    Route::get('/invoices/{invoice}', \App\Livewire\Wali\InvoiceShow::class)->name('invoices.show');
    // Fase 2b: menu Pembayaran Wali digabung ke Tagihan.
    Route::redirect('/payments', '/wali/invoices')->name('payments');
    Route::get('/history',            \App\Livewire\Wali\History::class)->name('history');
});

/*
|--------------------------------------------------------------------------
| Kepala Sekolah routes (read-only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kepala_sekolah'])->group(function () {
    Route::get('/kepala/dashboard',   KepalaDashboard::class)->name('dashboard.kepala');

    // Kepala has read-only access to all report pages (same controllers, shared routes).
    // Reports are defined under bendahara above; kepala has its own prefix to avoid name collision.
    Route::get('/kepala/reports',            \App\Livewire\Reports\Index::class)->name('kepala.reports.index');
    Route::get('/kepala/reports/income',     \App\Livewire\Reports\Income::class)->name('kepala.reports.income');
    Route::get('/kepala/reports/arrears',    \App\Livewire\Reports\Arrears::class)->name('kepala.reports.arrears');
    Route::get('/kepala/reports/statistics', \App\Livewire\Reports\Statistics::class)->name('kepala.reports.statistics');
});
