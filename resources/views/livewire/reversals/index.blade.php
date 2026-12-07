<div>
    {{-- Header + tombol Buat --}}
    <div class="mb-5 flex items-center justify-between">
        <p class="text-[13px] text-netral-500">Daftar jurnal pembalik yang Anda buat. Setelah diajukan, Kepala Sekolah akan meninjau.</p>
        <button wire:click="openForm"
                class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
            <x-icon name="plus" class="h-4 w-4" /> Buat Jurnal Pembalik
        </button>
    </div>

    {{-- Form buat draft --}}
    @if ($showForm)
        <div class="mb-5 rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h2 class="mb-4 text-[14px] font-semibold text-netral-800">Buat Jurnal Pembalik</h2>

            <div class="space-y-4">
                {{-- Pencarian jurnal --}}
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">Jurnal yang Dibalik <span class="text-bahaya">*</span></label>
                    <div class="relative">
                        <input wire:model.live.debounce.400ms="searchEntry"
                               wire:updated="searchJournals"
                               type="search"
                               placeholder="Ketik no. bukti atau keterangan (min. 3 karakter)..."
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        @if ($entryResults->isNotEmpty())
                            <div class="absolute z-10 mt-1 w-full rounded-sedang border border-netral-300 bg-white shadow-menu">
                                @foreach ($entryResults as $entry)
                                    <button type="button" wire:click="selectEntry({{ $entry->id }})"
                                            class="flex w-full items-center justify-between px-4 py-2.5 text-left text-[13px] hover:bg-utama-50 transition-colors first:rounded-t-sedang last:rounded-b-sedang">
                                        <span class="font-medium text-netral-800">{{ $entry->transaction?->transaction_number }}</span>
                                        <span class="text-[12px] text-netral-500">{{ $entry->entry_date->format('d/m/Y') }} · {{ \Illuminate\Support\Str::limit($entry->description, 40) }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @error('sourceEntryId')<p class="mt-1 text-[12px] text-bahaya">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">Tanggal Pembalik <span class="text-bahaya">*</span></label>
                        <input wire:model="reversalDate" type="date"
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        @error('reversalDate')<p class="mt-1 text-[12px] text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">Alasan <span class="text-bahaya">*</span></label>
                        <input wire:model="reason" type="text" placeholder="Jelaskan alasan pembalikan..."
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                        @error('reason')<p class="mt-1 text-[12px] text-bahaya">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="closeForm"
                            class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
                        Batal
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:opacity-50">
                        <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Simpan Draft
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Daftar permintaan --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">Jurnal Asal</th>
                        <th class="px-4 py-2.5">Tanggal Pembalik</th>
                        <th class="px-4 py-2.5">Alasan</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Diputuskan Oleh</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $i => $req)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors">
                            <td class="px-4 py-2">
                                <span class="font-mono text-[12px] text-netral-700">{{ $req->sourceEntry?->transaction?->transaction_number }}</span>
                                <div class="text-[11px] text-netral-400">{{ $req->sourceEntry?->entry_date?->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-2 text-netral-700">{{ $req->reversal_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-2 max-w-xs text-netral-600" title="{{ $req->reason }}">{{ \Illuminate\Support\Str::limit($req->reason, 50) }}</td>
                            <td class="px-4 py-2">
                                @php
                                    $colors = [
                                        'draft'      => 'bg-netral-100 text-netral-600',
                                        'diajukan'   => 'bg-peringatan-bg text-peringatan',
                                        'disetujui'  => 'bg-sukses-bg text-sukses',
                                        'ditolak'    => 'bg-bahaya-bg text-bahaya',
                                        'dibatalkan' => 'bg-netral-100 text-netral-400',
                                    ];
                                    $labels = [
                                        'draft'      => 'Draft',
                                        'diajukan'   => 'Menunggu Persetujuan',
                                        'disetujui'  => 'Disetujui',
                                        'ditolak'    => 'Ditolak',
                                        'dibatalkan' => 'Dibatalkan',
                                    ];
                                @endphp
                                <span class="inline-flex items-center rounded-lencana px-2.5 py-0.5 text-[11px] font-medium {{ $colors[$req->status] ?? '' }}">
                                    {{ $labels[$req->status] ?? $req->status }}
                                </span>
                                @if ($req->isRejected() && $req->rejection_reason)
                                    <p class="mt-0.5 text-[11px] text-bahaya">{{ \Illuminate\Support\Str::limit($req->rejection_reason, 60) }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-netral-500 text-[12px]">
                                {{ $req->reviewer?->name ?? '—' }}
                                @if ($req->reviewed_at)
                                    <div class="text-[11px] text-netral-400">{{ $req->reviewed_at->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right">
                                <div class="flex justify-end gap-1">
                                    @if ($req->canBeSubmitted())
                                        <button wire:click="submit({{ $req->id }})"
                                                class="rounded-kecil bg-utama-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-utama-900 transition-colors">
                                            Ajukan
                                        </button>
                                    @endif
                                    @if ($req->canBeCancelled())
                                        <button wire:click="cancel({{ $req->id }})"
                                                wire:confirm="Batalkan permintaan ini?"
                                                class="rounded-kecil border border-netral-300 px-2.5 py-1 text-[11px] font-medium text-netral-600 hover:bg-netral-100 transition-colors">
                                            Batalkan
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada jurnal pembalik.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $requests->links() }}</div>
    </div>
</div>
