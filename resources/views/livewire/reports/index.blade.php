<div>
    {{-- Filter: hanya Tahun Ajaran dan Bulan (PRD v1.4 F11) --}}
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-[12px] font-medium text-netral-500">Tahun Ajaran</label>
                <select wire:model.live="filterAy"
                        class="w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    <option value="">Semua</option>
                    @foreach ($academicYears as $ay)<option value="{{ $ay->id }}">{{ $ay->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-[12px] font-medium text-netral-500">Bulan</label>
                <input wire:model.live.debounce.300ms="filterMonth" type="month"
                       class="w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
            </div>
        </div>
        <div class="flex gap-2">
            @if (! $readOnly)
            <a href="{{ route('reports.financial.pdf', array_filter(['ay' => $filterAy, 'month' => $filterMonth])) }}"
               class="inline-flex items-center justify-center gap-2 rounded-kecil border border-netral-500 bg-white px-4 py-2 text-[13px] font-semibold text-netral-700 hover:bg-netral-50 transition-colors">
                <x-icon name="document-arrow-down" class="h-4 w-4" /> Unduh PDF
            </a>
            <a href="{{ route('reports.invoices.export', array_filter(['ay' => $filterAy, 'month' => $filterMonth])) }}"
               class="inline-flex items-center justify-center gap-2 rounded-kecil border border-utama-700 bg-white px-4 py-2 text-[13px] font-semibold text-utama-700 hover:bg-utama-50 transition-colors">
                <x-icon name="download" class="h-4 w-4" /> Ekspor Excel
            </a>
            @endif
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Tagihan" value="Rp {{ number_format($totalInvoices, 0, ',', '.') }}" icon="document-text" color="navy" />
        <x-stat-card label="Total Penerimaan" value="Rp {{ number_format($totalPaid, 0, ',', '.') }}" icon="banknotes" color="green" />
        <x-stat-card label="Total Sisa" value="Rp {{ number_format($totalRemaining, 0, ',', '.') }}" icon="exclamation" color="red" />
        <x-stat-card label="Jumlah Tagihan" value="{{ number_format($count) }}" icon="document" color="slate" />
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">No. Tagihan</th>
                        <th class="px-4 py-2.5">Siswa</th>
                        <th class="px-4 py-2.5">Jenis / Periode</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                        <th class="px-4 py-2.5 text-right">Terbayar</th>
                        <th class="px-4 py-2.5 text-right">Sisa</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $i => $invoice)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                            <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $invoice->invoice_number }}</td>
                            <td class="px-4 py-2 text-netral-800">{{ $invoice->student->name }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $invoice->paymentType->name }} · {{ $invoice->period }}</td>
                            <td class="px-4 py-2 text-right text-netral-800">@rupiah($invoice->amount)</td>
                            <td class="px-4 py-2 text-right text-sukses">@rupiah($invoice->paid_amount)</td>
                            <td class="px-4 py-2 text-right text-bahaya">@rupiah($invoice->remaining_amount)</td>
                            <td class="px-4 py-2"><x-status-badge :status="$invoice->status" type="invoice" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-[13px] text-netral-400">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
