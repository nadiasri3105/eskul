<div>
    {{-- Tahun Ajaran Aktif --}}
    @if ($activeAy)
        <p class="mb-4 text-[12px] text-netral-500">
            Tahun Ajaran Aktif: <span class="font-semibold text-netral-800">{{ $activeAy->label() }}</span>
        </p>
    @else
        <div class="mb-4 flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
            <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>Belum ada tahun ajaran aktif.
                <a href="{{ route('academic-years.index') }}" class="font-semibold underline">Atur sekarang</a>.
            </span>
        </div>
    @endif

    {{-- ===== KARTU STATISTIK DATA INDUK ===== --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Siswa Aktif"        value="{{ number_format($studentActiveCount) }}"  icon="users"         color="utama" />
        <x-stat-card label="Total Siswa"        value="{{ number_format($studentTotalCount) }}"   icon="users"         color="netral" hint="aktif + tidak aktif" />
        <x-stat-card label="Kelas Aktif"        value="{{ number_format($classCount) }}"          icon="building"      color="netral" />
        <x-stat-card label="Wali / Orang Tua"   value="{{ number_format($guardianCount) }}"       icon="academic-cap"  color="netral" />
        <x-stat-card label="Tarif Aktif"        value="{{ number_format($activeRateCount) }}"     icon="currency"      color="sukses" />
        <x-stat-card label="Jenis Pembayaran"   value="{{ number_format($activeTypeCount) }}"     icon="credit-card"  color="netral" hint="aktif" />
    </div>

    {{-- ===== RINGKASAN DATA INDUK ===== --}}
    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h2 class="mb-3 text-[14px] font-semibold text-netral-800">Siswa Aktif per Tingkat</h2>
            @if ($studentsByGrade->isEmpty())
                <div class="flex h-32 items-center justify-center text-[13px] text-netral-400">Belum ada siswa aktif yang terhubung ke kelas.</div>
            @else
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                            <th class="px-4 py-2.5 font-semibold">Tingkat</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Jumlah Siswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($studentsByGrade as $row)
                            <tr class="{{ $loop->iteration % 2 === 0 ? 'bg-netral-50' : 'bg-white' }}">
                                <td class="px-4 py-2 font-medium text-netral-800">Kelas {{ $row->grade }}</td>
                                <td class="px-4 py-2 text-right text-netral-800">{{ number_format($row->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h2 class="mb-3 text-[14px] font-semibold text-netral-800">Menu Data Induk</h2>
            <p class="mb-3 text-[12px] text-netral-500">Kelola data induk sekolah melalui menu berikut.</p>
            <div class="grid grid-cols-1 gap-2">
                <a href="{{ route('students.index') }}" class="flex items-center gap-2 rounded-kecil border border-netral-300 px-3 py-2 text-[13px] font-medium text-netral-700 transition-colors hover:bg-utama-50">
                    <x-icon name="users" class="h-4 w-4" /> Data Siswa
                </a>
                <a href="{{ route('students.promotion') }}" class="flex items-center gap-2 rounded-kecil border border-netral-300 px-3 py-2 text-[13px] font-medium text-netral-700 transition-colors hover:bg-utama-50">
                    <x-icon name="arrow-right" class="h-4 w-4" /> Kenaikan Kelas
                </a>
                <a href="{{ route('classes.index') }}" class="flex items-center gap-2 rounded-kecil border border-netral-300 px-3 py-2 text-[13px] font-medium text-netral-700 transition-colors hover:bg-utama-50">
                    <x-icon name="building" class="h-4 w-4" /> Data Kelas
                </a>
                <a href="{{ route('guardians.index') }}" class="flex items-center gap-2 rounded-kecil border border-netral-300 px-3 py-2 text-[13px] font-medium text-netral-700 transition-colors hover:bg-utama-50">
                    <x-icon name="academic-cap" class="h-4 w-4" /> Data Wali
                </a>
                <a href="{{ route('payment-rates.index') }}" class="flex items-center gap-2 rounded-kecil border border-netral-300 px-3 py-2 text-[13px] font-medium text-netral-700 transition-colors hover:bg-utama-50">
                    <x-icon name="currency" class="h-4 w-4" /> Tarif Pembayaran
                </a>
            </div>
        </div>
    </div>
</div>
