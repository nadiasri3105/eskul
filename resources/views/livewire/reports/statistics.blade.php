<div>
    <div class="mb-5 flex items-end justify-between">
        <div class="w-full sm:max-w-xs">
            <label class="mb-1 block text-xs font-medium text-slate-500">Tahun Ajaran</label>
            <select wire:model.live="filterAy" class="w-full rounded-lg border-slate-300 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua</option>
                @foreach ($academicYears as $ay)<option value="{{ $ay->id }}">{{ $ay->name }}</option>@endforeach
            </select>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Tagihan" value="@rupiah($totalInvoices)" icon="document-text" color="navy" />
        <x-stat-card label="Total Penerimaan" value="@rupiah($totalPaid)" icon="banknotes" color="green" />
        <x-stat-card label="Persentase Pembayaran" value="{{ $paymentPct }}%" icon="chart-bar" color="brand" />
        <x-stat-card label="Jumlah Siswa" value="{{ number_format($studentCount) }}" icon="academic-cap" color="slate" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-4 font-semibold text-slate-800">Tren Penerimaan Bulanan</h3>
            @if ($monthly->isEmpty())
                <div class="py-10 text-center text-sm text-slate-400">Belum ada data penerimaan.</div>
            @else
                <div class="h-72"><canvas id="statisticsTrend"></canvas></div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-4 font-semibold text-slate-800">Per Kelas</h3>
            <div class="space-y-3">
                @foreach ($classes as $class)
                    <div>
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-slate-700">{{ $class->name }}</span>
                            <span class="text-slate-500">{{ $class->pct }}%</span>
                        </div>
                        <div class="mt-1 h-2 w-full rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-brand-500" style="width: {{ min(100, $class->pct) }}%"></div>
                        </div>
                        <div class="mt-1 flex justify-between text-xs text-slate-400">
                            <span>@rupiah($class->paid)</span>
                            <span>tersisa @rupiah($class->remaining)</span>
                        </div>
                    </div>
                @endforeach
                @if ($classes->isEmpty())
                    <p class="text-sm text-slate-400">Belum ada kelas.</p>
                @endif
            </div>
        </div>
    </div>

    <script>
        (function () {
            const el = document.getElementById('statisticsTrend');
        if (!el || typeof Chart === 'undefined') return;
        const data = @json($monthly);
        new Chart(el, {
            type: 'line',
            data: {
                labels: data.map(d => d.label),
                datasets: [{
                    label: 'Penerimaan',
                    data: data.map(d => d.total),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37,99,235,0.12)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 3,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { ticks: { callback: v => 'Rp ' + (v/1000000).toFixed(1) + 'jt' } }, x: { grid: { display: false } } }
            }
        });
    })();
    </script>
</div>
