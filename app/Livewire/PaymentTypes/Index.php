<?php

namespace App\Livewire\PaymentTypes;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\PaymentType;
use App\Services\AuditLogger;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Jenis Pembayaran'])]
class Index extends Component
{
    use RequiresAdmin, WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public bool $is_active = true;
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    public function updatingSearch(): void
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
        $type = PaymentType::findOrFail($id);
        $this->editingId = $id;
        $this->name = $type->name;
        $this->description = $type->description ?? '';
        $this->is_active = (bool) $type->is_active;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        $validated = $this->validate();
        $validated['description'] = $validated['description'] ?: null;

        if ($this->editingId) {
            $type = PaymentType::findOrFail($this->editingId);
            $type->update($validated);
            AuditLogger::log('update_payment_type', $type, "Mengubah jenis pembayaran {$type->name}");
        } else {
            $type = PaymentType::create($validated);
            AuditLogger::log('create_payment_type', $type, "Menambah jenis pembayaran {$type->name}");
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Jenis pembayaran berhasil disimpan.');
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-modal', name: 'delete');
    }

    public function destroy(): void
    {
        try {
            $type = PaymentType::findOrFail($this->deleteId);
            $name = $type->name;
            $type->delete();
            AuditLogger::log('delete_payment_type', null, "Menghapus jenis pembayaran {$name}");
            $this->dispatch('notify', type: 'success', message: 'Jenis pembayaran dihapus.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->dispatch('notify', type: 'error', message: 'Jenis pembayaran tidak dapat dihapus karena masih memiliki tagihan terkait.');
        }

        $this->dispatch('close-modal');
        $this->deleteId = null;
    }

    public function toggle(int $id): void
    {
        $type = PaymentType::findOrFail($id);
        $type->is_active = ! $type->is_active;
        $type->save();
        $this->dispatch('notify', type: 'success', message: 'Status diperbarui.');
    }

    public function render()
    {
        $types = PaymentType::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(12);

        return view('livewire.payment-types.index', compact('types'));
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->description = '';
        $this->is_active = true;
        $this->resetErrorBag();
    }
}
