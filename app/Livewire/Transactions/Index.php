<?php

namespace App\Livewire\Transactions;

use App\Enums\TransactionStatus;
use App\Livewire\Concerns\RequiresBendahara;
use App\Models\ChartOfAccount;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Transaction;
use App\Services\AccountingService;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

/**
 * Fase 3 Butir 2 Bagian B (PRD F09) — Input Transaksi.
 *
 * Daftar transaksi (filter status, periode, cari nomor/keterangan) dan
 * form tambah/ubah draft. Pilihan "Penerimaan"/"Pengeluaran" hanya
 * membantu mengisi akun yang disarankan di UI; tidak ada kolom baru
 * di DB (transaction_type tetap "umum"). Semua mutasi lewat
 * AccountingService supaya guard status, nomor bukti, jurnal, dan
 * audit trail terjaga.
 */
#[Layout('layouts.app', ['title' => 'Input Transaksi'])]
class Index extends Component
{
    use RequiresBendahara, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    /** Filter jenis transaksi: umum / spp_tunai / spp_transfer. */
    #[Url(history: true)]
    public string $filterType = '';

    #[Url(history: true)]
    public string $dateFrom = '';

    #[Url(history: true)]
    public string $dateTo = '';

    /** Jenis alur transaksi — HANYA pembantu UI (tidak disimpan ke DB). */
    public string $flow = 'penerimaan';

    // ---- SPP Tunai fields (hanya untuk flow = spp_tunai) ----
    public ?int $sppClassId   = null;
    public ?int $sppStudentId = null;
    public ?int $sppInvoiceId = null;
    public string $sppAmount  = '';
    /** Sisa tagihan yang dipilih (read-only, diisi updatedSppInvoiceId). */
    public string $sppRemaining = '';

    public ?int $editingId = null;

    public string $transaction_date = '';

    public string $description = '';

    public string $amount = '';

    public ?int $debit_account_id = null;

    public ?int $credit_account_id = null;

    public ?int $deleteId = null;

