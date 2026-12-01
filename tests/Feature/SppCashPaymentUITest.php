<?php

namespace Tests\Feature;

use App\Livewire\Payments\Index as PaymentsIndex;
use App\Livewire\Transactions\Index as TransactionsIndex;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\SchoolSetup;
use Tests\TestCase;

/**
 * Fase 3 Butir 2 Tahap B (opsi A) — alur pembayaran tunai SPP lewat
 * komponen Livewire Payments\Index.
 *
 * Nominal TIDAK dikirim client: dihitung server dari sisa tagihan
 * (PaymentService::recordSppCashPayment). Bayar kedua ditolak dan
 * ditampilkan sebagai notifikasi bahasa Indonesia, bukan error 500.
 * Transaksi spp_* read-only di halaman Input Transaksi.
 */
class SppCashPaymentUITest extends TestCase
{
    use RefreshDatabase, SchoolSetup;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Storage::fake('local');
    }

    // -----------------------------------------------------------------
    // Alur tunai via komponen Livewire
    // -----------------------------------------------------------------

    public function test_bendahara_can_pay_spp_cash_full_remaining_via_component(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['bendahara']);

        $component = Livewire::test(PaymentsIndex::class)
            ->call('selectInvoice', $invoice->id)
            ->set('notes', 'SPP Juli tunai')
            ->call('paySppCash');

        // Notifikasi sukses (dispatch), bukan error.
        $component->assertDispatched('notify');

        // Payment terverifikasi, nominal = sisa penuh (bukan dari form).
        $payment = Payment::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('verified', $payment->status);
        $this->assertSame('tunai', $payment->payment_method);
        $this->assertSame('250000.00', (string) $payment->amount);

        // Transaksi spp_tunai posted + jurnal seimbang.
        $transaction = Transaction::where('payment_id', $payment->id)->first();
        $this->assertNotNull($transaction);
        $this->assertSame('spp_tunai', $transaction->transaction_type);
        $this->assertSame('posted', $transaction->status->value);

        $lines = $transaction->journalEntry()->first()->lines()->get();
        $this->assertSame(0, bccomp((string) $lines->sum('debit'), (string) $lines->sum('credit'), 2));

        // Tagihan lunas; form dikosongkan.
        $this->assertSame('paid', $invoice->fresh()->status);
        $component->assertSet('selectedInvoiceId', null);
    }

    public function test_partial_invoice_pays_remaining_not_full_amount(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        // Cicilan sah lewat transfer terverifikasi: 100000.
        $service = app(PaymentService::class);
        $transfer = $service->submitTransfer($invoice, 100000, \Illuminate\Http\UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'), $s['waliUser']);
        $service->verifyTransfer($transfer, $s['bendahara']);

        $invoice->refresh();
        $this->assertSame('150000.00', (string) $invoice->remaining_amount);

        $this->actingAs($s['bendahara']);

        Livewire::test(PaymentsIndex::class)
            ->call('selectInvoice', $invoice->id)
            ->call('paySppCash')
            ->assertDispatched('notify');

        $payment = Payment::where('invoice_id', $invoice->id)->where('payment_method', 'tunai')->first();
        $this->assertSame('150000.00', (string) $payment->amount);
        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_second_payment_is_rejected_with_indonesian_notification_not_500(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);

        $this->actingAs($s['bendahara']);

        // Pembayaran pertama sukses.
        Livewire::test(PaymentsIndex::class)
            ->call('selectInvoice', $invoice->id)
            ->call('paySppCash')
            ->assertDispatched('notify');

        $transaction = Transaction::where('transaction_type', 'spp_tunai')->first();
        $this->assertNotNull($transaction);

        // Bayar kedua: ditolak server, tampil sebagai notifikasi
        // bahasa Indonesia, respons tetap 200 (bukan 500).
        $second = Livewire::test(PaymentsIndex::class)
            ->call('selectInvoice', $invoice->id)
            ->call('paySppCash');

        $second->assertStatus(200)->assertHasNoErrors();

        // Notifikasi error berisi pesan Indonesia "sudah lunas".
        $second->assertDispatched('notify', function (string $event, array $params) {
            return ($params['type'] ?? '') === 'error'
                && str_contains((string) ($params['message'] ?? ''), 'sudah lunas');
        });

        // Tidak ada payment/ transaksi/ jurnal kedua.
        $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->count());
        $this->assertSame(1, Transaction::where('transaction_type', 'spp_tunai')->count());
        $this->assertSame(1, \App\Models\JournalEntry::where('transaction_id', $transaction->id)->count());
    }

    public function test_paying_without_selecting_invoice_shows_validation_error(): void
    {
        $s = $this->setUpSchool();
        $this->actingAs($s['bendahara']);

        $component = Livewire::test(PaymentsIndex::class)
            ->set('selectedInvoiceId', null)
            ->call('paySppCash');

        // Validasi gagal sebagai error form (Indonesia), bukan 500.
        $component->assertHasErrors(['selectedInvoiceId']);
    }

    // -----------------------------------------------------------------
    // Halaman Input Transaksi: spp_* read-only
    // -----------------------------------------------------------------

    public function test_transactions_page_shows_spp_transactions_with_type_filter(): void
    {
        $s = $this->setUpSchool();
        $invoiceA = $this->createInvoiceForStudent($s, $s['student']->id, '2026-07');
        $invoiceB = $this->createInvoiceForStudent($s, $s['otherStudent']->id, '2026-07');

        $service = app(PaymentService::class);

        // spp_tunai (lunas tagihan A via komponen/service).
        $resultTunai = $service->recordSppCashPayment($invoiceA, $s['bendahara']);
        $sppTunai = $resultTunai['transaction'];

        // spp_transfer (cicilan tagihan B oleh wali, lalu diverifikasi).
        $transfer = $service->submitTransfer(
            $invoiceB,
            100000,
            \Illuminate\Http\UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
            $s['otherWaliUser'],
        );
        $service->verifyTransfer($transfer, $s['bendahara']);
        $sppTransfer = Transaction::where('transaction_type', 'spp_transfer')->first();
        $this->assertNotNull($sppTransfer);

        // umum (draft manual via AccountingService).
        $umum = app(\App\Services\AccountingService::class)->create([
            'transaction_type' => 'umum',
            'transaction_date' => now()->toDateString(),
            'description' => 'Transaksi umum uji filter',
            'amount' => 10000,
            'debit_account_id' => $s['bank']->id,
            'credit_account_id' => $s['pendapatanSpp']->id,
        ], $s['bendahara']);

        $this->actingAs($s['bendahara']);

        // Kontrol data: tiga transaksi berbeda jenis, nomor bukti unik.
        $this->assertSame('umum', $umum->transaction_type);
        $this->assertNotSame($umum->transaction_number, $sppTunai->transaction_number);
        $this->assertNotSame($umum->transaction_number, $sppTransfer->transaction_number);

        // Tanpa filter: ketiga nomor bukti tampil.
        Livewire::test(TransactionsIndex::class)
            ->assertSee($umum->transaction_number)
            ->assertSee($sppTunai->transaction_number)
            ->assertSee($sppTransfer->transaction_number);

        // Filter spp_tunai: hanya nomor spp_tunai yang tampil.
        Livewire::test(TransactionsIndex::class)
            ->set('filterType', 'spp_tunai')
            ->assertSee($sppTunai->transaction_number)
            ->assertDontSee($umum->transaction_number)
            ->assertDontSee($sppTransfer->transaction_number);

        // Filter spp_transfer: hanya nomor spp_transfer yang tampil.
        Livewire::test(TransactionsIndex::class)
            ->set('filterType', 'spp_transfer')
            ->assertSee($sppTransfer->transaction_number)
            ->assertDontSee($umum->transaction_number)
            ->assertDontSee($sppTunai->transaction_number);

        // Filter umum: hanya nomor umum yang tampil.
        Livewire::test(TransactionsIndex::class)
            ->set('filterType', 'umum')
            ->assertSee($umum->transaction_number)
            ->assertDontSee($sppTunai->transaction_number)
            ->assertDontSee($sppTransfer->transaction_number);
    }

    public function test_spp_transaction_cannot_be_edited_or_deleted_via_livewire_actions(): void
    {
        $s = $this->setUpSchool();
        $invoice = $this->createInvoiceForStudent($s, $s['student']->id);
        $result = app(PaymentService::class)->recordSppCashPayment($invoice, $s['bendahara']);
        $transaction = $result['transaction'];

        $this->actingAs($s['bendahara']);

        // edit() ditolak: notifikasi error, form tidak terbuka.
        Livewire::test(TransactionsIndex::class)
            ->call('edit', $transaction->id)
            ->assertDispatched('notify')
            ->assertNotSet('editingId', $transaction->id);

        // destroy() ditolak walau deleteId disetek langsung dari client.
        Livewire::test(TransactionsIndex::class)
            ->set('deleteId', $transaction->id)
            ->call('destroy')
            ->assertDispatched('notify');

        $this->assertNotNull(Transaction::find($transaction->id));

        // save() dengan editingId transaksi SPP ditolak juga.
        Livewire::test(TransactionsIndex::class)
            ->set('editingId', $transaction->id)
            ->set('transaction_date', now()->format('Y-m-d'))
            ->set('description', 'Coba ubah SPP')
            ->set('amount', '1')
            ->set('debit_account_id', $s['bank']->id)
            ->set('credit_account_id', $s['pendapatanSpp']->id)
            ->call('save')
            ->assertDispatched('notify');

        $transaction->refresh();
        $this->assertSame('SPP tunai tagihan '.$invoice->invoice_number.' — '.($invoice->student?->name ?? 'siswa'), $transaction->description);
        $this->assertSame('250000.00', (string) $transaction->amount);

        // post() manual juga ditolak.
        Livewire::test(TransactionsIndex::class)
            ->set('postId', $transaction->id)
            ->call('post')
            ->assertDispatched('notify');

        $this->assertSame(1, Transaction::where('payment_id', $result['payment']->id)->count());
    }
}
