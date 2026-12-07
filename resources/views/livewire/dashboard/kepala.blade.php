<div>
    {{-- Tombol aksi cepat --}}
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('kepala.approval.index') }}"
           class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
            <x-icon name="check-badge" class="h-4 w-4" /> Approval
            @if ($pendingApprovals > 0)
                <span class="rounded-lencana bg-white px-2 py-0.5 text-[11px] font-bold text-utama-700">{{ $pendingApprovals }}</span>
            @endif
        </a>
        <a href="{{ route('kepala.reports.index') }}"
           class="inline-flex items-center gap-2 rounded-kecil border border-utama-700 bg-white px-4 py-2 text-[13px] font-semibold text-utama-700 hover:bg-utama-50 transition-colors">
            <x-icon name="chart-bar" class="h-4 w-4" /> Laporan
        </a>
    </div>

    {{-- Info tahun ajaran aktif --}}
    @if ($ay)
        <p class="mb-4 text-[12px] text-netral-500">
            Tahun Ajaran Aktif: <span class="font-semibold text-netral-800">{{ $ay->label() }}</span>
        </p>
    @else
        <div class="mb-4 flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
            <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>Belum ada tahun ajaran aktif.</span>
        </div>
    @endif

    {{-- Kartu statistik — font sesuai sidebar: Inter 13 px, via stat-card --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Penerimaan"      value="Rp {{ number_format($totalPaid,0,',','.') }}"      icon="banknotes"     color="sukses" />
        <x-stat-card label="Total Tagihan"         value="Rp {{ number_format($totalInvoices,0,',','.') }}"  icon="document-text" color="netral" />
        <x-stat-card label="Total Tunggakan"       value="Rp {{ number_format($arrears,0,',','.') }}"        icon="exclamation"   color="bahaya" />
        <x-stat-card label="Persentase Pembayaran" value="{{ $paymentPct }}%"                                 icon="chart-bar"     color="utama" />
        <x-stat-card label="Jumlah Siswa"          value="{{ number_format($studentCount) }}"                 icon="users"         color="netral" />
        <x-stat-card label="Jumlah Transaksi"      value="{{ number_format($transactionCount) }}"             icon="check"         color="sukses" />
    </div>

    {{-- Grafik tren penerimaan --}}
    <div class="mt-5 rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
        <h2 class="mb-3 text-[13px] font-semibold text-netral-800">Tren Penerimaan Bulanan</h2>
        @if ($monthlyIncome->isEmpty())
            <div class="flex h-56 items-center justify-center text-[13px] text-netral-400">Belum ada data penerimaan.</div>
        @else
            <div class="h-56"><canvas id="kepalaIncomeChart"></canvas></div>
            <div class="mt-2 flex gap-4 text-[11px] text-netral-500">
                <span class="flex items-center gap-1">
                    <span class="inline-block h-3 w-3 rounded-kecil bg-utama-700"></span> Penerimaan
                </span>
            </div>
        @endif
    </div>

    <script>
    (function () {
        const el = document.getElementById('kepalaIncomeChart');
        if (!el || typeof Chart === 'undefined') return;
        const data = @json($monthlyIncome);
        const fmt = v => 'Rp ' + (v >= 1e6 ? (v/1e6).toFixed(1)+'jt' : (v/1e3).toFixed(0)+'rb');
        new Chart(el, {
            type: 'bar',
            data: {
                labels: data.map(d => d.label),
                datasets: [{
                    label: 'Penerimaan',
                    data: data.map(d => d.total),
                    backgroundColor: '#B5121B',   /* utama-700 — merah E-Skul */
                    hoverBackgroundColor: '#6B0F14',
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        ticks: { callback: fmt, font: { size: 11, family: 'Inter, Segoe UI, Arial, sans-serif' } },
                        grid: { color: 'rgba(0,0,0,0.05)' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11, family: 'Inter, Segoe UI, Arial, sans-serif' } }
                    }
                }
            }
        });
    })();
    </script>
</div>