    public ?int $postId = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterType(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    /**
     * Saat jenis alur berganti, isi ulang akun debit/kredit sesuai jenis baru.
     * PRD v1.5 F09: "Saat jenis dipilih atau diganti, Akun Debit dan Akun Kredit
     * langsung terisi default dan terganti ulang sesuai jenis baru."
     */
    public function updatedFlow(string $value): void
    {
        if (! in_array($value, ['penerimaan', 'pengeluaran', 'spp_tunai'], true)) {
            $this->flow = 'penerimaan';
        }

        if ($this->flow === 'spp_tunai') {
            // Reset SPP fields saat alur diganti ke SPP tunai.
            $this->sppClassId   = null;
            $this->sppStudentId = null;
            $this->sppInvoiceId = null;
            $this->sppAmount    = '';
            $this->sppRemaining = '';
            return;
        }

        // PRD v1.5: selalu isi ulang (tidak hanya jika kosong) saat jenis berubah.
        $this->forceDefaultAccounts(
            $this->flow === 'penerimaan' ? ['aset'] : ['beban'],
            $this->flow === 'penerimaan' ? ['pendapatan'] : ['aset'],
        );
    }

    /** Saat kelas diganti, reset siswa dan tagihan. */
    public function updatedSppClassId(): void
    {
        $this->sppStudentId = null;
        $this->sppInvoiceId = null;
        $this->sppAmount    = '';
        $this->sppRemaining = '';
    }

    /** Saat siswa diganti, reset tagihan. */
    public function updatedSppStudentId(): void
    {
        $this->sppInvoiceId = null;
        $this->sppAmount    = '';
        $this->sppRemaining = '';
    }

    /** Saat tagihan diganti, isi sisa otomatis ke sppAmount. */
    public function updatedSppInvoiceId(): void
    {
        if (! $this->sppInvoiceId) {
            $this->sppAmount    = '';
            $this->sppRemaining = '';
            return;
        }

        $invoice = Invoice::find($this->sppInvoiceId);
        if ($invoice) {
            $this->sppRemaining = number_format((float) $invoice->remaining_amount, 0, ',', '.');
            $this->sppAmount    = (string) (float) $invoice->remaining_amount;
        }
    }

    public function create(): void
    {
        $this->resetForm();
        // PRD v1.5 F09: isi default akun sesuai flow saat form baru dibuka.
        $this->applySuggestedAccounts(
            ['aset'],      // penerimaan default: debit aset
            ['pendapatan'], // penerimaan default: kredit pendapatan
        );
        $this->dispatch('open-modal', name: 'form');
    }

    public function edit(int $id): void
    {
        $transaction = Transaction::findOrFail($id);

        // SPP otomatis (punya payment) read-only; SPP draft bisa diedit.
        // AccountingService juga menolak di lapisan bawah.
        if ($transaction->isSpp() && $transaction->payment_id !== null) {
            $this->dispatch('notify', type: 'error', message: 'Transaksi SPP ('.$transaction->typeLabel().') dibuat otomatis dari pembayaran dan tidak dapat diubah.');

            return;
        }

        // Posted tidak bisa diubah; service juga menolak, ini hanya
        // mencegah form terbuka untuk transaksi terkunci.
        if ($transaction->status === TransactionStatus::Posted) {
            $this->dispatch('notify', type: 'error', message: 'Transaksi yang sudah diposting tidak dapat diubah.');

            return;
        }

        $this->editingId = $id;
        $this->transaction_date = $transaction->transaction_date->format('Y-m-d');
        $this->description = (string) $transaction->description;
        $this->amount = number_format((float) $transaction->amount, 2, '.', '');
        $this->debit_account_id = $transaction->debit_account_id;
        $this->credit_account_id = $transaction->credit_account_id;

        // Jenis alur disimpulkan dari tipe akun supaya form terasa benar
        // saat draft yang dibuka sebelumnya memakai pasangan beban/kas.
        $debitAccount = ChartOfAccount::find($this->debit_account_id);
        $this->flow = ($debitAccount !== null && $debitAccount->type === 'beban') ? 'pengeluaran' : 'penerimaan';

        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        // Validasi awal dengan pesan bahasa Indonesia; validasi
        // sesungguhnya (termasuk akun aktif) tetap di AccountingService.
        $validated = $this->validate($this->formRules(), $this->formMessages(), $this->formAttributes());

        // Transaksi SPP tidak boleh diubah lewat aksi apa pun.
        if ($this->editingId !== null) {
            $editing = Transaction::find($this->editingId);
            if ($editing === null || ($editing->isSpp() && $editing->payment_id !== null)) {
                $this->dispatch('notify', type: 'error', message: 'Transaksi SPP dibuat otomatis dari pembayaran dan tidak dapat diubah.');
                $this->dispatch('close-modal');
                $this->resetForm();

                return;
            }
        }

        $data = [
            'transaction_type' => 'umum',
            'transaction_date' => $validated['transaction_date'],
            'description' => $validated['description'],
            'amount' => $validated['amount'],
            'debit_account_id' => $validated['debit_account_id'],
            'credit_account_id' => $validated['credit_account_id'],
        ];

        $service = app(AccountingService::class);
        $user = auth()->user();

        try {
            if ($this->editingId !== null) {
                $transaction = Transaction::findOrFail($this->editingId);
                $service->update($transaction, $data, $user);
                $message = 'Draft transaksi berhasil diubah.';
            } else {
                $service->create($data, $user);
                $message = 'Draft transaksi berhasil disimpan.';
            }
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $messageText) {
                    $this->addError($field, $messageText);
                }
            }

            return;
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());

