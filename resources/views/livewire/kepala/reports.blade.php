<div>
    @if ($openPeriodId === null)
        {{-- ===== DAFTAR TUTUP BUKU ===== --}}
        <h2 class="mb-4 text-[16px] font-semibold text-netral-900">Laporan Tutup Buku</h2>

        @if ($closings->isEmpty())
            <div class="rounded-sedang border border-netral-300 bg-netral-50 px-6 py-10 text-center shadow-menu">
                <x-icon name="document-text" class="mx-auto mb-3 h-10 w-10 text-netral-300" />
                <p class="text-[14px] font-medium text-netral-600">Belum ada laporan tutup buku</p>
                <p class="mt-1 text-[12px] text-netral-400">Bendahara belum menutup periode manapun.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                            <th class="px-4 py-2.5">Periode</th>
                            <th class="px-4 py-2.5">Tahun Ajaran</th>
                            <th class="px-4 py-2.5">Ditutup Oleh</th>
                            <th class="px-4 py-2.5">Waktu Tutup</th>
                            <th class="px-4 py-2.5">Catatan</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($closings as $i => $closing)
                            <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors">
                                <td class="px-4 py-2 font-semibold text-netral-800">{{ $closing->month }}</td>
                                <td class="px-4 py-2 text-netral-700">{{ $closing->academicYear?->name }}</td>
                                <td class="px-4 py-2 text-netral-700">{{ $closing->closedBy?->name }}</td>
                                <td class="px-4 py-2 text-netral-600 text-[12px]">{{ $closing->closed_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2 text-netral-500 text-[12px]">{{ $closing->notes ?? '—' }}</td>
                                <td class="px-4 py-2 text-right">
                                    <div class="flex justify-end gap-1">
                                        <button wire:click="openPeriod({{ $closing->id }})"
                                                class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                                title="Lihat laporan">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </button>
                                        <a href="{{ route('reports.financial.pdf', ['ay' => $closing->academic_year_id, 'month' => $closing->month]) }}"
                                           class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                           title="Unduh PDF" target="_blank">
                                            <x-icon name="document-arrow-down" class="h-4 w-4" />
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="border-t border-netral-300 px-4 py-3">{{ $closings->links() }}</div>
            </div>
        @endif

    @else
        {{-- ===== DETAIL LAPORAN PERIODE ===== --}}
        <div class="mb-4 flex items-center gap-3">
            <button wire:click="backToList"
                    class="inline-flex items-center gap-1 text-[13px] font-medium text-netral-500 hover:text-utama-700 transition-colors">
                <x-icon name="arrow-left" class="h-4 w-4" /> Kembali
            </button>
            <h2 class="text-[16px] font-semibold text-netral-900">Laporan Periode {{ $filterMonth }}</h2>
        </div>

        @if ($detailClosing)
            <div class="mb-4 rounded-sedang border-l-4 border-sukses bg-sukses-bg px-4 py-3 text-[13px] text-sukses">
                Ditutup oleh <strong>{{ $detailClosing->closedBy?->name }}</strong> pada {{ $detailClosing->closed_at->format('d M Y H:i') }}
                @if ($detailClosing->notes) · {{ $detailClosing->notes }} @endif
            </div>
        @endif

        {{-- Kartu ringkasan --}}
        <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-stat-card label="Total Tagihan"    value="Rp {{ number_format($totalInvoices, 0, ',', '.') }}"  icon="document-text" color="netral" />
            <x-stat-card label="Total Penerimaan" value="Rp {{ number_format($totalPaid, 0, ',', '.') }}"       icon="banknotes"     color="sukses" />
            <x-stat-card label="Total Sisa"       value="Rp {{ number_format($totalRemaining, 0, ',', '.') }}"  icon="exclamation"   color="bahaya" />
            <x-stat-card label="Jumlah Tagihan"   value="{{ number_format($count) }}"                            icon="document"      color="netral" />
        </div>

        {{-- Tabel tagihan periode --}}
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
                            <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors">
                                <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $invoice->invoice_number }}</td>
                                <td class="px-4 py-2 text-netral-800">{{ $invoice->student->name }}</td>
                                <td class="px-4 py-2 text-netral-600">{{ $invoice->paymentType->name }} · {{ $invoice->period }}</td>
                                <td class="px-4 py-2 text-right text-netral-800">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-sukses">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right text-bahaya">Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-2"><x-status-badge :status="$invoice->status" type="invoice" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-[13px] text-netral-400">Tidak ada data tagihan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-netral-300 px-4 py-3">{{ $invoices->links() }}</div>
        </div>
    @endif
</div>
