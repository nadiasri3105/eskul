<div>
    <div class="mb-5">
        <h1 class="text-lg font-semibold text-slate-800">Kenaikan Kelas Massal</h1>
        <p class="text-sm text-slate-500">Pilih kelas asal, tentukan keputusan per siswa, lalu simpan. Siswa yang tidak melanjutkan akan berstatus Tidak Aktif.</p>
    </div>

    @if ($step === 'select')
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="w-full sm:max-w-xs">
                    <label class="mb-1 block text-sm font-medium text-slate-700">Kelas Asal <span class="text-red-500">*</span></label>
                    <select wire:model="sourceClassId" class="block w-full rounded-lg border-slate-300 shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="">— Pilih Kelas —</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->academicYear?->name ?? '-' }})</option>
                        @endforeach
                    </select>
                    @error('sourceClassId')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button wire:click="loadStudents" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">
                    <x-icon name="search" class="h-4 w-4" /> Tampilkan Siswa
                </button>
            </div>
        </div>
    @endif

    @if ($step === 'review')
        <div class="mb-4 flex items-center justify-between">
            <div class="text-sm text-slate-600">
                Kelas asal: <span class="font-medium text-slate-800">{{ $sourceClass?->name }}</span> — {{ count($rows) }} siswa aktif.
            </div>
            <button wire:click="backToSelect" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-600 hover:bg-slate-50">
                <x-icon name="arrow-left" class="h-4 w-4" /> Ganti Kelas
            </button>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">NIS</th>
                            <th class="px-5 py-3 font-medium">Nama</th>
                            <th class="px-5 py-3 font-medium">Keputusan</th>
                            <th class="px-5 py-3 font-medium">Kelas Tujuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $index => $row)
                            <tr class="align-top">
                                <td class="px-5 py-3 text-xs text-slate-600">{{ $row['nis'] }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $row['name'] }}</td>
                                <td class="px-5 py-3">
                                    <select wire:model.live="rows.{{ $index }}.decision" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                        <option value="naik">Naik Kelas</option>
                                        <option value="tinggal">Tinggal Kelas</option>
                                        <option value="tidak_melanjutkan">Tidak Melanjutkan (Lulus/Pindah)</option>
                                    </select>
                                    @error("rows.{$index}.decision")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                </td>
                                <td class="px-5 py-3">
                                    @if ($row['decision'] === 'naik')
                                        <select wire:model="rows.{{ $index }}.target_class_id" class="rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                            <option value="">— Pilih Kelas Tujuan —</option>
                                            @foreach ($classes as $class)
                                                @if ($class->id !== (int) $sourceClassId)
                                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                        @error("rows.{$index}.target_class_id")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button wire:click="review" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700">Lanjut ke Ringkasan</button>
        </div>
    @endif

    @if ($step === 'confirm')
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-base font-semibold text-slate-800">Ringkasan Kenaikan Kelas</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2 font-medium">NIS</th>
                            <th class="px-4 py-2 font-medium">Nama</th>
                            <th class="px-4 py-2 font-medium">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($summary as $row)
                            <tr>
                                <td class="px-4 py-2 text-xs text-slate-600">{{ $row['nis'] }}</td>
                                <td class="px-4 py-2 font-medium text-slate-800">{{ $row['name'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $row['decision_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-sm text-slate-500">
                Simpan akan memperbarui kelas/status semua siswa di atas dalam satu transaksi beserta catatan audit.
            </p>
            <div class="mt-5 flex justify-end gap-2">
                <button wire:click="backToReview" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</button>
                <button wire:click="save" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700" wire:loading.attr="disabled">Simpan Kenaikan Kelas</button>
            </div>
        </div>
    @endif
</div>
