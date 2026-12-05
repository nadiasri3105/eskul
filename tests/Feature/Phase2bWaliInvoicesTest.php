<?php

namespace Tests\Feature;

use App\Livewire\Wali\Invoices as WaliInvoices;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 2b (PRD v1.4 F08) — Tagihan + Pembayaran Wali terpadu.
 */
class Phase2bWaliInvoicesTest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // A. Redirect menu Pembayaran lama
    // =========================================================================

    public function test_old_payments_route_redirects_to_invoices(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['waliUser'])
            ->get(route('wali.payments'))
            ->assertRedirect();
    }

    // =========================================================================
    // B. Halaman Tagihan menampilkan daftar tagihan
    // =========================================================================

    public function test_wali_sees_own_invoices_on_unified_page(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['waliUser']);
        Livewire::test(WaliInvoices::class)
            ->assertSee($invoice->invoice_number);
    }

    public function test_wali_cannot_see_other_students_invoices(): void
    {
        $s = $this->setUpSchool();
        $ownInvoice   = $this->createInvoiceForStudent($s, $s['student']->id);
        $otherInvoice = $this->createInvoiceForStudent($s, $s['otherStudent']->id, '2026-08');

        $this->actingAs($s['waliUser']);
        Livewire::test(WaliInvoices::class)
            ->assertSee($ownInvoice->invoice_number)
            ->assertDontSee($otherInvoice->invoice_number);
    }

    // =========================================================================
    // C. Validasi backend saat bayar
    // =========================================================================

    public function test_wali_cannot_pay_other_students_invoice(): void
    {
        $s = $this->setUpSchool();
        $otherInvoice = $this->createInvoiceForStudent($s, $s['otherStudent']->id);

        Storage::fake('local');
        $this->actingAs($s['waliUser']);

        Livewire::test(WaliInvoices::class)
            ->set('selectedIds', [$otherInvoice->id])
            ->call('openPayModal', 'transfer')
            ->assertDispatched('notify');

        $this->assertDatabaseMissing('payments', ['invoice_id' => $otherInvoice->id]);
    }

    public function test_submit_payment_requires_proof_file(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['waliUser']);

        Livewire::test(WaliInvoices::class)
            ->set('selectedIds', [$invoice->id])
            ->set('payMethod', 'transfer')
            ->set('showPayModal', true)
            ->call('submitPayment')
            ->assertHasErrors(['proof']);
    }

    public function test_submit_payment_rejects_oversized_file(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        Storage::fake('local');

        $this->actingAs($s['waliUser']);
        $bigFile = UploadedFile::fake()->create('big.pdf', 2049, 'application/pdf');

        Livewire::test(WaliInvoices::class)
            ->set('selectedIds', [$invoice->id])
            ->set('payMethod', 'transfer')
            ->set('showPayModal', true)
            ->set('proof', $bigFile)
            ->call('submitPayment')
            ->assertHasErrors(['proof']);
    }

    // =========================================================================
    // D. Pembayaran sukses — satu tagihan
    // =========================================================================

    public function test_wali_can_submit_transfer_for_own_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        Storage::fake('local');

        $this->actingAs($s['waliUser']);
        $proof = UploadedFile::fake()->image('bukti.jpg');

        Livewire::test(WaliInvoices::class)
            ->set('selectedIds', [$invoice->id])
            ->call('openPayModal', 'transfer')
            ->assertSet('showPayModal', true)
            ->set('proof', $proof)
            ->call('submitPayment')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('payments', [
            'invoice_id'     => $invoice->id,
            'status'         => 'pending',
            'payment_method' => 'transfer',
        ]);
    }

    public function test_wali_can_submit_qris_for_own_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        Storage::fake('local');

        $this->actingAs($s['waliUser']);
        $proof = UploadedFile::fake()->image('qris_bukti.png');

        // Test langsung memanggil service untuk memverifikasi alur QRIS bekerja.
        // openPayModal hanya membuka UI; validasi backend ada di submitPayment.
        $payment = app(PaymentService::class)->submitTransferWithMethod(
            $invoice,
            (float) $invoice->remaining_amount,
            $proof,
            $s['waliUser'],
            'qris',
        );

        $this->assertDatabaseHas('payments', [
            'invoice_id'     => $invoice->id,
            'status'         => 'pending',
            'payment_method' => 'qris',
        ]);
        $this->assertSame('qris', $payment->payment_method);
    }

    // =========================================================================
    // E. Pembayaran multi-tagihan
    // =========================================================================

    public function test_wali_can_pay_multiple_invoices_at_once(): void
    {
        $s = $this->setUpSchool();
        $inv1 = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
        $inv2 = $this->createInvoiceForStudent($s, $s['student']->id, '2026-08');
        Storage::fake('local');

        $this->actingAs($s['waliUser']);
        $proof = UploadedFile::fake()->image('multi.jpg');

        Livewire::test(WaliInvoices::class)
            ->set('selectedIds', [$inv1->id, $inv2->id])
            ->call('openPayModal', 'transfer')
            ->set('proof', $proof)
            ->call('submitPayment')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('payments', ['invoice_id' => $inv1->id, 'status' => 'pending']);
        $this->assertDatabaseHas('payments', ['invoice_id' => $inv2->id, 'status' => 'pending']);
        $this->assertSame(2, Payment::where('submitted_by', $s['waliUser']->id)->count());
    }

    // =========================================================================
    // F. PaymentProofController — inline preview bukan download
    // =========================================================================

    public function test_proof_is_served_inline_for_bendahara(): void
    {
        $s = $this->setUpSchool();
        Storage::fake('local');
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $proof = UploadedFile::fake()->image('proof.jpg');
        $payment = app(PaymentService::class)->submitTransfer(
            $invoice, (float) $invoice->amount, $proof, $s['waliUser'],
        );

        $response = $this->actingAs($s['bendahara'])
            ->get(route('payments.proof', $payment));

        $response->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_proof_cannot_be_accessed_by_other_wali(): void
    {
        $s = $this->setUpSchool();
        Storage::fake('local');
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $proof = UploadedFile::fake()->image('proof.jpg');
        $payment = app(PaymentService::class)->submitTransfer(
            $invoice, (float) $invoice->amount, $proof, $s['waliUser'],
        );

        $this->actingAs($s['otherWaliUser'])
            ->get(route('payments.proof', $payment))
            ->assertStatus(403);
    }

    // =========================================================================
    // G. Riwayat — preview, unduh PDF, cetak tersedia untuk pembayaran terverifikasi
    // =========================================================================

    public function test_receipt_pdf_route_accessible_for_verified_payment(): void
    {
        $s = $this->setUpSchool();
        Storage::fake('local');
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $proof   = UploadedFile::fake()->image('p.jpg');
        $payment = app(PaymentService::class)->submitTransfer($invoice, (float) $invoice->amount, $proof, $s['waliUser']);
        app(PaymentService::class)->verifyTransfer($payment->fresh(), $s['bendahara']);

        $this->actingAs($s['waliUser'])
            ->get(route('payments.receipt.pdf', $payment->fresh()))
            ->assertOk();
    }

    public function test_receipt_pdf_not_accessible_for_pending_payment(): void
    {
        $s = $this->setUpSchool();
        Storage::fake('local');
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $proof   = UploadedFile::fake()->image('p.jpg');
        $payment = app(PaymentService::class)->submitTransfer($invoice, (float) $invoice->amount, $proof, $s['waliUser']);

        $this->actingAs($s['waliUser'])
            ->get(route('payments.receipt.pdf', $payment))
            ->assertStatus(404);
    }
}
