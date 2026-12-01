<div>
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="relative w-full lg:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari siswa (nama/NIS)..."
                   class="w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="filterClass" class="rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua Kelas</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterStatus" class="rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="tidak_aktif">Tidak Aktif</option>
            </select>
            <select wire:model.live="filterEntryYear" class="rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua Angkatan</option>
                @foreach ($entryYears as $year)
                    <option value="{{ $year }}">Angkatan {{ $year }}</option>
                @endforeach
            </select>
            <button wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Siswa
            </button>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">NIS</th>
                        <th class="px-5 py-3 font-medium">Nama</th>
                        <th class="px-5 py-3 font-medium">L/P</th>
                        <th class="px-5 py-3 font-medium">Kelas</th>
                        <th class="px-5 py-3 font-medium">Angkatan</th>
                        <th class="px-5 py-3 font-medium">Wali</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($students as $student)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $student->nis }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $student->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $student->gender }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $student->class?->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $student->entry_year ? 'Angkatan '.$student->entry_year : '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $student->guardians->pluck('user.name')->implode(', ') ?: '-' }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$student->status" type="student" /></td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <button wire:click="edit({{ $student->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-brand-50 hover:text-brand-600" title="Edit"><x-icon name="pencil" class="h-4 w-4" /></button>
                                    <button wire:click="confirmDelete({{ $student->id }})" class="rounded-lg p-1.5 text-slate-500 hover:bg-red-50 hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada data siswa sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $students->links() }}</div>
    </div>

    <x-modal name="form" :title="$editingId ? 'Edit Data Siswa' : 'Tambah Data Siswa'" size="2xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">NIS <span class="text-red-500">*</span></label>
                    <input wire:model="nis" type="text" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('nis')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama <span class="text-red-500">*</span></label>
                    <input wire:model="name" type="text" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Jenis Kelamin <span class="text-red-500">*</span></label>
                    <select wire:model="gender" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select wire:model="status" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="aktif">Aktif</option>
                        <option value="tidak_aktif">Tidak Aktif</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Kelas</label>
                    <select wire:model="class_id" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— Tidak ada —</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tahun Ajaran Terdaftar</label>
                    <select wire:model="academic_year_id" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— Pilih —</option>
                        @foreach ($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->name }} ({{ $ay->semester }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tahun Masuk (Angkatan) <span class="text-red-500">*</span></label>
                    <select wire:model="entry_year" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— Pilih —</option>
                        @foreach ($entryYears as $year)
                            <option value="{{ $year }}">Angkatan {{ $year }}</option>
                        @endforeach
                    </select>
                    @error('entry_year')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Telepon</label>
                    <input wire:model="phone" type="text" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea wire:model="address" rows="2" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500"></textarea>
                </div>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Wali / Orang Tua (cari dan pilih)</label>
                <div class="mb-2">
                    <input wire:model.live.debounce.300ms="guardianSearch" type="search" placeholder="Cari wali berdasarkan nama atau email..."
                           class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="max-h-48 overflow-y-auto rounded-lg border border-slate-200 p-2">
                    @forelse ($guardianOptions as $option)
                        <label class="flex items-center gap-2 py-1 text-sm text-slate-700">
                            <input type="checkbox" value="{{ $option['id'] }}" wire:model="guardianIds" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span>{{ $option['name'] }} <span class="text-xs text-slate-400">({{ $option['email'] }})</span></span>
                        </label>
                    @empty
                        <p class="py-2 text-sm text-slate-400">Tidak ada wali yang cocok dengan pencarian.</p>
                    @endforelse
                </div>
                @error('guardianIds')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700" wire:loading.attr="disabled">Simpan</button>
            </div>
        </form>
    </x-modal>

    <x-modal name="delete" title="Hapus Data Siswa" size="sm">
        <p class="text-sm text-slate-600">Yakin ingin menghapus data siswa ini? Siswa yang masih memiliki tagihan/pembayaran tidak dapat dihapus.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button wire:click="destroy" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Hapus</button>
        </div>
    </x-modal>
</div>
