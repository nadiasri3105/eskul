<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\SchoolSetting;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Fase 2C (PRD v1.4 F03) — pengaturan rekening bank dan QRIS sekolah.
 *
 * Hanya Admin yang dapat mengubah. Data dibaca oleh Wali dan Bendahara
 * melalui SchoolSetting::getValue() (tidak lewat halaman ini).
 */
#[Layout('layouts.app', ['title' => 'Pengaturan Pembayaran'])]
class SchoolSettings extends Component
{
    use RequiresAdmin, WithFileUploads;

    public string $bankName    = '';
    public string $bankAccount = '';
    public string $bankHolder  = '';

    /** File QRIS baru (upload sementara Livewire). */
    public $qrisImage = null;

    public function mount(): void
    {
        $this->bankName    = SchoolSetting::getValue(SchoolSetting::BANK_NAME,    '');
        $this->bankAccount = SchoolSetting::getValue(SchoolSetting::BANK_ACCOUNT, '');
        $this->bankHolder  = SchoolSetting::getValue(SchoolSetting::BANK_HOLDER,  '');
    }

    public function save(): void
    {
        $this->validate([
            'bankName'    => ['required', 'string', 'max:80'],
            'bankAccount' => ['required', 'string', 'max:40'],
            'bankHolder'  => ['required', 'string', 'max:80'],
            'qrisImage'   => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'bankName.required'    => 'Nama bank wajib diisi.',
            'bankAccount.required' => 'Nomor rekening wajib diisi.',
            'bankHolder.required'  => 'Atas nama wajib diisi.',
            'qrisImage.mimes'      => 'Gambar QRIS harus berformat JPG atau PNG.',
            'qrisImage.max'        => 'Gambar QRIS maksimal 2 MB.',
        ]);

        $userId = auth()->id();

        SchoolSetting::setValue(SchoolSetting::BANK_NAME,    $this->bankName,    $userId);
        SchoolSetting::setValue(SchoolSetting::BANK_ACCOUNT, $this->bankAccount, $userId);
        SchoolSetting::setValue(SchoolSetting::BANK_HOLDER,  $this->bankHolder,  $userId);

        if ($this->qrisImage !== null) {
            // Hapus file lama jika ada.
            $oldPath = SchoolSetting::getValue(SchoolSetting::QRIS_IMAGE_PATH);
            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            // Simpan dengan nama acak di private storage.
            $ext     = $this->qrisImage->getClientOriginalExtension();
            $newName = 'qris_'.Str::random(16).'.'.$ext;
            $stored  = $this->qrisImage->storeAs('qris', $newName, ['disk' => 'local']);

            SchoolSetting::setValue(SchoolSetting::QRIS_IMAGE_PATH, $stored, $userId);
            $this->qrisImage = null;
        }

        AuditLogger::log('update_school_settings', null, 'Admin memperbarui pengaturan rekening bank dan QRIS sekolah.');
        $this->dispatch('notify', type: 'success', message: 'Pengaturan pembayaran berhasil disimpan.');
    }

    public function render()
    {
        $qrisPath = SchoolSetting::getValue(SchoolSetting::QRIS_IMAGE_PATH);

        return view('livewire.admin.school-settings', compact('qrisPath'));
    }
}
