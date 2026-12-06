<div>
    <div class="mb-4">
        <a href="{{ route('invoices.index') }}"
           class="inline-flex items-center gap-1 text-[13px] font-medium text-netral-500 hover:text-utama-700 transition-colors">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke daftar tagihan
        </a>
    </div>

    <div class="max-w-3xl rounded-sedang border border-netral-300 bg-white p-6 shadow-menu">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-[18px] font-semibold text-netral-900">Buat Tagihan</h2>
            <label class="flex items-center gap-2 text-[13px] font-medium text-netral-700">
                <input type="checkbox" wire:model.live="bulk"
                       class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                Generate untuk semua siswa aktif
            </label>
        </div>

        <form wire:submit="save" class="space-y-4">

            @if (! $bulk)
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Siswa <span class="text-bahaya">*</span></label>
                    <select wire:model="student_id"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">— Pilih siswa —</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->name }} — {{ $student->nis }} ({{ $student->class?->name ?? 'tanpa kelas' }})</option>
                        @endforeach
                    </select>
                    @error('student_id')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
            @else
                <div class="space-y-2">
                    <p class="text-[13px] font-medium text-netral-800">Sasaran Kategori Siswa <span class="text-bahaya">*</span></p>
                    <label class="flex items-center gap-2 text-[13px] text-netral-700">
                        <input type="checkbox" wire:model="targetReguler"
                               class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                        Siswa aktif Reguler
                    </label>
                    <label class="flex items-center gap-2 text-[13px] text-netral-700">
                        <input type="checkbox" wire:model="targetBeasiswa"
                               class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                        Siswa aktif Beasiswa
                    </label>
                    @if (! $targetReguler && ! $targetBeasiswa)
                        <p class="text-[12px] text-bahaya">Pilih minimal satu kategori.</p>
                    @endif
                </div>

                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Tahun Masuk / Angkatan <span class="text-netral-400 font-normal">(kosongkan = semua angkatan)</span></label>
                    <select wire:model="entry_year"
                            class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        <option value="">Semua Angkatan</option>
                        @foreach ($entryYears as $year)
                            <option value="{{ $year }}">Angkatan {{ $year }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            {{-- Jenis Pembayaran — checkbox multi-pilih (PRD v1.4 F07 butir 8) --}}
            <div>
                <label class="mb-2 block text-[13px] font-medium text-netral-800">
                    Jenis Pembayaran <span class="text-bahaya">*</span>
                </label>
                <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                    @foreach ($paymentTypes as $type)
                        <label class="flex items-center gap-2 rounded-kecil border border-netral-300 px-3 py-2 text-[13px] text-netral-700 hover:bg-netral-50 cursor-pointer
                               {{ in_array($type->id, $payment_type_ids) ? 'border-utama-700 bg-utama-50 font-medium text-utama-800' : '' }}">
                            <input type="checkbox" value="{{ $type->id }}" wire:model="payment_type_ids"
                                   class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                            {{ $type->name }}
                        </label>
                    @endforeach
                </div>
                @error('payment_type_ids')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                @if (empty($payment_type_ids))
                    <p class="mt-1 text-[11px] text-netral-400">Pilih minimal satu jenis pembayaran.</p>
                @else
                    <p class="mt-1 text-[11px] text-sukses">{{ count($payment_type_ids) }} jenis dipilih — satu tagihan per siswa per jenis.</p>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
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

                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Periode <span class="text-bahaya">*</span></label>
                    <input wire:model="period" type="text" placeholder="contoh: Juli 2026"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('period')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Tanggal Jatuh Tempo <span class="text-bahaya">*</span></label>
                    <input wire:model="due_date" type="date"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('due_date')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Nominal (opsional)</label>
                    <input wire:model="amount" type="number" min="0" step="500" placeholder="Kosongkan untuk ambil dari tarif"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"
                           style="font-variant-numeric:tabular-nums">
                    <p class="mt-1 text-[11px] text-netral-400">Jika dikosongkan, nominal diambil dari tarif yang berlaku.</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Catatan</label>
                    <textarea wire:model="notes" rows="2"
                              class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"></textarea>
                </div>
            </div>

            @if ($bulk)
                <div class="flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
                    <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>Mode massal akan membuat tagihan untuk siswa aktif pada kategori yang dipilih. Siswa yang sudah memiliki tagihan dengan kombinasi jenis + periode yang sama akan dilewati.</span>
                </div>
            @endif

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('invoices.index') }}"
                   class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-5 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:bg-netral-100 disabled:text-netral-400"
                        wire:loading.attr="disabled">
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    {{ $bulk ? 'Generate Tagihan' : 'Terbitkan Tagihan' }}
                </button>
            </div>
        </form>
    </div>
</div>
