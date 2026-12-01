<div>
    <div class="mb-4">
        <a href="{{ route('wali.invoices') }}"
           class="inline-flex items-center gap-1 text-[13px] font-medium text-netral-500 hover:text-utama-700 transition-colors">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke daftar tagihan
        </a>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {{-- Detail tagihan --}}
        <div class="lg:col-span-2 space-y-5">
            <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
                <div class="flex flex-col gap-2 border-b border-netral-300 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-[16px] font-bold text-netral-900">Tagihan {{ $invoice->invoice_number }}</h2>
                        <p class="text-[12px] text-netral-500">{{ $invoice->paymentType->name }} · Periode {{ $invoice->period }}</p>
                    </div>
                    <x-status-badge :status="$invoice->status" type="invoice" />
                </div>
                <div class="grid grid-cols-2 gap-4 px-5 py-4 sm:grid-cols-4" style="font-variant-numeric:tabular-nums">
                    <div>
                        <p class="text-[11px] text-netral-500">Nominal</p>
                        <p class="mt-1 text-[18px] font-bold text-netral-900">Rp {{ number_format($invoice->amount,0,',','.') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-netral-500">Terbayar</p>
                        <p class="mt-1 text-[18px] font-bold text-sukses">Rp {{ number_format($invoice->paid_amount,0,',','.') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-netral-500">Sisa</p>
                        <p class="mt-1 text-[18px] font-bold text-bahaya">Rp {{ number_format($invoice->remaining_amount,0,',','.') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] text-netral-500">Jatuh Tempo</p>
                        <p class="mt-1 text-[13px] font-semibold text-netral-800">{{ $invoice->due_date->format('d M Y') }}</p>
                    </div>
                </div>
            </div>

            {{-- Riwayat pembayaran --}}
            <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
                <div class="border-b border-netral-300 px-5 py-3">
                    <h3 class="text-[14px] font-semibold text-netral-800">Riwayat Pembayaran</h3>
                </div>
                @if ($invoice->payments->isEmpty())
                    <div class="px-5 py-10 text-center text-[13px] text-netral-400">Belum ada pembayaran untuk tagihan ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                            <thead>
                                <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                                    <th class="px-4 py-2.5">No. Transaksi</th>
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Metode</th>
                                    <th class="px-4 py-2.5 text-right">Nominal</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->payments as $i => $payment)
                                    <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}" style="height:34px">
                                        <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $payment->transaction_number }}</td>
                                        <td class="px-4 py-2 text-netral-600">{{ $payment->payment_date->format('d M Y') }}</td>
                                        <td class="px-4 py-2 text-netral-600">{{ $payment->methodLabel() }}</td>
                                        <td class="px-4 py-2 text-right font-medium text-netral-800">Rp {{ number_format($payment->amount,0,',','.') }}</td>
                                        <td class="px-4 py-2"><x-status-badge :status="$payment->status" type="payment" /></td>
                                        <td class="px-4 py-2 text-[12px] text-netral-500">
                                            @if ($payment->status === 'rejected')
                                                @php $v = $payment->verifications->where('status','rejected')->first(); @endphp
                                                <span class="text-bahaya">{{ $v?->rejection_reason }}</span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Sidebar info --}}
        <div class="space-y-4">
            <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
                <h3 class="mb-3 text-[14px] font-semibold text-netral-800">Data Anak</h3>
                <dl class="space-y-2 text-[13px]">
                    <div class="flex justify-between gap-2"><dt class="text-netral-500">Nama</dt><dd class="font-medium text-netral-800">{{ $invoice->student->name }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-netral-500">NIS</dt><dd class="font-mono text-netral-800">{{ $invoice->student->nis }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-netral-500">Kelas</dt><dd class="text-netral-800">{{ $invoice->student->class?->name ?? '—' }}</dd></div>
                </dl>
            </div>

            @if (! $invoice->isPaid())
                {{-- Tombol utama: bg utama-700, hover utama-900 (MP9) --}}
                <a href="{{ route('wali.payments') }}"
                   class="flex items-center justify-center gap-2 rounded-kecil bg-utama-700 px-4 py-2.5 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
                    <x-icon name="upload" class="h-4 w-4" /> Ajukan Pembayaran Transfer
                </a>
                <p class="text-[11px] text-netral-400">Pembayaran tunai hanya dapat dicatat oleh bendahara.</p>
            @else
                <div class="flex items-start gap-2 rounded-sedang border-l-4 border-sukses bg-sukses-bg px-4 py-3 text-[13px] text-sukses">
                    <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
                    <span>Tagihan sudah lunas. Terima kasih.</span>
                </div>
            @endif
        </div>
    </div>
</div>
