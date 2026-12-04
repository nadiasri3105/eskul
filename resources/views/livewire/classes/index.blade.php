<div>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari kelas..."
                   class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
        </div>
        <button wire:click="create"
                class="inline-flex items-center justify-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Kelas
        </button>
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">Nama Kelas</th>
                        <th class="px-4 py-2.5">Tingkat</th>
                        <th class="px-4 py-2.5">Tahun Ajaran</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($classes as $i => $class)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                            <td class="px-4 py-2 font-medium text-netral-800">{{ $class->name }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $class->grade }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $class->academicYear?->name ?? '—' }}</td>
                            <td class="px-4 py-2">
                                @if ($class->is_active)
                                    <span class="inline-flex items-center rounded-lencana bg-sukses-bg px-2 py-0.5 text-[11px] font-medium text-sukses">Aktif</span>
                                @else
                                    <span class="inline-flex items-center rounded-lencana bg-netral-100 px-2 py-0.5 text-[11px] font-medium text-netral-500">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right">
                                {{-- Tidak ada tombol hapus (PRD v1.4: kelas tidak boleh dihapus, nonaktifkan lewat status) --}}
                                <button wire:click="edit({{ $class->id }})"
                                        class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                        title="Edit kelas">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada data kelas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $classes->links() }}</div>
    </div>

    {{-- Modal form tambah/edit --}}
    <x-modal name="form" :title="$editingId ? 'Edit Kelas' : 'Tambah Kelas'">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Nama Kelas <span class="text-bahaya">*</span></label>
                    <input wire:model="name" type="text" placeholder="contoh: X IPA 1"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('name')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Tingkat <span class="text-bahaya">*</span></label>
                    <select wire:model="grade"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="X">X</option>
                        <option value="XI">XI</option>
                        <option value="XII">XII</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Tahun Ajaran <span class="text-bahaya">*</span></label>
                    <select wire:model="academic_year_id"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">— Pilih —</option>
                        @foreach ($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->name }} ({{ $ay->semester }})</option>
                        @endforeach
                    </select>
                    @error('academic_year_id')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
            </div>
            <label class="flex items-center gap-2 text-[13px] text-netral-700">
                <input type="checkbox" wire:model="is_active"
                       class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                Kelas aktif
            </label>
            <p class="text-[11px] text-netral-400">Kelas tidak aktif tidak dapat digunakan untuk siswa baru atau tagihan. Kelas tidak dapat dihapus; nonaktifkan saja jika tidak dipakai lagi.</p>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="open = false"
                        class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
                    Batal
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-5 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:bg-netral-100 disabled:text-netral-400"
                        wire:loading.attr="disabled">
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Simpan
                </button>
            </div>
        </form>
    </x-modal>
    {{-- Tidak ada modal hapus (PRD v1.4: kelas tidak boleh dihapus, nonaktifkan lewat status) --}}
</div>
