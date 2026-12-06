<div>
    {{-- Filter periode --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input wire:model.live.debounce.300ms="dateFrom" type="date" title="Dari tanggal"
               class="w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none sm:w-44">
        <span class="hidden items-center text-netral-400 sm:flex">s/d</span>
        <input wire:model.live.debounce.300ms="dateTo" type="date" title="Sampai tanggal"
               class="w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none sm:w-44">
        <p class="text-[12px] text-netral-500">Hanya transaksi yang sudah diposting yang tampil di jurnal.</p>
    </div>

    {{-- Ringkasan total periode dengan penanda seimbang --}}
    @if ($entries->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="rounded-sedang border border-netral-300 bg-netral-50 px-4 py-2">
                <span class="text-[12px] text-netral-500">Total Debit Periode:</span>
                <span class="ml-2 font-semibold text-netral-800">Rp {{ number_format((float) $grandDebit, 0, ',', '.') }}</span>
            </div>
            <div class="rounded-sedang border border-netral-300 bg-netral-50 px-4 py-2">
                <span class="text-[12px] text-netral-500">Total Kredit Periode:</span>
                <span class="ml-2 font-semibold text-netral-800">Rp {{ number_format((float) $grandCredit, 0, ',', '.') }}</span>
            </div>
            @if (bccomp((string) $grandDebit, (string) $grandCredit, 2) === 0)
                <span class="inline-flex items-center gap-1.5 rounded-lencana bg-sukses-bg px-3 py-1 text-[12px] font-semibold text-sukses">
                    <x-icon name="check" class="h-3.5 w-3.5" /> Seimbang
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-lencana bg-bahaya-bg px-3 py-1 text-[12px] font-semibold text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5" /> Tidak Seimbang
                </span>
            @endif
        </div>
    @endif

    {{-- Tabel jurnal: header sticky, baris selang-seling, kelompok per jurnal --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="max-h-[70vh] overflow-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white shadow-menu">
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">No. Bukti</th>
                        <th class="px-4 py-2.5">Akun</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                        <th class="px-4 py-2.5 text-right">Debit</th>
                        <th class="px-4 py-2.5 text-right">Kredit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        {{-- Baris judul jurnal: tanggal, nomor bukti, keterangan umum --}}
                        <tr class="bg-utama-50 border-t-2 border-utama-300">
                            <td class="px-4 py-2 font-semibold text-netral-800">{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-2 font-mono text-[12px] font-semibold text-utama-700">{{ $entry->transaction?->transaction_number }}</td>
                            <td class="px-4 py-2 text-[11px] font-medium uppercase tracking-wide text-netral-400">Jurnal</td>
                            <td class="px-4 py-2 text-[12px] italic text-netral-500" colspan="3">{{ $entry->description }}</td>
                        </tr>
                        {{-- Baris akun: debit dulu, kredit menjorok --}}
                        @foreach ($entry->lines->sortByDesc(fn ($l) => $l->debit > 0 ? 1 : 0) as $line)
                            <tr class="{{ $loop->iteration % 2 === 0 ? 'bg-netral-50' : 'bg-white' }} hover:bg-utama-50/50">
                                <td class="px-4 py-1.5 text-[12px] text-netral-400">{{ $entry->entry_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-1.5 text-[12px] text-netral-400">{{ $loop->iteration === 1 ? '└' : '' }}</td>
                                <td class="px-4 py-1.5 {{ $line->credit > 0 ? 'pl-10 text-netral-600' : 'text-netral-800' }}">
                                    @if ($line->debit > 0)
                                        <span class="font-medium">{{ $line->account?->code }}</span> — {{ $line->account?->name }}
                                    @else
                                        <span class="text-netral-500">{{ $line->account?->code }} — {{ $line->account?->name }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-1.5 text-[12px] text-netral-500">{{ \Illuminate\Support\Str::limit($entry->description, 40) }}</td>
                                <td class="px-4 py-1.5 text-right font-medium text-netral-800">
                                    {{ (float) $line->debit > 0 ? 'Rp '.number_format((float) $line->debit, 0, ',', '.') : '' }}
                                </td>
                                <td class="px-4 py-1.5 text-right font-medium text-netral-800">
                                    {{ (float) $line->credit > 0 ? 'Rp '.number_format((float) $line->credit, 0, ',', '.') : '' }}
                                </td>
                            </tr>
                        @endforeach
                        {{-- Subtotal per jurnal --}}
                        <tr class="bg-netral-100/80 border-b text-[12px] font-semibold">
                            <td colspan="4" class="px-4 py-1.5 text-right text-netral-600">Subtotal {{ $entry->transaction?->transaction_number }}</td>
                            <td class="px-4 py-1.5 text-right text-netral-800">Rp {{ number_format((float) $entry->totalDebitAmount, 0, ',', '.') }}</td>
                            <td class="px-4 py-1.5 text-right text-netral-800">Rp {{ number_format((float) $entry->totalCreditAmount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada entri jurnal pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($entries->isNotEmpty())
                    <tfoot class="sticky bottom-0 bg-utama-700 text-[13px] font-semibold text-white shadow-menu">
                        <tr>
                            <td colspan="4" class="px-4 py-2.5 text-right">Total Periode</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format((float) $grandDebit, 0, ',', '.') }}</td>
                            <td class="px-4 py-2.5 text-right">Rp {{ number_format((float) $grandCredit, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $entries->links() }}</div>
    </div>
</div>
