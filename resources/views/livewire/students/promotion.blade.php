<div>
    <div class="mb-5">
        <h2 class="text-[18px] font-semibold text-netral-900">Kenaikan Kelas Massal</h2>
        <p class="mt-1 text-[13px] text-netral-500">Pilih kelas asal, tentukan keputusan per siswa, lalu simpan. Siswa kelas XII otomatis diset "Tidak Melanjutkan". Siswa yang tidak melanjutkan akan berstatus Tidak Aktif.</p>
    </div>

    @if ($step === 'select')
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="w-full sm:max-w-xs">
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Kelas Asal <span class="text-bahaya">*</span></label>
                    <select wire:model="sourceClassId"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">— Pilih Kelas —</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->academicYear?->name ?? '-' }})</option>
                        @endforeach
                    </select>
                    @error('sourceClassId')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <button wire:click="loadStudents"
                        class="inline-flex items-center justify-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
                    <x-icon name="search" class="h-4 w-4" /> Tampilkan Siswa
                </button>
            </div>
        </div>
    @endif

    @if ($step === 'review')
        <div class="mb-4 flex items-center justify-between">
            <div class="text-[13px] text-netral-600">
                Kelas asal: <span class="font-semibold text-netral-800">{{ $sourceClass?->name }}</span> — {{ count($rows) }} siswa aktif.
            </div>
            <button wire:click="backToSelect"
                    class="inline-flex items-center gap-1 rounded-kecil border border-netral-300 px-3 py-1.5 text-[13px] text-netral-600 hover:bg-netral-100 transition-colors">
                <x-icon name="arrow-left" class="h-4 w-4" /> Ganti Kelas
            </button>
        </div>

        <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                            <th class="px-4 py-2.5">NIS</th>
                            <th class="px-4 py-2.5">Nama</th>
                            <th class="px-4 py-2.5">Keputusan</th>
                            <th class="px-4 py-2.5">Kelas Tujuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} align-top">
                                <td class="px-4 py-2.5 font-mono text-[12px] text-netral-600">{{ $row['nis'] }}</td>
                                <td class="px-4 py-2.5 font-medium text-netral-800">{{ $row['name'] }}</td>
                                <td class="px-4 py-2.5">
                                    <select wire:model.live="rows.{{ $index }}.decision"
                                            class="rounded-kecil border border-netral-500 py-1.5 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                                        <option value="naik">Naik Kelas</option>
                                        <option value="tinggal">Tinggal Kelas</option>
                                        <option value="tidak_melanjutkan">Tidak Melanjutkan (Lulus/Pindah)</option>
                                    </select>
                                    @error("rows.{$index}.decision")<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                                </td>
                                <td class="px-4 py-2.5">
                                    @if ($row['decision'] === 'naik')
                                        <select wire:model="rows.{{ $index }}.target_class_id"
                                                class="rounded-kecil border border-netral-500 py-1.5 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                                            <option value="">— Pilih Kelas Tujuan —</option>
                                            @foreach ($classes as $class)
                                                @if ($class->id !== (int) $sourceClassId)
                                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                        @error("rows.{$index}.target_class_id")<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                                    @else
                                        <span class="text-[12px] text-netral-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button wire:click="review"
                    class="rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
                Lanjut ke Ringkasan
            </button>
        </div>
    @endif

    @if ($step === 'confirm')
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h2 class="mb-4 text-[16px] font-semibold text-netral-800">Ringkasan Kenaikan Kelas</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                            <th class="px-4 py-2.5">NIS</th>
                            <th class="px-4 py-2.5">Nama</th>
                            <th class="px-4 py-2.5">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary as $i => $row)
                            <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}">
                                <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $row['nis'] }}</td>
                                <td class="px-4 py-2 font-medium text-netral-800">{{ $row['name'] }}</td>
                                <td class="px-4 py-2 text-netral-600">{{ $row['decision_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-[12px] text-netral-500">
                Simpan akan memperbarui kelas/status semua siswa di atas dalam satu transaksi beserta catatan audit.
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button wire:click="backToReview"
                        class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
                    Kembali
                </button>
                <button wire:click="save"
                        class="rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:bg-netral-100 disabled:text-netral-400"
                        wire:loading.attr="disabled">
                    Simpan Kenaikan Kelas
                </button>
            </div>
        </div>
    @endif
</div>
