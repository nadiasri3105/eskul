<div>
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Tahun Ajaran</label>
                <select wire:model.live="filterAy" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    @foreach ($academicYears as $ay)<option value="{{ $ay->id }}">{{ $ay->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Kelas</label>
                <select wire:model.live="filterClass" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Jenis</label>
                <select wire:model.live="filterType" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    @foreach ($paymentTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                <select wire:model.live="filterStatus" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    <option value="unpaid">Belum Bayar</option>
                    <option value="partial">Sebagian</option>
                    <option value="paid">Lunas</option>
                    <option value="overdue">Terlambat</option>
                </select>
            </div>
        </div>
        <a href="{{ route('reports.invoices.export', array_filter(['ay' => $filterAy, 'class' => $filterClass, 'type' => $filterType, 'status' => $filterStatus])) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="download" class="h-4 w-4" /> Ekspor CSV
        </a>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Tagihan" value="@rupiah($totalInvoices)" icon="document-text" color="navy" />
        <x-stat-card label="Total Penerimaan" value="@rupiah($totalPaid)" icon="banknotes" color="green" />
        <x-stat-card label="Total Sisa" value="@rupiah($totalRemaining)" icon="exclamation" color="red" />
        <x-stat-card label="Jumlah Tagihan" value="{{ number_format($count) }}" icon="document" color="slate" />
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">No. Tagihan</th>
                        <th class="px-5 py-3 font-medium">Siswa</th>
                        <th class="px-5 py-3 font-medium">Jenis / Periode</th>
                        <th class="px-5 py-3 font-medium">Nominal</th>
                        <th class="px-5 py-3 font-medium">Terbayar</th>
                        <th class="px-5 py-3 font-medium">Sisa</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $invoice->invoice_number }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $invoice->student->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $invoice->paymentType->name }} · {{ $invoice->period }}</td>
                            <td class="px-5 py-3 text-slate-700">@rupiah($invoice->amount)</td>
                            <td class="px-5 py-3 text-green-700">@rupiah($invoice->paid_amount)</td>
                            <td class="px-5 py-3 text-red-700">@rupiah($invoice->remaining_amount)</td>
                            <td class="px-5 py-3"><x-status-badge :status="$invoice->status" type="invoice" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
