<div>
    {{-- Filter periode --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input wire:model.live.debounce.300ms="dateFrom" type="date" title="Dari tanggal"
               class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-44">
        <span class="hidden items-center text-netral-400 sm:flex">s/d</span>
        <input wire:model.live.debounce.300ms="dateTo" type="date" title="Sampai tanggal"
               class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-44">
        <p class="text-keterangan text-netral-500">Hanya transaksi yang sudah diposting yang tampil di jurnal.</p>
    </div>

    {{-- Daftar entri jurnal: satu kelompok baris per entri --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-tabel">
                <thead class="bg-netral-100 text-left text-keterangan uppercase text-netral-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nomor Bukti</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Akun</th>
                        <th class="px-4 py-3 font-medium">Keterangan</th>
                        <th class="px-4 py-3 text-right font-medium">Debit</th>
                        <th class="px-4 py-3 text-right font-medium">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-netral-300">
                    @forelse ($entries as $entry)
                        {{-- Baris kepala entri: nomor bukti, tanggal, keterangan umum --}}
                        <tr class="bg-utama-50/60">
                            <td class="px-4 py-2.5 font-semibold text-utama-700">{{ $entry->transaction?->transaction_number }}</td>
                            <td class="px-4 py-2.5 text-netral-600">{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-2.5 text-keterangan text-netral-500" colspan="2">{{ $entry->description }}</td>
                            <td class="px-4 py-2.5"></td>
                            <td class="px-4 py-2.5"></td>
                        </tr>
                        {{-- Baris per akun --}}
                        @foreach ($entry->lines as $line)
                            <tr class="hover:bg-netral-50">
                                <td class="px-4 py-2.5 text-keterangan text-netral-400">#{{ $loop->iteration }}</td>
                                <td class="px-4 py-2.5 text-keterangan text-netral-400">{{ $entry->entry_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 text-netral-600">{{ $line->account?->code }} — {{ $line->account?->name }}</td>
                                <td class="px-4 py-2.5 text-netral-600">{{ $entry->description }}</td>
                                <td class="px-4 py-2.5 text-right text-netral-800">{{ (float) $line->debit > 0 ? 'Rp '.number_format((float) $line->debit, 0, ',', '.') : '—' }}</td>
                                <td class="px-4 py-2.5 text-right text-netral-800">{{ (float) $line->credit > 0 ? 'Rp '.number_format((float) $line->credit, 0, ',', '.') : '—' }}</td>
                            </tr>
                        @endforeach
                        {{-- Subtotal entri (debit = kredit, seimbang) --}}
                        <tr class="bg-netral-100/70 text-tabel font-medium">
                            <td colspan="4" class="px-4 py-2 text-right text-netral-600">Subtotal {{ $entry->transaction?->transaction_number }}</td>
                            <td class="px-4 py-2 text-right text-netral-800">Rp {{ number_format((float) $entry->totalDebitAmount, 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right text-netral-800">Rp {{ number_format((float) $entry->totalCreditAmount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-dasar text-netral-400">Belum ada entri jurnal pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($entries->isNotEmpty())
                    <tfoot class="bg-utama-50 text-tabel font-semibold text-utama-700">
                        <tr>
                            <td colspan="4" class="px-4 py-3 text-right">Total Jurnal</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format((float) $grandDebit, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format((float) $grandCredit, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="border-t border-netral-100 px-4 py-3">{{ $entries->links() }}</div>
    </div>
</div>
