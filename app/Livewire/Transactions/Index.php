<?php

namespace App\Livewire\Transactions;

use App\Enums\TransactionStatus;
use App\Livewire\Concerns\RequiresBendahara;
use App\Models\ChartOfAccount;
use App\Models\Transaction;
use App\Services\AccountingService;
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
     * Saat jenis alur berganti, isi otomatis akun debit/kredit yang
     * disarankan bila masih kosong (murni kenyamanan UI; pengguna
     * tetap bebas memilih akun aktif mana pun).
     */
    public function updatedFlow(string $value): void
    {
        if (! in_array($value, ['penerimaan', 'pengeluaran'], true)) {
            $this->flow = 'penerimaan';
        }

        $this->applySuggestedAccounts(
            $this->flow === 'penerimaan' ? ['aset'] : ['beban'],
            $this->flow === 'penerimaan' ? ['pendapatan'] : ['aset'],
        );
    }

    public function create(): void
    {
        $this->resetForm();
        $this->dispatch('open-modal', name: 'form');
    }

    public function edit(int $id): void
    {
        $transaction = Transaction::findOrFail($id);

        // Transaksi SPP otomatis read-only; AccountingService juga
        // menolak di lapisan bawah (posting guard tetap berlaku).
        if ($transaction->isSpp()) {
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
            if ($editing === null || $editing->isSpp()) {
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

        if ($transaction->isSpp()) {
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

        // Guard backend: transaksi SPP read-only walau tombol disembunyikan.
        if ($transaction->isSpp()) {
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

        // Transaksi SPP selalu sudah diposting otomatis; jangan pernah
        // bisa diposting manual.
        if ($transaction->isSpp() || $transaction->status === TransactionStatus::Posted) {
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

        if ($transaction->isSpp()) {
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

        // Akun aktif untuk dropdown (backend juga menolak akun nonaktif
        // lewat AccountingService::validate).
        $accounts = ChartOfAccount::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        // Akun yang disarankan sesuai jenis alur (hanya pengisi cepat UI).
        [$suggestedDebit, $suggestedCredit] = $this->flow === 'penerimaan'
            ? [['aset'], ['pendapatan']]
            : [['beban'], ['aset']];

        return view('livewire.transactions.index', [
            'transactions' => $transactions,
            'accounts' => $accounts,
            'suggestedDebitTypes' => $suggestedDebit,
            'suggestedCreditTypes' => $suggestedCredit,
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
     * sesuai saran, hanya bila field masih kosong.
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
}
