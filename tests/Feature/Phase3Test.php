<?php

namespace Tests\Feature;

use App\Livewire\Invoices\Create as InvoicesCreate;
use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 3 (PRD v1.4 F07, F09) — Buat Tagihan dan Input Transaksi terpadu.
 */
class Phase3Test extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    // =========================================================================
    // A. Buat Tagihan — checkbox multi-jenis
    // =========================================================================

    public function test_create_invoice_with_single_type_checkbox(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        Livewire::test(InvoicesCreate::class)
            ->set('payment_type_ids', [$s['sppType']->id])
            ->set('academic_year_id', $s['ay']->id)
            ->set('period', 'Juli 2026')
            ->set('due_date', now()->addMonth()->format('Y-m-d'))
            ->set('student_id', $s['student']->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('invoices', [
            'student_id'      => $s['student']->id,
            'payment_type_id' => $s['sppType']->id,
            'period'          => 'Juli 2026',
        ]);
    }

    public function test_create_invoice_requires_at_least_one_type(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        Livewire::test(InvoicesCreate::class)
            ->set('payment_type_ids', [])
            ->set('academic_year_id', $s['ay']->id)
            ->set('period', 'Juli 2026')
            ->set('due_date', now()->addMonth()->format('Y-m-d'))
            ->set('student_id', $s['student']->id)
            ->call('save')
            ->assertHasErrors(['payment_type_ids']);
    }

    public function test_create_bulk_invoice_with_category_filter_reguler_only(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        // Buat siswa beasiswa
        $beasiswaStudent = Student::create([
            'nis' => 'BWS001', 'name' => 'Siswa Beasiswa', 'gender' => 'P',
            'class_id' => $s['class']->id, 'academic_year_id' => $s['ay']->id,
            'entry_year' => 2026, 'status' => 'aktif', 'category' => 'beasiswa',
        ]);

        Livewire::test(InvoicesCreate::class)
            ->set('bulk', true)
            ->set('payment_type_ids', [$s['sppType']->id])
            ->set('academic_year_id', $s['ay']->id)
            ->set('period', 'Juli 2026')
            ->set('due_date', now()->addMonth()->format('Y-m-d'))
            ->set('targetReguler', true)
            ->set('targetBeasiswa', false)
            ->call('save')
            ->assertHasNoErrors();

        // Tagihan dibuat untuk reguler, tidak untuk beasiswa
        $this->assertDatabaseHas('invoices', [
            'student_id'      => $s['student']->id,
            'payment_type_id' => $s['sppType']->id,
        ]);
        $this->assertDatabaseMissing('invoices', [
            'student_id'      => $beasiswaStudent->id,
            'payment_type_id' => $s['sppType']->id,
        ]);
    }

    public function test_period_placeholder_contains_month_year(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        // Pastikan halaman bisa diakses dan form ada
        $response = $this->get(route('invoices.create'));
        $response->assertOk();
        // Placeholder "Juli 2026" ada di view
        $response->assertSee('Juli 2026', false);
    }

    // =========================================================================
    // B. Input Transaksi — alur SPP Tunai (Draft lalu Posting)
    // =========================================================================

    public function test_spp_tunai_draft_saves_without_creating_payment(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $this->actingAs($s['bendahara']);

        Livewire::test(TransactionsIndex::class)
            ->set('flow', 'spp_tunai')
            ->set('sppClassId', $s['class']->id)
            ->set('sppStudentId', $s['student']->id)
            ->set('sppInvoiceId', $invoice->id)
            ->set('sppAmount', '250000')
            ->set('transaction_date', now()->format('Y-m-d'))
            ->set('debit_account_id', $s['kas']->id)
            ->set('credit_account_id', $s['pendapatanSpp']->id)
            ->call('saveSppCash')
            ->assertHasNoErrors();

        // Draft dibuat
        $this->assertDatabaseHas('transactions', [
            'transaction_type' => 'spp_tunai',
            'status'           => 'draft',
            'amount'           => '250000.00',
        ]);

        // Tagihan BELUM berubah (masih unpaid)
        $this->assertSame('unpaid', $invoice->fresh()->status);

        // Belum ada payment
        $this->assertDatabaseMissing('payments', ['invoice_id' => $invoice->id]);
    }

    public function test_posting_spp_tunai_draft_creates_payment_and_updates_invoice(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $this->actingAs($s['bendahara']);

        // Simpan draft dulu
        Livewire::test(TransactionsIndex::class)
            ->set('flow', 'spp_tunai')
            ->set('sppClassId', $s['class']->id)
            ->set('sppStudentId', $s['student']->id)
            ->set('sppInvoiceId', $invoice->id)
            ->set('sppAmount', '250000')
            ->set('transaction_date', now()->format('Y-m-d'))
            ->set('debit_account_id', $s['kas']->id)
            ->set('credit_account_id', $s['pendapatanSpp']->id)
            ->call('saveSppCash');

        $draft = \App\Models\Transaction::where('transaction_type', 'spp_tunai')
            ->where('status', 'draft')->first();
        $this->assertNotNull($draft);

        // Posting via Livewire
        Livewire::test(TransactionsIndex::class)
            ->call('confirmPost', $draft->id)
            ->assertSet('postId', $draft->id)
            ->call('post')
            ->assertHasNoErrors();

        // Transaksi posted
        $this->assertDatabaseHas('transactions', [
            'id'     => $draft->id,
            'status' => 'posted',
        ]);

        // Payment dibuat dan terverifikasi
        $this->assertDatabaseHas('payments', [
            'invoice_id' => $invoice->id,
            'status'     => 'verified',
        ]);

        // Tagihan berubah menjadi lunas
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_spp_draft_amount_cannot_exceed_remaining(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $this->actingAs($s['bendahara']);

        Livewire::test(TransactionsIndex::class)
            ->set('flow', 'spp_tunai')
            ->set('sppClassId', $s['class']->id)
            ->set('sppStudentId', $s['student']->id)
            ->set('sppInvoiceId', $invoice->id)
            ->set('sppAmount', '999999')  // lebih dari sisa
            ->set('transaction_date', now()->format('Y-m-d'))
            ->set('debit_account_id', $s['kas']->id)
            ->set('credit_account_id', $s['pendapatanSpp']->id)
            ->call('saveSppCash')
            ->assertHasErrors(['sppAmount']);
    }

    public function test_spp_draft_requires_all_fields(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        Livewire::test(TransactionsIndex::class)
            ->set('flow', 'spp_tunai')
            ->call('saveSppCash')
            ->assertHasErrors(['sppClassId', 'sppStudentId', 'sppInvoiceId']);
    }
}
