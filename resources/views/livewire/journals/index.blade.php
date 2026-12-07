<div>
    {{-- Filter periode --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <input wire:model.live.debounce.300ms="dateFrom" type="date" title="Dari tanggal"
                   class="w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none sm:w-44">
            <span class="hidden items-center text-netral-400 sm:flex">s/d</span>
            <input wire:model.live.debounce.300ms="dateTo" type="date" title="Sampai tanggal"
                   class="w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none sm:w-44">
            <p class="text-[12px] text-netral-500">Hanya transaksi yang sudah diposting yang tampil di jurnal.</p>
        </div>
        {{-- Tombol ekspor (PRD v1.5 F10) --}}
        <div class="flex gap-2 shrink-0">
            <a href="{{ route('journals.export.pdf', array_filter(['from' => $dateFrom, 'to' => $dateTo])) }}"
               class="inline-flex items-center gap-1.5 rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] font-semibold text-netral-700 hover:bg-netral-50 transition-colors">
                <x-icon name="document-arrow-down" class="h-4 w-4" /> PDF
            </a>
            <a href="{{ route('journals.export.excel', array_filter(['from' => $dateFrom, 'to' => $dateTo])) }}"
               class="inline-flex items-center gap-1.5 rounded-kecil border border-utama-700 bg-white px-3 py-2 text-[13px] font-semibold text-utama-700 hover:bg-utama-50 transition-colors">
                <x-icon name="download" class="h-4 w-4" /> Excel
            </a>
        </div>
    </div>

    {{-- Tabel Jurnal Umum format baku (PRD v1.5 F10) --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="max-h-[70vh] overflow-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white shadow-menu">
                        <th class="w-24 px-4 py-2.5">Tgl</th>
                        <th class="px-4 py-2.5">Perkiraan</th>
                        <th class="w-24 px-4 py-2.5">Ref.</th>
                        <th class="w-32 px-4 py-2.5 text-right">Debet</th>
                        <th class="w-32 px-4 py-2.5 text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        @php
                            $debitLines  = $entry->lines->filter(fn ($l) => (float) $l->debit > 0)->values();
                            $creditLines = $entry->lines->filter(fn ($l) => (float) $l->credit > 0)->values();
                            $allLines    = $debitLines->concat($creditLines);
                            $totalLines  = $allLines->count();
                        @endphp

                        {{-- Baris akun —  debit rata kiri, kredit menjorok --}}
                        @foreach ($allLines as $lineIdx => $line)
                            @php $isDebit = (float) $line->debit > 0; @endphp
                            <tr class="{{ $loop->parent->iteration % 2 === 0 ? 'bg-netral-50' : 'bg-white' }} hover:bg-utama-50/40">
                                {{-- Tgl: hanya baris pertama tiap jurnal --}}
                                <td class="px-4 py-1.5 text-[12px] text-netral-700 align-top whitespace-nowrap">
                                    @if ($lineIdx === 0)
                                        {{ $entry->entry_date->format('d/m/Y') }}
                                    @endif
                                </td>
                                {{-- Perkiraan: debit rata kiri, kredit menjorok --}}
                                <td class="px-4 py-1.5 align-top {{ $isDebit ? '' : 'pl-12' }}">
                                    @if ($isDebit)
                                        <span class="font-medium text-netral-800">{{ $line->account?->name }}</span>
                                    @else
                                        <span class="text-netral-600">{{ $line->account?->name }}</span>
                                    @endif
                                    {{-- Uraian (italic) dan nomor bukti pada baris terakhir kredit --}}
                                    @if (! $isDebit && $loop->last)
                                        <div class="mt-0.5 text-[11px] italic text-netral-400">{{ $entry->description }} · {{ $entry->transaction?->transaction_number }}</div>
                                    @endif
                                </td>
                                {{-- Ref (kode akun) --}}
                                <td class="px-4 py-1.5 font-mono text-[12px] text-netral-500 align-top">{{ $line->account?->code }}</td>
                                {{-- Debet --}}
                                <td class="px-4 py-1.5 text-right font-medium text-netral-800 align-top">
                                    {{ $isDebit ? 'Rp '.number_format((float) $line->debit, 0, ',', '.') : '' }}
                                </td>
                                {{-- Kredit --}}
                                <td class="px-4 py-1.5 text-right font-medium text-netral-800 align-top">
                                    {{ (! $isDebit) ? 'Rp '.number_format((float) $line->credit, 0, ',', '.') : '' }}
                                </td>
                            </tr>
                        @endforeach

                        {{-- Pemisah antar-jurnal --}}
                        <tr class="border-b-2 border-netral-200"><td colspan="5"></td></tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada entri jurnal pada periode ini.</td></tr>
                    @endforelse
                </tbody>

                {{-- Baris "Jumlah" periode (PRD v1.5 F10) --}}
                @if ($entries->isNotEmpty())
                    <tfoot class="sticky bottom-0">
                        <tr class="bg-utama-700 text-[13px] font-semibold text-white">
                            <td colspan="3" class="px-4 py-2.5 text-right">Jumlah</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format((float) $grandDebit, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format((float) $grandCredit, 0, ',', '.') }}</td>
                        </tr>
                        @if (bccomp((string) $grandDebit, (string) $grandCredit, 2) === 0)
                            <tr class="bg-sukses-bg">
                                <td colspan="5" class="px-4 py-1.5 text-center text-[12px] font-semibold text-sukses">
                                    <x-icon name="check" class="inline h-3.5 w-3.5" /> Jurnal seimbang — Total Debet = Total Kredit
                                </td>
                            </tr>
                        @else
                            <tr class="bg-bahaya-bg">
                                <td colspan="5" class="px-4 py-1.5 text-center text-[12px] font-semibold text-bahaya">
                                    <x-icon name="exclamation" class="inline h-3.5 w-3.5" /> Jurnal tidak seimbang!
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $entries->links() }}</div>
    </div>
</div>
