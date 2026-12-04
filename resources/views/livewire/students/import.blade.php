<div>
    {{-- Unduh template --}}
    <div class="mb-5 flex items-center justify-between">
        <p class="text-[13px] text-netral-500">
            Gunakan template di bawah. Kolom: NIS, Nama, Kelas, Tahun Masuk, Kategori (reguler/beasiswa).
        </p>
        <button wire:click="downloadTemplate"
                class="inline-flex items-center gap-2 rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
            <x-icon name="download" class="h-4 w-4" /> Unduh Template
        </button>
    </div>

    {{-- Upload file --}}
    <div class="mb-5 rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
        <label class="mb-1 block text-[13px] font-medium text-netral-800">
            Pilih File Excel (.xlsx) <span class="text-bahaya">*</span>
        </label>
        <input wire:model="file" type="file" accept=".xlsx,.xls"
               class="block w-full text-[13px] text-netral-700 file:mr-4 file:rounded-kecil file:border-0 file:bg-utama-50 file:px-4 file:py-2 file:text-[13px] file:font-semibold file:text-utama-700 hover:file:bg-utama-100">
        <p class="mt-1 text-[11px] text-netral-400">Maks. 2 MB, maks. 1000 baris data.</p>
        @error('file')
            <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                <x-icon name="exclamation" class="h-3.5 w-3.5" /> {{ $message }}
            </p>
        @enderror
        <div wire:loading wire:target="file" class="mt-2 text-[12px] text-informasi">Membaca file…</div>

        @if ($previewError)
            <div class="mt-3 flex items-start gap-2 rounded-sedang border-l-4 border-bahaya bg-bahaya-bg px-4 py-3 text-[12px] text-bahaya">
                <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" /> {{ $previewError }}
            </div>
        @endif
    </div>

    {{-- Pratinjau --}}
    @if (count($preview) > 0)
        <div class="mb-5 rounded-sedang border border-netral-300 bg-white p-4 shadow-menu">
            <h3 class="mb-3 text-[13px] font-semibold text-netral-800">Pratinjau (5 baris pertama)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-[12px]">
                    <thead>
                        <tr class="bg-netral-100 text-left text-[11px] font-semibold uppercase tracking-wide text-netral-500">
                            <th class="px-3 py-2">Baris</th>
                            <th class="px-3 py-2">NIS</th>
                            <th class="px-3 py-2">Nama</th>
                            <th class="px-3 py-2">Kelas</th>
                            <th class="px-3 py-2">Tahun Masuk</th>
                            <th class="px-3 py-2">Kategori</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview as $i => $row)
                            <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}">
                                <td class="px-3 py-1.5 text-netral-400">{{ $row['row'] }}</td>
                                <td class="px-3 py-1.5 font-mono">{{ $row['nis'] ?: '—' }}</td>
                                <td class="px-3 py-1.5">{{ $row['nama'] ?: '—' }}</td>
                                <td class="px-3 py-1.5">{{ $row['kelas'] ?: '—' }}</td>
                                <td class="px-3 py-1.5">{{ $row['tahun'] ?? '—' }}</td>
                                <td class="px-3 py-1.5">{{ $row['kategori'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tombol Konfirmasi Impor --}}
        <div class="mb-5">
            <div class="flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[12px] text-peringatan">
                <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>Hanya baris yang Valid yang akan diimpor. NIS yang sudah ada akan dilewati otomatis.</span>
            </div>
            <button wire:click="import"
                    wire:confirm="Yakin ingin mengimpor data siswa dari file ini? Tindakan tidak dapat dibatalkan."
                    wire:loading.attr="disabled"
                    class="mt-3 inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-5 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:bg-netral-100 disabled:text-netral-400">
                <svg wire:loading wire:target="import" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                <x-icon wire:loading.remove wire:target="import" name="check" class="h-4 w-4" />
                Konfirmasi Impor
            </button>
        </div>
    @endif

    {{-- Hasil impor --}}
    @if ($result !== null)
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h3 class="mb-3 text-[14px] font-semibold text-netral-800">Hasil Impor</h3>

            <div class="mb-4 grid grid-cols-3 gap-3">
                <div class="rounded-sedang border border-sukses bg-sukses-bg p-3 text-center">
                    <div class="text-[22px] font-bold text-sukses">{{ $result['imported'] }}</div>
                    <div class="text-[11px] font-medium text-sukses">Berhasil</div>
                </div>
                <div class="rounded-sedang border border-peringatan bg-peringatan-bg p-3 text-center">
                    <div class="text-[22px] font-bold text-peringatan">{{ $result['skipped'] }}</div>
                    <div class="text-[11px] font-medium text-peringatan">Dilewati (duplikat)</div>
                </div>
                <div class="rounded-sedang border border-bahaya bg-bahaya-bg p-3 text-center">
                    <div class="text-[22px] font-bold text-bahaya">{{ count($result['errors']) - $result['skipped'] }}</div>
                    <div class="text-[11px] font-medium text-bahaya">Bermasalah</div>
                </div>
            </div>

            @if (count($result['errors']) > 0)
                <h4 class="mb-2 text-[12px] font-semibold text-netral-700">Daftar Baris Bermasalah / Dilewati</h4>
                <div class="overflow-x-auto">
                    <table class="w-full text-[12px]">
                        <thead>
                            <tr class="bg-netral-100 text-left text-[11px] font-semibold uppercase text-netral-500">
                                <th class="px-3 py-2">Baris</th>
                                <th class="px-3 py-2">NIS</th>
                                <th class="px-3 py-2">Nama</th>
                                <th class="px-3 py-2">Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($result['errors'] as $i => $err)
                                <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}">
                                    <td class="px-3 py-1.5 text-netral-400">{{ $err['row'] }}</td>
                                    <td class="px-3 py-1.5 font-mono">{{ $err['data']['NIS'] ?? '—' }}</td>
                                    <td class="px-3 py-1.5">{{ $err['data']['Nama'] ?? '—' }}</td>
                                    <td class="px-3 py-1.5 text-bahaya">{{ $err['reason'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
