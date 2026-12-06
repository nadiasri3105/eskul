<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\Dashboard\WaliDashboard;
use App\Livewire\PaymentRates\Index as PaymentRatesIndex;
use App\Livewire\Wali\History;
use App\Livewire\Wali\Invoices as WaliInvoices;
use App\Livewire\Wali\Receipt;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase R1 — Perbaikan Admin dan Orang Tua (PRD v1.5).
 */
class PhaseR1Test extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // 1. Tarif: tombol hapus tidak ada dan aksi hapus backend ditolak
    // =========================================================================

    public function test_payment_rate_delete_button_not_present_in_view(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['admin']);
        Livewire::test(PaymentRatesIndex::class)
            ->assertDontSee('confirmDelete')
            ->assertDontSee('Hapus Tarif');
    }

    public function test_payment_rate_destroy_action_does_not_exist(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['admin']);
        // Memanggil destroy() harus membuang BadMethodCallException atau 404
        // karena method sudah dihapus dari komponen.
        $this->expectException(\Livewire\Exceptions\MethodNotFoundException::class);
        Livewire::test(PaymentRatesIndex::class)->call('destroy');
    }

    public function test_payment_rate_confirm_delete_action_does_not_exist(): void
    {
        $s = $this->setUpSchool();

        $this->actingAs($s['admin']);
        $this->expectException(\Livewire\Exceptions\MethodNotFoundException::class);
        Livewire::test(PaymentRatesIndex::class)->call('confirmDelete', $s['rate']->id);
    }

    // =========================================================================
    // 2. Autocomplete: pencarian siswa mengembalikan hasil minimal 3 karakter
    // =========================================================================

    public function test_student_autocomplete_returns_results_for_3_chars(): void
    {
        $s = $this->setUpSchool();

        $component = Livewire::test(Register::class)
            ->set('students.0.search', 'And')   // 3 karakter, cocok dengan "Andi Saputra"
            ->call('searchStudents', 0);

        $suggestions = $component->get('autocomplete.0.suggestions');
        $this->assertNotEmpty($suggestions, 'Autocomplete harus mengembalikan hasil untuk "And"');
        $this->assertSame(true, $component->get('autocomplete.0.open'));
        // Pastikan hanya nama dan kelas yang dikembalikan (tidak ada NIS atau data sensitif)
        $first = $suggestions[0];
        $this->assertArrayHasKey('name', $first);
        $this->assertArrayHasKey('class', $first);
        $this->assertArrayNotHasKey('nis', $first, 'NIS tidak boleh ada dalam autocomplete');
        $this->assertArrayNotHasKey('phone', $first, 'Phone tidak boleh ada dalam autocomplete');
    }

    public function test_student_autocomplete_does_not_trigger_for_2_chars(): void
    {
        $this->setUpSchool();

        Livewire::test(Register::class)
            ->set('students.0.search', 'An')
            ->call('searchStudents', 0)
            ->assertSet('autocomplete.0.suggestions', [])
            ->assertSet('autocomplete.0.open', false);
    }

    public function test_register_succeeds_after_selecting_student_from_autocomplete(): void
    {
        $s = $this->setUpSchool();

        $component = Livewire::test(Register::class)
            ->set('students.0.search', 'And')
            ->call('searchStudents', 0);

        $suggestions = $component->get('autocomplete.0.suggestions');
        $this->assertNotEmpty($suggestions);

        $picked = $suggestions[0];

        $component
            ->call('selectStudent', 0, $picked['id'], $picked['name'], $picked['class'])
            ->set('name', 'Orang Tua Baru')
            ->set('phone', '081234567890')
            ->set('email', 'orangtua.baru@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));
    }

    // =========================================================================
    // 3. Dashboard Wali: angka Rupiah sungguhan, bukan kode
    // =========================================================================

    public function test_wali_dashboard_shows_rupiah_values(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // Verifikasi pembayaran agar total terbayar > 0
        $service = app(PaymentService::class);
        $payment = $service->submitTransfer(
            $invoice,
            (float) $invoice->amount,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );
        $service->verifyTransfer($payment, $s['bendahara']);
        $invoice->refresh();

        $this->actingAs($s['waliUser']);
        $response = Livewire::test(WaliDashboard::class);

        // Komponen harus berhasil dirender
        $response->assertOk();

        // Pastikan view dirender (tidak error)
        $html = $response->html();
        $this->assertStringContainsString('Rp', $html, 'Dashboard harus menampilkan angka Rupiah');
        $this->assertStringContainsString('250.000', $html, 'Total tagihan harus tampil sebagai angka Rupiah');
        $this->assertStringNotContainsString('@rupiah', $html, 'Direktif @rupiah tidak boleh tampil mentah di HTML');
    }

    public function test_wali_dashboard_total_paid_counts_only_verified_payments(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        // Hanya submit (pending) — belum diverifikasi
        $service->submitTransfer(
            $invoice,
            (float) $invoice->amount,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );

        $this->actingAs($s['waliUser']);
        $html = Livewire::test(WaliDashboard::class)->html();

        // Total tagihan tampil sebagai Rupiah
        $this->assertStringContainsString('Rp 250.000', $html, 'Total tagihan harus tampil sebagai Rupiah');
        // Total terbayar masih Rp 0 (belum diverifikasi)
        $this->assertStringContainsString('Rp 0', $html, 'Total terbayar harus Rp 0 selama pembayaran belum diverifikasi');
    }

    // =========================================================================
    // 4. Riwayat: Wali akses kwitansi milik anaknya (200) vs wali lain (403)
    // =========================================================================

    public function test_wali_can_access_own_receipt(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer(
            $invoice,
            (float) $invoice->amount,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );
        $service->verifyTransfer($payment, $s['bendahara']);
        $payment->refresh();

        // Wali pemilik siswa — harus boleh
        $this->actingAs($s['waliUser'])
            ->get(route('payments.receipt', $payment))
            ->assertOk();
    }

    public function test_other_wali_cannot_access_receipt(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer(
            $invoice,
            (float) $invoice->amount,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );
        $service->verifyTransfer($payment, $s['bendahara']);
        $payment->refresh();

        // Wali LAIN tidak boleh
        $this->actingAs($s['otherWaliUser'])
            ->get(route('payments.receipt', $payment))
            ->assertForbidden();
    }

    public function test_wali_can_download_own_receipt_pdf(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer(
            $invoice,
            (float) $invoice->amount,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );
        $service->verifyTransfer($payment, $s['bendahara']);
        $payment->refresh();

        $this->actingAs($s['waliUser'])
            ->get(route('payments.receipt.pdf', $payment))
            ->assertOk();
    }

    public function test_other_wali_cannot_download_receipt_pdf(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $service = app(PaymentService::class);

        $payment = $service->submitTransfer(
            $invoice,
            (float) $invoice->amount,
            UploadedFile::fake()->image('bukti.png'),
            $s['waliUser']
        );
        $service->verifyTransfer($payment, $s['bendahara']);
        $payment->refresh();

        $this->actingAs($s['otherWaliUser'])
            ->get(route('payments.receipt.pdf', $payment))
            ->assertForbidden();
    }

    // =========================================================================
    // 5. Alur Bayar: unggah bukti dari tombol Bayar per baris masuk antrean verif
    // =========================================================================

    public function test_pay_per_invoice_via_openPayForInvoice_queues_for_verification(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['waliUser']);
        Livewire::test(WaliInvoices::class)
            ->call('openPayForInvoice', $invoice->id, 'transfer')
            ->assertSet('showPayModal', true)
            ->assertSet('payMethod', 'transfer')
            ->assertSet('selectedIds', [$invoice->id]);
    }

    public function test_other_wali_cannot_open_pay_for_another_students_invoice(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // otherWali tidak punya akses ke tagihan wali lain
        $this->actingAs($s['otherWaliUser']);
        Livewire::test(WaliInvoices::class)
            ->call('openPayForInvoice', $invoice->id, 'transfer')
            ->assertSet('showPayModal', false);
    }

    public function test_submit_payment_via_per_invoice_flow_creates_pending_payment(): void
    {
        Storage::fake('local');
        $s = $this->setUpSchool();

        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['waliUser']);
        Livewire::test(WaliInvoices::class)
            ->call('openPayForInvoice', $invoice->id, 'transfer')
            ->set('proof', UploadedFile::fake()->image('bukti.png'))
            ->call('submitPayment')
            ->assertHasNoErrors();

        // Tagihan harus punya payment pending
        $payment = Payment::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($payment, 'Payment harus terbuat setelah submit');
        $this->assertSame('pending', $payment->status, 'Payment harus berstatus pending (antrean verifikasi)');
    }
}
