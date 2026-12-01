<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari tagihan / nama anak..."
                   class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
        </div>
        <select wire:model.live="filterStatus"
                class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
            <option value="">Semua Status</option>
            <option value="unpaid">Belum Bayar</option>
            <option value="partial">Sebagian</option>
            <option value="paid">Lunas</option>
            <option value="overdue">Jatuh Tempo</option>
        </select>
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">No. Tagihan</th>
                        <th class="px-4 py-2.5">Anak</th>
                        <th class="px-4 py-2.5">Jenis / Periode</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                        <th class="px-4 py-2.5 text-right">Sisa</th>
                        <th class="px-4 py-2.5">Jatuh Tempo</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $i => $invoice)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                            <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $invoice->invoice_number }}</td>
                            <td class="px-4 py-2 text-netral-800">{{ $invoice->student->name }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $invoice->paymentType->name }}<div class="text-[11px] text-netral-400">{{ $invoice->period }}</div></td>
                            <td class="px-4 py-2 text-right text-netral-800">Rp {{ number_format($invoice->amount,0,',','.') }}</td>
                            <td class="px-4 py-2 text-right font-medium text-bahaya">Rp {{ number_format($invoice->remaining_amount,0,',','.') }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $invoice->due_date->format('d M Y') }}</td>
                            <td class="px-4 py-2"><x-status-badge :status="$invoice->status" type="invoice" /></td>
                            <td class="px-4 py-2 text-right">
                                <div class="flex justify-end items-center gap-1">
                                    <a href="{{ route('wali.invoices.show', $invoice) }}"
                                       class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                       title="Detail"><x-icon name="eye" class="h-4 w-4" /></a>
                                    @if (! $invoice->isPaid())
                                        <a href="{{ route('wali.payments') }}"
                                           class="rounded-kecil bg-utama-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-utama-900 transition-colors">
                                            Bayar
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-[13px] text-netral-400">Tidak ada tagihan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
