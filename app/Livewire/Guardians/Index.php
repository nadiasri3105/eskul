<?php

namespace App\Livewire\Guardians;

use App\Enums\Role;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Data Wali'])]
class Index extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public ?int $editingId = null; // guardian id
    public ?int $editingUserId = null;
    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $password = '';
    public array $studentIds = [];
    public ?int $deleteId = null;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:6'],
            'studentIds' => ['array'],
            'studentIds.*' => ['exists:students,id'],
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
        $guardian = Guardian::with(['user', 'students'])->findOrFail($id);
        $this->editingId = $id;
        $this->editingUserId = $guardian->user_id;
        $this->name = $guardian->user->name;
        $this->email = $guardian->user->email;
        $this->phone = $guardian->phone ?? '';
        $this->address = $guardian->address ?? '';
        $this->password = '';
        $this->studentIds = $guardian->students->pluck('id')->map(fn ($v) => (string) $v)->toArray();
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'form');
    }

    public function save(): void
    {
        // Email uniqueness, ignoring the current user on edit.
        $this->validate();
        $emailRule = ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($this->editingUserId)];
        $this->validateOnly('email', ['email' => $emailRule]);

        if ($this->editingId) {
            $guardian = Guardian::findOrFail($this->editingId);
            $user = $guardian->user;
            $user->name = $this->name;
            $user->email = $this->email;
            if (! empty($this->password)) {
                $user->password = bcrypt($this->password);
            }
            $user->save();
            $guardian->update([
                'phone' => $this->phone ?: null,
                'address' => $this->address ?: null,
            ]);
            $guardian->students()->sync($this->studentIds);
            AuditLogger::log('update_guardian', $guardian, "Mengubah data wali {$user->name}");
        } else {
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => bcrypt($this->password),
                'role' => Role::Wali->value,
                'email_verified_at' => now(),
            ]);
            $guardian = Guardian::create([
                'user_id' => $user->id,
                'phone' => $this->phone ?: null,
                'address' => $this->address ?: null,
            ]);
            $guardian->students()->sync($this->studentIds);
            AuditLogger::log('create_guardian', $guardian, "Menambah data wali {$user->name}");
        }

        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Data wali berhasil disimpan.');
        $this->resetForm();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->dispatch('open-modal', name: 'delete');
    }

    public function destroy(): void
    {
        $guardian = Guardian::findOrFail($this->deleteId);
        $name = $guardian->user->name;
        // Deleting the user cascades to guardian + pivot.
        $guardian->user->delete();
        AuditLogger::log('delete_guardian', null, "Menghapus data wali {$name}");
        $this->dispatch('close-modal');
        $this->dispatch('notify', type: 'success', message: 'Data wali dihapus.');
        $this->deleteId = null;
    }

    public function render()
    {
        $guardians = Guardian::query()
            ->with(['user', 'students'])
            ->whereHas('user', function ($q) {
                $q->where('name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(12);

        $students = Student::orderBy('name')->get();

        return view('livewire.guardians.index', compact('guardians', 'students'));
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->address = '';
        $this->password = '';
        $this->studentIds = [];
        $this->resetErrorBag();
    }
}
