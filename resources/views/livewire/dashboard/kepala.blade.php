<div>
    @if ($ay)
        <p class="mb-4 text-sm text-slate-500">Tahun Ajaran Aktif: <span class="font-semibold text-slate-700">{{ $ay->label() }}</span></p>
    @else
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Belum ada tahun ajaran aktif.</div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total Penerimaan" value="@rupiah($totalPaid)" icon="banknotes" color="green" />
        <x-stat-card label="Total Tagihan" value="@rupiah($totalInvoices)" icon="document-text" color="navy" />
        <x-stat-card label="Total Tunggakan" value="@rupiah($arrears)" icon="exclamation" color="red" />
        <x-stat-card label="Persentase Pembayaran" value="{{ $paymentPct }}%" icon="chart-bar" color="brand" />
        <x-stat-card label="Jumlah Siswa" value="{{ number_format($studentCount) }}" icon="academic-cap" color="slate" />
        <x-stat-card label="Jumlah Transaksi" value="{{ number_format($transactionCount) }}" icon="check" color="green" />
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="mb-4 font-semibold text-slate-800">Tren Penerimaan Bulanan</h3>
        @if ($monthlyIncome->isEmpty())
            <div class="py-10 text-center text-sm text-slate-400">Belum ada data penerimaan.</div>
        @else
            <div class="h-72">
                <canvas id="kepalaIncomeChart"></canvas>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const el = document.getElementById('kepalaIncomeChart');
        if (!el || typeof Chart === 'undefined') return;
        const data = @json($monthlyIncome);
        new Chart(el, {
            type: 'bar',
            data: {
                labels: data.map(d => d.label),
                datasets: [{
                    label: 'Penerimaan',
                    data: data.map(d => d.total),
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { ticks: { callback: v => 'Rp ' + (v/1000000).toFixed(1) + 'jt' } },
                    x: { grid: { display: false } }
                }
            }
        });
    })();
    </script>
</div>
