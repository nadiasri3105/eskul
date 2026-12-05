<div>
    <div class="mb-4 relative w-full sm:max-w-md">
        <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari transaksi / nama anak..."
               class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">No. Transaksi</th>
                        <th class="px-4 py-2.5">Anak</th>
                        <th class="px-4 py-2.5">Jenis / Periode</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                        <th class="px-4 py-2.5">Metode</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $i => $payment)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                            <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $payment->transaction_number }}</td>
                            <td class="px-4 py-2 text-netral-800">{{ $payment->invoice->student->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $payment->invoice->paymentType->name ?? '—' }}
                                <div class="text-[11px] text-netral-400">{{ $payment->invoice->period }}</div>
                            </td>
                            <td class="px-4 py-2 text-right font-medium text-netral-800">Rp {{ number_format($payment->amount,0,',','.') }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $payment->methodLabel() }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="px-4 py-2"><x-status-badge :status="$payment->status" type="payment" /></td>
                            <td class="px-4 py-2 text-right">
                                <div class="flex justify-end items-center gap-1">
                                    @if ($payment->proof_path)
                                        {{-- Preview bukti (inline) --}}
                                        <a href="{{ route('payments.proof', $payment) }}" target="_blank"
                                           class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                           title="Lihat bukti pembayaran">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    @endif
                                    @if ($payment->status === 'verified')
                                        {{-- Unduh PDF kwitansi --}}
                                        <a href="{{ route('payments.receipt.pdf', $payment) }}"
                                           class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                           title="Unduh kwitansi PDF">
                                            <x-icon name="document-arrow-down" class="h-4 w-4" />
                                        </a>
                                        {{-- Cetak kwitansi (halaman print) --}}
                                        <a href="{{ route('payments.receipt', $payment) }}" target="_blank"
                                           class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors"
                                           title="Cetak kwitansi">
                                            <x-icon name="printer" class="h-4 w-4" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada riwayat pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $payments->links() }}</div>
    </div>
</div>
