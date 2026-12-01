<?php

namespace App\Livewire\ChartOfAccounts;

use App\Enums\AccountType;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\ChartOfAccount;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Bagan Akun'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    #[Url(history: true)]
    public string $filterType = '';

    #[Url(history: true)]
    public string $filterStatus = '';

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $type = '';

    /** Dikirim client, tetapi server selalu menghitung ulang dari tipe. */
    public string $normal_balance = '';

    public bool $is_active = true;

    /** True saat form dibuka untuk akun terpakai di jurnal (terkunci). */
    public bool $locked = false;

    public ?int $deleteId = null;

    protected function rules(): array
    {
        // Abaikan id sendiri saat ubah (built kondisional: 'NULL' literal
        // ditafsirkan berbeda antar versi validator).
        $codeUnique = $this->editingId
            ? 'unique:chart_of_accounts,code,'.$this->editingId
            : 'unique:chart_of_accounts,code';

        return [
            'code' => ['required', 'string', 'max:20', $codeUnique],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:'.implode(',', AccountType::values())],
            'is_active' => ['boolean'],
        ];
    }

    protected $validationAttributes = [
        'code' => 'kode',
        'name' => 'nama',
        'type' => 'tipe',
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterType(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->dispatch('open-modal', name: 'form');
    }

    public function edit(int $id): void
    {
        $account = ChartOfAccount::findOrFail($id);

        $this->editingId = $id;
        $this->code = $account->code;
        $this->name = $account->name;
        $this->type = $account->type;
        $this->normal_balance = $account->normal_balance;
        $this->is_active = (bool) $account->is_active;
        $this->locked = $account->isLocked();

        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        $validated = $this->validate();

        // Saldo normal SELALU dihitung server-side dari tipe;
        // nilai yang dikirim client diabaikan (disinkronkan ulang di bawah).
        $validated['normal_balance'] = ChartOfAccount::normalBalanceFor($validated['type'])->value;

        if ($this->editingId) {
            $account = ChartOfAccount::findOrFail($this->editingId);
            $old = [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'normal_balance' => $account->normal_balance,
            ];

            // Akun terpakai: kode, tipe, dan saldo normal tidak boleh berubah.
            if ($account->isUsed() && (
                $validated['code'] !== $account->code
                || $validated['type'] !== $account->type
                || $validated['normal_balance'] !== $account->normal_balance
            )) {
                $this->dispatch('notify', type: 'error', message: 'Akun sudah dipakai di jurnal. Kode, tipe, dan saldo normal tidak dapat diubah; hanya nama dan status aktif.');
                $this->addError('code', 'Akun terpakai di jurnal: kode, tipe, dan saldo normal terkunci.');

                return;
            }

            $account->update($validated);
            $new = [
                'code' => $account->code,
                'name' => $account->name,
                'type' => $account->type,
                'normal_balance' => $account->normal_balance,
            ];

            $changes = collect($old)
                ->filter(fn ($v, $k) => $v !== $new[$k])
                ->map(fn ($v, $k) => $k.' "'.$v.'" → "'.$new[$k].'"')
                ->implode(', ');

            AuditLogger::log(
                'update_account',
                $account,
                'Mengubah akun '.$account->code.' - '.$account->name.($changes ? ' ('.$changes.')' : '')
            );
        } else {
            $account = ChartOfAccount::create($validated);
            AuditLogger::log(
                'create_account',
                $account,
                'Menambah akun '.$account->code.' - '.$account->name.' ('.AccountType::from($account->type)->label().', '.ucfirst($account->normal_balance).')'
            );
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Akun berhasil disimpan.');
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-modal', name: 'delete');
    }

    public function destroy(): void
    {
        $account = ChartOfAccount::find($this->deleteId);

        if ($account === null) {
            $this->dispatch('close-modal');
            $this->deleteId = null;

            return;
        }

        // Backend check: akun yang sudah dipakai di jurnal tidak boleh dihapus.
        if ($account->isUsed()) {
            $this->dispatch('notify', type: 'error', message: 'Akun "'.$account->code.' - '.$account->name.'" sudah dipakai di jurnal dan tidak dapat dihapus. Nonaktifkan saja untuk berhenti memakainya.');
            $this->dispatch('close-modal');
            $this->deleteId = null;

            return;
        }

        $code = $account->code;
        $name = $account->name;
        $account->delete();
        AuditLogger::log('delete_account', null, 'Menghapus akun '.$code.' - '.$name.' (belum dipakai di jurnal)');

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Akun dihapus.');
        $this->deleteId = null;
    }

    /**
     * Aktif/nonaktif — boleh untuk akun terpakai
     * (hanya berhenti dipakai di transaksi baru).
     */
    public function toggle(int $id): void
    {
        $account = ChartOfAccount::findOrFail($id);
        $old = $account->is_active ? 'Aktif' : 'Tidak Aktif';
        $account->is_active = ! $account->is_active;
        $account->save();
        $new = $account->is_active ? 'Aktif' : 'Tidak Aktif';

        AuditLogger::log(
            'toggle_account_status',
            $account,
            'Mengubah status akun '.$account->code.' - '.$account->name.': '.$old.' → '.$new
        );

        $this->dispatch('notify', type: 'success', message: 'Status akun diperbarui.');
    }

    public function render()
    {
        $accounts = ChartOfAccount::query()
            ->when($this->search, function ($q) {
                $term = "%{$this->search}%";
                $q->where(fn ($w) => $w
                    ->where('code', 'like', $term)
                    ->orWhere('name', 'like', $term));
            })
            ->when($this->filterType !== '', fn ($q) => $q->where('type', $this->filterType))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('is_active', $this->filterStatus === 'aktif'))
            ->orderBy('code')
            ->paginate(12);

        // Peta akun terpakai untuk menyembunyikan tombol hapus di UI.
        // Penghapusan tetap ditolak di backend (destroy) walau tombol
        // dipaksa via request langsung.
        $usedMap = $accounts->getCollection()
            ->mapWithKeys(fn ($a) => [$a->id => $a->isUsed()]);

        return view('livewire.chart-of-accounts.index', [
            'accounts' => $accounts,
            'accountTypes' => AccountType::cases(),
            'usedMap' => $usedMap,
        ]);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->code = '';
        $this->name = '';
        $this->type = '';
        $this->normal_balance = '';
        $this->is_active = true;
        $this->locked = false;
        $this->resetErrorBag();
    }
}
