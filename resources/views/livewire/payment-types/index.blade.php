<div>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari jenis pembayaran..."
                   class="w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        </div>
        <button wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Jenis
        </button>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">Deskripsi</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($types as $type)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $type->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $type->description ?: '-' }}</td>
                            <td class="px-5 py-3">
                                @if ($type->is_active)
                                    <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">Aktif</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <button wire:click="edit({{ $type->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-brand-50 hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></button>
                                    <button wire:click="confirmDelete({{ $type->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada data jenis pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $types->links() }}</div>
    </div>

    <x-modal name="form" :title="$editingId ? 'Edit Jenis Pembayaran' : 'Tambah Jenis Pembayaran'">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama <span class="text-red-500">*</span></label>
                <input wire:model="name" type="text" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea wire:model="description" rows="3" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                @error('description')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"> Status aktif
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700" wire:loading.attr="disabled">
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    Simpan
                </button>
            </div>
        </form>
    </x-modal>

    <x-modal name="delete" title="Hapus Jenis Pembayaran" size="sm">
        <p class="text-sm text-slate-600">Yakin ingin menghapus jenis pembayaran ini? Tindakan ini tidak dapat dibatalkan. Jenis pembayaran yang sudah memiliki tagihan tidak dapat dihapus.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button wire:click="destroy" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Hapus</button>
        </div>
    </x-modal>
</div>
