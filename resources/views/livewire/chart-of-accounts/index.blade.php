<div>
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="relative w-full sm:w-56">
                <span class="absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari kode atau nama akun..."
                       class="w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <select wire:model.live="filterType"
                    class="w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:w-44">
                <option value="">Semua Tipe</option>
                @foreach ($accountTypes as $t)
                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus"
                    class="w-full rounded-lg border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 sm:w-40">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Tidak Aktif</option>
            </select>
        </div>
        <button wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Akun
        </button>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Kode</th>
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">Tipe</th>
                        <th class="px-5 py-3 font-medium">Saldo Normal</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($accounts as $account)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $account->code }}</td>
                            <td class="px-5 py-3 text-slate-600">
                                {{ $account->name }}
                                @if (($usedMap[$account->id] ?? false))
                                    <span class="ml-1 inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-xs font-medium text-blue-600" title="Sudah dipakai di jurnal: kode dan tipe terkunci">Terpakai</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ \App\Enums\AccountType::from($account->type)->label() }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ ucfirst($account->normal_balance) }}</td>
                            <td class="px-5 py-3">
                                <button wire:click="toggle({{ $account->id }})" wire:loading.attr="disabled"
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium transition {{ $account->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                        title="{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun">
                                    {{ $account->is_active ? 'Aktif' : 'Tidak Aktif' }}
                                </button>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <button wire:click="edit({{ $account->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-brand-50 hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></button>
                                    @unless (($usedMap[$account->id] ?? false))
                                        <button wire:click="confirmDelete({{ $account->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada akun yang cocok dengan pencarian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $accounts->links() }}</div>
    </div>

    <x-modal name="form" :title="$editingId ? 'Edit Akun' : 'Tambah Akun'">
        <form wire:submit="save" class="space-y-4">
            @if ($locked)
                <p class="rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-700">
                    Akun ini sudah dipakai di jurnal. Kode, tipe, dan saldo normal tidak dapat diubah; hanya nama dan status aktif.
                </p>
            @endif
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Kode <span class="text-red-500">*</span></label>
                <input wire:model="code" type="text" placeholder="mis. 1-1000" {{ $locked ? 'disabled' : '' }}
                       class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 disabled:bg-slate-100 disabled:text-slate-500">
                @error('code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Nama <span class="text-red-500">*</span></label>
                <input wire:model="name" type="text"
                       class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Tipe <span class="text-red-500">*</span></label>
                <select wire:model.live="type" {{ $locked ? 'disabled' : '' }}
                        class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500 disabled:bg-slate-100 disabled:text-slate-500">
                    <option value="">Pilih tipe akun</option>
                    @foreach ($accountTypes as $t)
                        <option value="{{ $t->value }}">{{ $t->label() }}</option>
                    @endforeach
                </select>
                @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Saldo Normal</label>
                <input type="text" readonly
                       value="{{ $type ? \App\Enums\AccountType::from($type)->normalBalance()->label() : 'Otomatis mengikuti tipe' }}"
                       class="block w-full rounded-lg border-slate-200 bg-slate-50 text-slate-500 shadow-sm">
                <p class="mt-1 text-xs text-slate-400">Saldo normal ditentukan otomatis oleh tipe (aset &amp; beban = debit; kewajiban, ekuitas, pendapatan = kredit) dan dihitung ulang di server.</p>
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

    <x-modal name="delete" title="Hapus Akun" size="sm">
        <p class="text-sm text-slate-600">Yakin ingin menghapus akun ini? Tindakan ini tidak dapat dibatalkan. Akun yang sudah dipakai di jurnal tidak dapat dihapus; nonaktifkan saja.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button wire:click="destroy" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Hapus</button>
        </div>
    </x-modal>
</div>
