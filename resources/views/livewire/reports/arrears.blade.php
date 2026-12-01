<div>
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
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
        </div>
        <a href="{{ route('reports.arrears.export', array_filter(['ay' => $filterAy, 'class' => $filterClass])) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
            <x-icon name="download" class="h-4 w-4" /> Ekspor CSV
        </a>
    </div>

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Tunggakan" value="@rupiah($totalArrears)" icon="exclamation" color="red" />
        <x-stat-card label="Jumlah Tagihan Tunggakan" value="{{ number_format($count) }}" icon="document" color="amber" />
        <x-stat-card label="Jumlah Siswa Menunggak" value="{{ number_format($studentsCount) }}" icon="users" color="slate" />
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">No. Tagihan</th>
                        <th class="px-5 py-3 font-medium">Siswa</th>
                        <th class="px-5 py-3 font-medium">Kelas</th>
                        <th class="px-5 py-3 font-medium">Jenis / Periode</th>
                        <th class="px-5 py-3 font-medium">Jatuh Tempo</th>
                        <th class="px-5 py-3 font-medium">Tunggakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $invoice)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $invoice->invoice_number }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $invoice->student->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $invoice->student->class?->name ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $invoice->paymentType->name }} · {{ $invoice->period }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $invoice->due_date->format('d M Y') }}</td>
                            <td class="px-5 py-3 font-semibold text-red-600">@rupiah($invoice->remaining_amount)</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada tunggakan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
