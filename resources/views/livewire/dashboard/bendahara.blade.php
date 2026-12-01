<div>
    {{-- ===== QUICK ACTIONS =====
         Tombol utama: bg-utama-700, hover utama-900 (MP9 token)
         Tombol sekunder: bg-white, garis utama-700, hover utama-50 --}}
    <div class="mb-5 flex flex-wrap gap-2">
        <a href="{{ route('invoices.create') }}"
           class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white transition-colors hover:bg-utama-900">
            <x-icon name="plus" class="h-4 w-4" /> Buat Tagihan
        </a>
        <a href="{{ route('payments.index') }}"
           class="inline-flex items-center gap-2 rounded-kecil border border-utama-700 bg-white px-4 py-2 text-[13px] font-semibold text-utama-700 transition-colors hover:bg-utama-50">
            <x-icon name="banknotes" class="h-4 w-4" /> Catat Pembayaran
        </a>
        <a href="{{ route('verifications.index') }}"
           class="inline-flex items-center gap-2 rounded-kecil border border-utama-700 bg-white px-4 py-2 text-[13px] font-semibold text-utama-700 transition-colors hover:bg-utama-50">
            <x-icon name="check-badge" class="h-4 w-4" /> Verifikasi Transfer
            @if ($pendingCount > 0)
                {{-- Penanda titik + angka (MP9 Tugas 7) --}}
                <span class="rounded-lencana bg-utama-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pendingCount }}</span>
            @endif
        </a>
        <a href="{{ route('reports.index') }}"
           class="inline-flex items-center gap-2 rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-semibold text-netral-600 transition-colors hover:bg-netral-50">
            <x-icon name="chart-bar" class="h-4 w-4" /> Laporan
        </a>
    </div>

    {{-- Tahun Ajaran Aktif --}}
    @if ($ay)
        <p class="mb-4 text-[12px] text-netral-500">
            Tahun Ajaran Aktif: <span class="font-semibold text-netral-800">{{ $ay->label() }}</span>
        </p>
    @else
        {{-- Pesan peringatan: latar bg, garis kiri -600 (MP9 Tugas 8) --}}
        <div class="mb-4 flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
            <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
            <span>Belum ada tahun ajaran aktif.
                <a href="{{ route('academic-years.index') }}" class="font-semibold underline">Aktifkan sekarang</a>.
            </span>
        </div>
    @endif

    {{-- ===== KARTU STATISTIK ===== --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Total Tagihan"       value="Rp {{ number_format($totalInvoices,0,',','.') }}"  icon="document-text" color="netral" />
        <x-stat-card label="Total Penerimaan"    value="Rp {{ number_format($totalPaid,0,',','.') }}"      icon="banknotes"     color="sukses" />
        <x-stat-card label="Tunggakan"           value="Rp {{ number_format($arrears,0,',','.') }}"        icon="exclamation"   color="bahaya" />
        <x-stat-card label="Penerimaan"          value="{{ $collectionPct }}%"                              icon="chart-bar"     color="utama"  hint="dari total tagihan" />
        <x-stat-card label="Jumlah Siswa"        value="{{ number_format($studentCount) }}"                 icon="users"         color="netral" />
        <x-stat-card label="Belum Lunas"         value="{{ number_format($unpaidCount) }} tagihan"          icon="clock"         color="peringatan" />
        <x-stat-card label="Sudah Lunas"         value="{{ number_format($paidCount) }} tagihan"            icon="check"         color="sukses" />
        <x-stat-card label="Menunggu Verifikasi" value="{{ number_format($pendingCount) }} transfer"        icon="check-badge"   color="peringatan" />
    </div>

    {{-- ===== GRAFIK ===== --}}
    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- Penerimaan Bulanan --}}
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h2 class="mb-3 text-[14px] font-semibold text-netral-800">Grafik Penerimaan Bulanan</h2>
            @if ($monthlyIncome->isEmpty())
                <div class="flex h-52 items-center justify-center text-[13px] text-netral-400">Belum ada data penerimaan.</div>
            @else
                <div class="h-52"><canvas id="chart-income"></canvas></div>
                <div class="mt-2 flex gap-4 text-[11px] text-netral-500">
                    <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-kecil bg-utama-700"></span> Penerimaan</span>
                </div>
            @endif
        </div>

        {{-- Penerimaan vs Tunggakan --}}
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
            <h2 class="mb-3 text-[14px] font-semibold text-netral-800">Penerimaan vs Tunggakan</h2>
            @if ($monthlyArrears->isEmpty())
                <div class="flex h-52 items-center justify-center text-[13px] text-netral-400">Belum ada data.</div>
            @else
                <div class="h-52"><canvas id="chart-arrears"></canvas></div>
                <div class="mt-2 flex gap-4 text-[11px] text-netral-500">
                    <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-kecil bg-sukses"></span> Terbayar</span>
                    <span class="flex items-center gap-1"><span class="inline-block h-3 w-3 rounded-kecil bg-bahaya"></span> Tunggakan</span>
                </div>
            @endif
        </div>
    </div>

    {{-- ===== TABEL + SIDEBAR ===== --}}
    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Transaksi terbaru --}}
        <div class="lg:col-span-2 overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
            <div class="flex items-center justify-between border-b border-netral-300 px-5 py-3">
                <h2 class="text-[14px] font-semibold text-netral-800">Transaksi Terbaru</h2>
                <a href="{{ route('payments.index') }}" class="text-[12px] font-medium text-utama-700 hover:text-utama-900">Lihat semua</a>
            </div>
            @if ($recentPayments->isEmpty())
                <div class="px-5 py-10 text-center text-[13px] text-netral-400">Belum ada transaksi.</div>
            @else
                <div class="overflow-x-auto">
                    {{-- Kepala tabel: bg utama-700, teks putih — MP9 token --}}
                    <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                        <thead>
                            <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                                <th class="px-4 py-2.5 font-semibold">No. Transaksi</th>
                                <th class="px-4 py-2.5 font-semibold">Siswa</th>
                                <th class="px-4 py-2.5 font-semibold text-right">Nominal</th>
                                <th class="px-4 py-2.5 font-semibold">Metode</th>
                                <th class="px-4 py-2.5 font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentPayments as $i => $payment)
                                {{-- Baris selang-seling: netral-50 (MP9 token) --}}
                                <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                                    <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $payment->transaction_number }}</td>
                                    <td class="px-4 py-2 text-netral-800">{{ $payment->invoice->student->name ?? '-' }}</td>
                                    <td class="px-4 py-2 text-right font-medium text-netral-800">Rp {{ number_format($payment->amount,0,',','.') }}</td>
                                    <td class="px-4 py-2 text-netral-600">{{ $payment->methodLabel() }}</td>
                                    <td class="px-4 py-2"><x-status-badge :status="$payment->status" type="payment" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Menunggu Verifikasi --}}
        <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
            <div class="flex items-center justify-between border-b border-netral-300 px-5 py-3">
                <h2 class="text-[14px] font-semibold text-netral-800">Menunggu Verifikasi</h2>
                <a href="{{ route('verifications.index') }}" class="text-[12px] font-medium text-utama-700 hover:text-utama-900">Lihat</a>
            </div>
            @if ($pendingVerifications->isEmpty())
                <div class="px-5 py-10 text-center text-[13px] text-netral-400">Tidak ada pengajuan.</div>
            @else
                <ul>
                    @foreach ($pendingVerifications as $i => $payment)
                        <li class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} border-b border-netral-300 px-4 py-3 last:border-b-0"
                            style="height:auto">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-[13px] font-medium text-netral-800">{{ $payment->invoice->student->name ?? '-' }}</p>
                                    <p class="truncate text-[11px] text-netral-500">{{ $payment->transaction_number }}</p>
                                    <p class="truncate text-[11px] text-netral-400">{{ $payment->invoice->paymentType->name ?? '' }}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="text-[13px] font-semibold text-netral-800">Rp {{ number_format($payment->amount,0,',','.') }}</p>
                                    <x-status-badge status="pending" type="payment" />
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($pendingCount > count($pendingVerifications))
                    <div class="border-t border-netral-300 px-4 py-2 text-center text-[11px] text-netral-500">
                        +{{ $pendingCount - count($pendingVerifications) }} lainnya
                    </div>
                @endif
            @endif
        </div>
    </div>

    {{-- ===== Chart.js scripts ===== --}}
    <script>
    (function () {
        if (typeof Chart === 'undefined') return;

        /* Warna token E-Skul */
        const RED    = '#B5121B'; /* utama-700 */
        const GREEN  = '#166534'; /* sukses */
        const DANGER = '#991B1B'; /* bahaya */
        const GRID   = 'rgba(0,0,0,0.05)';

        const fmt = v => 'Rp ' + (v >= 1e6 ? (v/1e6).toFixed(1)+'jt' : (v/1e3).toFixed(0)+'rb');

        /* Bar chart penerimaan bulanan */
        const incomeEl = document.getElementById('chart-income');
        if (incomeEl) {
            const data = @json($monthlyIncome);
            new Chart(incomeEl, {
                type: 'bar',
                data: {
                    labels: data.map(d => d.label),
                    datasets: [{ label:'Penerimaan', data: data.map(d => d.total),
                        backgroundColor: RED, borderRadius: 4, hoverBackgroundColor: '#6B0F14' }]
                },
                options: {
                    responsive:true, maintainAspectRatio:false,
                    plugins: { legend: { display:false } },
                    scales: {
                        y: { ticks:{ callback: fmt, font:{size:11} }, grid:{color:GRID} },
                        x: { grid:{display:false}, ticks:{font:{size:11}} }
                    }
                }
            });
        }

        /* Stacked bar: penerimaan vs tunggakan */
        const arrEl = document.getElementById('chart-arrears');
        if (arrEl) {
            const data = @json($monthlyArrears);
            new Chart(arrEl, {
                type: 'bar',
                data: {
                    labels: data.map(d => d.label),
                    datasets: [
                        { label:'Terbayar',   data: data.map(d=>d.paid),    backgroundColor:GREEN,  borderRadius:4, stack:'s' },
                        { label:'Tunggakan',  data: data.map(d=>d.arrears), backgroundColor:DANGER, borderRadius:4, stack:'s' }
                    ]
                },
                options: {
                    responsive:true, maintainAspectRatio:false,
                    plugins: { legend:{ display:false } },
                    scales: {
                        y: { stacked:true, ticks:{ callback:fmt, font:{size:11} }, grid:{color:GRID} },
                        x: { stacked:true, grid:{display:false}, ticks:{font:{size:11}} }
                    }
                }
            });
        }
    })();
    </script>
</div>
