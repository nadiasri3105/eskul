<div>
    <div class="mb-6">
        <h2 class="text-lg font-semibold text-slate-800">Selamat datang, {{ auth()->user()->name }}</h2>
        <p class="text-sm text-slate-500">Ringkasan keuangan SPP putra/putri Anda.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total Tagihan" value="Rp {{ number_format($totalInvoices, 0, ',', '.') }}" icon="document-text" color="navy" />
        <x-stat-card label="Total Terbayar" value="Rp {{ number_format($totalPaid, 0, ',', '.') }}" icon="banknotes" color="green" />
        <x-stat-card label="Tunggakan" value="Rp {{ number_format($arrears, 0, ',', '.') }}" icon="exclamation" color="red" />
        <x-stat-card label="Tagihan Belum Lunas" value="{{ number_format($unpaidCount) }}" icon="clock" color="amber" />
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- My children --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-800">Data Anak</h3>
            </div>
            @if ($students->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-slate-400">Belum ada siswa terhubung dengan akun Anda.</div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($students as $student)
                        <li class="flex items-center justify-between px-5 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $student->name }}</p>
                                <p class="text-xs text-slate-500">NIS {{ $student->nis }} · {{ $student->class?->name ?? 'Belum ada kelas' }}</p>
                            </div>
                            <x-status-badge :status="$student->status" type="student" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Due soon / unpaid --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-800">Tagihan Jatuh Tempo</h3>
                <a href="{{ route('wali.invoices') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Lihat semua</a>
            </div>
            @if ($dueSoon->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada tagihan jatuh tempo.</div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($dueSoon as $invoice)
                        <li class="flex items-center justify-between px-5 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $invoice->paymentType->name }} — {{ $invoice->period }}</p>
                                <p class="text-xs text-slate-500">Jatuh tempo: {{ $invoice->due_date->format('d M Y') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-slate-800">@rupiah($invoice->remaining_amount)</p>
                                <x-status-badge :status="$invoice->status" type="invoice" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Pending transfers --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-800">Pengajuan Transfer Menunggu</h3>
            </div>
            @if ($pendingTransfers->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada pengajuan menunggu.</div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($pendingTransfers as $payment)
                        <li class="flex items-center justify-between px-5 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $payment->invoice->paymentType->name ?? '' }} — {{ $payment->invoice->period }}</p>
                                <p class="text-xs text-slate-500">{{ $payment->transaction_number }}</p>
                            </div>
                            <span class="text-sm font-semibold text-slate-800">@rupiah($payment->amount)</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        {{-- Recent payments --}}
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-800">Riwayat Pembayaran</h3>
                <a href="{{ route('wali.history') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">Lihat semua</a>
            </div>
            @if ($recentPayments->isEmpty())
                <div class="px-5 py-10 text-center text-sm text-slate-400">Belum ada riwayat pembayaran.</div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentPayments as $payment)
                        <li class="flex items-center justify-between px-5 py-3">
                            <div>
                                <p class="text-sm font-medium text-slate-800">{{ $payment->invoice->paymentType->name ?? '' }} — {{ $payment->invoice->period }}</p>
                                <p class="text-xs text-slate-500">{{ $payment->payment_date->format('d M Y') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-slate-800">@rupiah($payment->amount)</p>
                                <x-status-badge :status="$payment->status" type="payment" />
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
