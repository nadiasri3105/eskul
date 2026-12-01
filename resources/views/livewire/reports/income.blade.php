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
                <label class="mb-1 block text-xs font-medium text-slate-500">Bulan</label>
                <input wire:model.live="filterMonth" type="month" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Metode</label>
                <select wire:model.live="filterMethod" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    <option value="tunai">Tunai</option>
                    <option value="transfer">Transfer</option>
                </select>
            </div>
        </div>
        <a href="{{ route('reports.income.export', array_filter(['ay' => $filterAy, 'class' => $filterClass, 'month' => $filterMonth, 'method' => $filterMethod])) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="download" class="h-4 w-4" /> Ekspor CSV
        </a>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Penerimaan" value="@rupiah($total)" icon="banknotes" color="green" />
        <x-stat-card label="Jumlah Transaksi" value="{{ number_format($count) }}" icon="document" color="slate" />
        <x-stat-card label="Penerimaan Tunai" value="@rupiah($byMethod->get('tunai', 0))" icon="wallet" color="brand" />
        <x-stat-card label="Penerimaan Transfer" value="@rupiah($byMethod->get('transfer', 0))" icon="banknotes" color="navy" />
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">No. Transaksi</th>
                        <th class="px-5 py-3 font-medium">Siswa</th>
                        <th class="px-5 py-3 font-medium">Jenis / Periode</th>
                        <th class="px-5 py-3 font-medium">Nominal</th>
                        <th class="px-5 py-3 font-medium">Metode</th>
                        <th class="px-5 py-3 font-medium">Tanggal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($payments as $payment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $payment->transaction_number }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $payment->invoice->student->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $payment->invoice->paymentType->name ?? '-' }} · {{ $payment->invoice->period }}</td>
                            <td class="px-5 py-3 font-medium text-green-700">@rupiah($payment->amount)</td>
                            <td class="px-5 py-3 text-slate-600">{{ $payment->methodLabel() }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $payment->payment_date->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada data penerimaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $payments->links() }}</div>
    </div>
</div>
