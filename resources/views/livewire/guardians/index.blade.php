<div>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari wali (nama/email)..."
                   class="w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        </div>
        <button wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Wali
        </button>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nama Wali</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Telepon</th>
                        <th class="px-5 py-3 font-medium">Siswa Terhubung</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($guardians as $guardian)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $guardian->user->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $guardian->user->email }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $guardian->phone ?: '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">
                                @if ($guardian->students->isNotEmpty())
                                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700">{{ $guardian->students->count() }} siswa</span>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <button wire:click="edit({{ $guardian->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-brand-50 hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></button>
                                    <button wire:click="confirmDelete({{ $guardian->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada data wali.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $guardians->links() }}</div>
    </div>

    <x-modal name="form" :title="$editingId ? 'Edit Data Wali' : 'Tambah Data Wali'" size="2xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama Wali <span class="text-red-500">*</span></label>
                    <input wire:model="name" type="text" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Email <span class="text-red-500">*</span></label>
                    <input wire:model="email" type="email" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Telepon</label>
                    <input wire:model="phone" type="text" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Password {{ $editingId ? '(kosongkan jika tidak diubah)' : '<span class="text-red-500">*</span>' }}</label>
                    <input wire:model="password" type="password" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea wire:model="address" rows="2" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Link ke Siswa</label>
                <div class="max-h-52 overflow-y-auto rounded-lg border border-slate-200 p-2">
                    @foreach ($students as $student)
                        <label class="flex items-center gap-2 py-1 text-sm text-slate-700">
                            <input type="checkbox" value="{{ $student->id }}" wire:model="studentIds" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span>{{ $student->name }} — {{ $student->nis }} ({{ $student->class?->name ?? 'tanpa kelas' }})</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700" wire:loading.attr="disabled">Simpan</button>
            </div>
        </form>
    </x-modal>

    <x-modal name="delete" title="Hapus Data Wali" size="sm">
        <p class="text-sm text-slate-600">Yakin ingin menghapus data wali ini? Akun login wali juga akan dihapus. Data siswa tidak terhapus, namun koneksi ke wali akan dilepas.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button wire:click="destroy" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Hapus</button>
        </div>
    </x-modal>
</div>
