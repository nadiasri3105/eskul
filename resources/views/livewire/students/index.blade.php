<div>
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="relative w-full lg:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari siswa (nama/NIS)..."
                   class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <select wire:model.live="filterClass"
                    class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">Semua Kelas</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="filterCategory"
                    class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">Semua Kategori</option>
                <option value="reguler">Reguler</option>
                <option value="beasiswa">Beasiswa</option>
            </select>
            <select wire:model.live="filterStatus"
                    class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="tidak_aktif">Tidak Aktif</option>
            </select>
            <select wire:model.live="filterEntryYear"
                    class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">Semua Angkatan</option>
                @foreach ($entryYears as $year)
                    <option value="{{ $year }}">Angkatan {{ $year }}</option>
                @endforeach
            </select>
            <button wire:click="create"
                    class="inline-flex items-center justify-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Siswa
            </button>
            <a href="{{ route('students.import') }}"
               class="inline-flex items-center justify-center gap-2 rounded-kecil border border-utama-700 bg-white px-4 py-2 text-[13px] font-semibold text-utama-700 hover:bg-utama-50 transition-colors">
                <x-icon name="upload" class="h-4 w-4" /> Impor
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">NIS</th>
                        <th class="px-4 py-2.5">Nama</th>
                        <th class="px-4 py-2.5">L/P</th>
                        <th class="px-4 py-2.5">Kelas</th>
                        <th class="px-4 py-2.5">Angkatan</th>
                        <th class="px-4 py-2.5">Kategori</th>
                        <th class="px-4 py-2.5">Wali</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $i => $student)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                            <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $student->nis }}</td>
                            <td class="px-4 py-2 font-medium text-netral-800">{{ $student->name }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $student->genderLabel() }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $student->class?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $student->entry_year ? 'Angkatan '.$student->entry_year : '—' }}</td>
                            <td class="px-4 py-2">
                                @if ($student->category === 'beasiswa')
                                    <span class="inline-flex items-center rounded-lencana bg-sukses-bg px-2 py-0.5 text-[11px] font-medium text-sukses">Beasiswa</span>
                                @else
                                    <span class="inline-flex items-center rounded-lencana bg-netral-100 px-2 py-0.5 text-[11px] font-medium text-netral-600">Reguler</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-netral-600">{{ $student->guardians->pluck('user.name')->implode(', ') ?: '—' }}</td>
                            <td class="px-4 py-2"><x-status-badge :status="$student->status" type="student" /></td>
                            <td class="px-4 py-2 text-right">
                                {{-- Tidak ada tombol hapus (PRD v1.4: siswa tidak boleh dihapus) --}}
                                <button wire:click="edit({{ $student->id }})"
                                        class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                        title="Edit data siswa">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada data siswa sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $students->links() }}</div>
    </div>

    {{-- Modal form tambah/edit --}}
    <x-modal name="form" :title="$editingId ? 'Edit Data Siswa' : 'Tambah Data Siswa'" size="2xl">
        <form wire:submit="save" class="space-y-4">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">NIS <span class="text-bahaya">*</span></label>
                    <input wire:model="nis" type="text"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('nis')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Nama <span class="text-bahaya">*</span></label>
                    <input wire:model="name" type="text"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('name')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Jenis Kelamin <span class="text-bahaya">*</span></label>
                    <select wire:model="gender"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Kategori <span class="text-bahaya">*</span></label>
                    <select wire:model="category"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="reguler">Reguler</option>
                        <option value="beasiswa">Beasiswa</option>
                    </select>
                    @error('category')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Status</label>
                    <select wire:model="status"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="aktif">Aktif</option>
                        <option value="tidak_aktif">Tidak Aktif</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Kelas</label>
                    <select wire:model="class_id"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">— Tidak ada —</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Tahun Ajaran Terdaftar</label>
                    <select wire:model="academic_year_id"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">— Pilih —</option>
                        @foreach ($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->name }} ({{ $ay->semester }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Tahun Masuk (Angkatan) <span class="text-bahaya">*</span></label>
                    <select wire:model="entry_year"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">— Pilih —</option>
                        @foreach ($entryYears as $year)
                            <option value="{{ $year }}">Angkatan {{ $year }}</option>
                        @endforeach
                    </select>
                    @error('entry_year')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Telepon</label>
                    <input wire:model="phone" type="text"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Alamat</label>
                    <textarea wire:model="address" rows="2"
                              class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"></textarea>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-[13px] font-medium text-netral-800">Wali / Orang Tua (cari dan pilih)</label>
                <div class="mb-2">
                    <input wire:model.live.debounce.300ms="guardianSearch" type="search"
                           placeholder="Cari wali berdasarkan nama atau email..."
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                </div>
                <div class="max-h-48 overflow-y-auto rounded-sedang border border-netral-300 p-2">
                    @forelse ($guardianOptions as $option)
                        <label class="flex items-center gap-2 py-1 text-[13px] text-netral-700">
                            <input type="checkbox" value="{{ $option['id'] }}" wire:model="guardianIds"
                                   class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                            <span>{{ $option['name'] }} <span class="text-[11px] text-netral-400">({{ $option['email'] }})</span></span>
                        </label>
                    @empty
                        <p class="py-2 text-[13px] text-netral-400">Tidak ada wali yang cocok.</p>
                    @endforelse
                </div>
                @error('guardianIds')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
            </div>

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
    {{-- Tidak ada modal hapus (PRD v1.4: siswa tidak boleh dihapus, hanya nonaktifkan) --}}
</div>
