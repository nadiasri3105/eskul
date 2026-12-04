<div>
    {{-- Filter --}}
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
        </div>
    </div>

    {{-- Tabel read-only --}}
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
                        <th class="px-4 py-2.5">Status</th>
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
                            <td class="px-4 py-2"><x-status-badge :status="$student->status" type="student" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada data siswa sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $students->links() }}</div>
    </div>
    {{-- Read-only: tidak ada tombol aksi --}}
</div>