            return;
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: $message);
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $transaction = Transaction::find($id);

        if ($transaction === null) {
            return;
        }

        if ($transaction->isSpp() && $transaction->payment_id !== null) {
            $this->dispatch('notify', type: 'error', message: 'Transaksi SPP dibuat otomatis dari pembayaran dan tidak dapat dihapus.');

            return;
        }

        $this->deleteId = $id;
        $this->dispatch('open-modal', name: 'delete');
    }

    public function destroy(): void
    {
        $transaction = Transaction::find($this->deleteId);

        if ($transaction === null) {
            $this->dispatch('close-modal');
            $this->deleteId = null;

            return;
        }

        // Guard backend: SPP otomatis read-only; SPP draft boleh dihapus.
        if ($transaction->isSpp() && $transaction->payment_id !== null) {
            $this->dispatch('notify', type: 'error', message: 'Transaksi SPP dibuat otomatis dari pembayaran dan tidak dapat dihapus.');
            $this->dispatch('close-modal');
            $this->deleteId = null;

            return;
        }

        try {
            app(AccountingService::class)->delete($transaction, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Draft transaksi dihapus.');
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }

        $this->dispatch('close-modal');
        $this->deleteId = null;
    }

    public function confirmPost(int $id): void
    {
        $transaction = Transaction::find($id);

        if ($transaction === null) {
            return;
        }

        // SPP otomatis (punya payment) sudah posted; SPP draft justru
        // harus diposting manual (alur baru Fase 3). Posted biasa ditolak.
        $sppLocked = $transaction->isSpp() && $transaction->payment_id !== null;
        if ($sppLocked || $transaction->status === TransactionStatus::Posted) {
            $this->dispatch('notify', type: 'error', message: 'Transaksi ini tidak bisa diposting manual.');

            return;
        }

        $this->postId = $id;
        $this->dispatch('open-modal', name: 'post');
    }

    public function post(): void
    {
        $transaction = Transaction::find($this->postId);

        if ($transaction === null) {
            $this->dispatch('close-modal');
            $this->postId = null;

            return;
        }

        if ($transaction->isSpp() && $transaction->payment_id !== null) {
            $this->dispatch('notify', type: 'error', message: 'Transaksi SPP sudah diposting otomatis saat pembayaran dicatat.');
            $this->dispatch('close-modal');
            $this->postId = null;

            return;
        }

        try {
            app(AccountingService::class)->post($transaction, auth()->user());
            $this->dispatch('notify', type: 'success', message: 'Transaksi '.$transaction->transaction_number.' berhasil diposting ke jurnal.');
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }

        $this->dispatch('close-modal');
        $this->postId = null;
    }

    // ---- SPP Tunai ----

    /**
     * Simpan draft SPP Tunai. Berbeda dengan SPP otomatis (recordSppCashPayment),
     * alur ini menyimpan Draft lebih dulu — pengguna harus menekan Posting.
     * Ini sesuai PRD v1.4 F09: Simpan = Draft, Posting = Jurnal + update tagihan.
     */
    public function saveSppCash(): void
    {
        $this->validate([
            'sppClassId'   => ['required', 'integer', 'exists:classes,id'],
            'sppStudentId' => ['required', 'integer', 'exists:students,id'],
            'sppInvoiceId' => ['required', 'integer', 'exists:invoices,id'],
            'sppAmount'    => ['required', 'numeric', 'gt:0'],
            'transaction_date' => ['required', 'date'],
            'debit_account_id'  => ['required', 'integer'],
            'credit_account_id' => ['required', 'integer'],
        ], [
            'sppClassId.required'    => 'Pilih kelas.',
            'sppStudentId.required'  => 'Pilih siswa.',
            'sppInvoiceId.required'  => 'Pilih tagihan.',
            'sppAmount.required'     => 'Nominal wajib diisi.',
            'sppAmount.gt'           => 'Nominal harus lebih dari 0.',
            'transaction_date.required' => 'Tanggal wajib diisi.',
            'debit_account_id.required'  => 'Akun Debit wajib dipilih.',
            'credit_account_id.required' => 'Akun Kredit wajib dipilih.',
        ]);

        $invoice = Invoice::find($this->sppInvoiceId);
        if (! $invoice) {
            $this->dispatch('notify', type: 'error', message: 'Tagihan tidak ditemukan.');
            return;
        }

        // Validasi backend: tagihan milik siswa yang dipilih, kelas benar.
        if ((int) $invoice->student_id !== (int) $this->sppStudentId) {
            $this->addError('sppInvoiceId', 'Tagihan tidak cocok dengan siswa yang dipilih.');
            return;
        }

        $remaining = (float) $invoice->remaining_amount;
        if ($remaining <= 0) {
            $this->addError('sppInvoiceId', 'Tagihan ini sudah lunas.');
            return;
        }

        $amount = (float) $this->sppAmount;
        if ($amount > $remaining + 0.0001) {
            $this->addError('sppAmount', 'Nominal melebihi sisa tagihan (Rp '.number_format($remaining, 0, ',', '.').').');
            return;
        }

        $data = [
            'transaction_type'  => 'spp_tunai',
            'transaction_date'  => $this->transaction_date,
            'description'       => 'SPP tunai '.$invoice->invoice_number.' — '.($invoice->student?->name ?? 'siswa'),
            'amount'            => $this->sppAmount,
            'debit_account_id'  => $this->debit_account_id,
            'credit_account_id' => $this->credit_account_id,
        ];

        try {
            // Simpan sebagai Draft (belum memengaruhi tagihan atau jurnal).
            app(AccountingService::class)->createSppDraft($data, auth()->user(), $invoice->id);
            $this->dispatch('notify', type: 'success', message: 'Draft SPP tunai berhasil disimpan. Tekan Posting untuk menyelesaikan.');
            $this->dispatch('close-modal');
            $this->resetForm();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }
        } catch (RuntimeException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }
    }

    public function render()
    {
        $transactions = Transaction::query()
            ->with(['debitAccount', 'creditAccount'])
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterType !== '', fn ($q) => $q->where('transaction_type', $this->filterType))
            ->when($this->dateFrom !== '', fn ($q) => $q->where('transaction_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->where('transaction_date', '<=', $this->dateTo))
            ->when($this->search !== '', function ($q) {
                $term = "%{$this->search}%";
                $q->where(fn ($w) => $w
                    ->where('transaction_number', 'like', $term)
                    ->orWhere('description', 'like', $term));
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(12);

        $accounts = ChartOfAccount::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        // Data untuk form SPP Tunai.
        $sppClasses  = SchoolClass::active()->orderBy('grade')->orderBy('name')->get();
        $sppStudents = $this->sppClassId
            ? Student::where('class_id', $this->sppClassId)->where('status', 'aktif')->orderBy('name')->get()
            : collect();
        $sppInvoices = $this->sppStudentId
            ? Invoice::where('student_id', $this->sppStudentId)
                ->whereIn('status', ['unpaid', 'partial', 'overdue'])
                ->with('paymentType')
                ->get()
            : collect();

        // Akun default SPP tunai (Kas debit, Pendapatan SPP kredit).
        if ($this->flow === 'spp_tunai' && $this->debit_account_id === null) {
            $kasAccount = ChartOfAccount::where('code', PaymentService::KAS_CODE)->where('is_active', true)->first();
            $this->debit_account_id = $kasAccount?->id;
        }
        if ($this->flow === 'spp_tunai' && $this->credit_account_id === null) {
            $sppAccount = ChartOfAccount::where('code', PaymentService::PENDAPATAN_SPP_CODE)->where('is_active', true)->first();
            $this->credit_account_id = $sppAccount?->id;
        }

        [$suggestedDebit, $suggestedCredit] = match ($this->flow) {
            'pengeluaran' => [['beban'], ['aset']],
            'spp_tunai'   => [['aset'], ['pendapatan']],
            default       => [['aset'], ['pendapatan']],
        };

        return view('livewire.transactions.index', [
            'transactions'       => $transactions,
            'accounts'           => $accounts,
            'suggestedDebitTypes'  => $suggestedDebit,
            'suggestedCreditTypes' => $suggestedCredit,
            'sppClasses'         => $sppClasses,
            'sppStudents'        => $sppStudents,
            'sppInvoices'        => $sppInvoices,
        ]);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->flow = 'penerimaan';
        $this->transaction_date = now()->format('Y-m-d');
        $this->description = '';
        $this->amount = '';
        $this->debit_account_id = null;
        $this->credit_account_id = null;
        // SPP Tunai fields
        $this->sppClassId   = null;
        $this->sppStudentId = null;
        $this->sppInvoiceId = null;
        $this->sppAmount    = '';
        $this->sppRemaining = '';
        $this->resetErrorBag();
    }

    protected function formRules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'debit_account_id' => ['required', 'integer'],
            'credit_account_id' => ['required', 'integer'],
        ];
    }

    /** Pesan validasi bahasa Indonesia (tanpa istilah teknis). */
    protected function formMessages(): array
    {
        return [
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
            'description.required' => 'Keterangan wajib diisi.',
            'description.max' => 'Keterangan terlalu panjang (maksimal 1000 karakter).',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.gt' => 'Nominal harus lebih besar dari nol.',
            'debit_account_id.required' => 'Akun Debit wajib dipilih.',
            'debit_account_id.integer' => 'Akun Debit tidak valid.',
            'credit_account_id.required' => 'Akun Kredit wajib dipilih.',
            'credit_account_id.integer' => 'Akun Kredit tidak valid.',
        ];
    }

    protected function formAttributes(): array
    {
        return [
            'transaction_date' => 'Tanggal',
            'description' => 'Keterangan',
            'amount' => 'Nominal',
            'debit_account_id' => 'Akun Debit',
            'credit_account_id' => 'Akun Kredit',
        ];
    }

    /**
     * Isi akun debit/kredit dengan akun aktif pertama yang bertipe
     * sesuai saran, hanya bila field masih kosong (dipakai saat create).
     */
    protected function applySuggestedAccounts(array $debitTypes, array $creditTypes): void
    {
        if ($this->debit_account_id === null) {
            $account = ChartOfAccount::query()
                ->where('is_active', true)
                ->whereIn('type', $debitTypes)
                ->orderBy('code')
                ->first();
            $this->debit_account_id = $account?->id;
        }

        if ($this->credit_account_id === null) {
            $account = ChartOfAccount::query()
                ->where('is_active', true)
                ->whereIn('type', $creditTypes)
                ->orderBy('code')
                ->first();
            $this->credit_account_id = $account?->id;
        }
    }

    /**
     * Selalu isi ulang akun debit/kredit sesuai tipe, tanpa memeriksa
     * apakah sudah terisi. Dipakai saat jenis alur diganti (PRD v1.5 F09).
     */
    protected function forceDefaultAccounts(array $debitTypes, array $creditTypes): void
    {
        $debit = ChartOfAccount::query()
            ->where('is_active', true)
            ->whereIn('type', $debitTypes)
            ->orderBy('code')
            ->first();
        $this->debit_account_id = $debit?->id;

        $credit = ChartOfAccount::query()
            ->where('is_active', true)
            ->whereIn('type', $creditTypes)
            ->orderBy('code')
            ->first();
        $this->credit_account_id = $credit?->id;
    }
}
