<div>
    {{-- ===== FORM CATAT PEMBAYARAN TUNAI ===== --}}
    <div class="mb-5 rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
        <h2 class="mb-1 text-[14px] font-semibold text-netral-800">Catat Pembayaran Tunai</h2>
        <p class="mb-4 text-[12px] text-netral-500">Cari tagihan yang belum lunas, masukkan nominal, lalu simpan.</p>

        @if (! $selectedInvoice)
            <div class="relative mb-3">
                <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input wire:model.live.debounce.300ms="invoiceSearch" type="search"
                       placeholder="Cari tagihan (no tagihan / nama siswa / NIS)..."
                       class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
            </div>
            @if (strlen($invoiceSearch) > 0)
                <div class="max-h-72 overflow-y-auto rounded-sedang border border-netral-300 shadow-menu">
                    @forelse ($invoiceOptions as $i => $inv)
                        <button type="button" wire:click="selectInvoice({{ $inv->id }})"
                                class="flex w-full items-center justify-between border-b border-netral-300 px-4 py-3 text-left last:border-b-0 hover:bg-utama-50 transition-colors {{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}">
                            <div>
                                <p class="text-[13px] font-medium text-netral-800">{{ $inv->invoice_number }} — {{ $inv->student->name }}</p>
                                <p class="text-[11px] text-netral-500">{{ $inv->paymentType->name }} · {{ $inv->period }} · Jatuh tempo {{ $inv->due_date->format('d M Y') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[13px] font-semibold text-bahaya" style="font-variant-numeric:tabular-nums">Rp {{ number_format($inv->remaining_amount,0,',','.') }}</p>
                                <x-status-badge :status="$inv->status" type="invoice" />
                            </div>
                        </button>
                    @empty
                        <div class="px-4 py-6 text-center text-[13px] text-netral-400">Tidak ada tagihan belum lunas yang cocok.</div>
                    @endforelse
                </div>
            @else
                <p class="text-[13px] text-netral-400">Ketik nama siswa atau nomor tagihan untuk mencari.</p>
            @endif
        @else
            {{-- Tagihan terpilih --}}
            <div class="rounded-sedang border border-netral-300 bg-netral-50 p-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[13px] font-semibold text-netral-800">{{ $selectedInvoice->invoice_number }} — {{ $selectedInvoice->student->name }}</p>
                        <p class="text-[12px] text-netral-500">{{ $selectedInvoice->student->nis }} · {{ $selectedInvoice->student->class?->name ?? '—' }}</p>
                        <p class="text-[12px] text-netral-500">{{ $selectedInvoice->paymentType->name }} · Periode {{ $selectedInvoice->period }}</p>
                    </div>
                    <button type="button" wire:click="clearSelection" class="text-[12px] font-medium text-netral-500 hover:text-bahaya transition-colors">Ganti tagihan</button>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-3 text-[12px]" style="font-variant-numeric:tabular-nums">
                    <div><span class="text-netral-500">Nominal: </span><span class="font-semibold">Rp {{ number_format($selectedInvoice->amount,0,',','.') }}</span></div>
                    <div><span class="text-netral-500">Terbayar: </span><span class="font-semibold text-sukses">Rp {{ number_format($selectedInvoice->paid_amount,0,',','.') }}</span></div>
                    <div><span class="text-netral-500">Sisa: </span><span class="font-semibold text-bahaya">Rp {{ number_format($selectedInvoice->remaining_amount,0,',','.') }}</span></div>
                </div>
            </div>

            <form wire:submit="recordCashPayment" class="mt-4 space-y-3">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">Nominal Pembayaran (Rp) <span class="text-bahaya">*</span></label>
                        <input wire:model="amount" type="number" min="0" step="500"
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"
                               style="font-variant-numeric:tabular-nums">
                        @error('amount')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">Catatan</label>
                        <input wire:model="notes" type="text"
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    </div>
                </div>
                <div class="flex justify-end">
                    {{-- Tombol utama: bg utama-700 (MP9) — label spesifik "Simpan Pembayaran" --}}
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-5 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:bg-netral-100 disabled:text-netral-400"
                            wire:loading.attr="disabled">
                        <svg wire:loading wire:target="recordCashPayment" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Simpan Pembayaran
                    </button>
                </div>
            </form>
        @endif
    </div>

    {{-- ===== FILTER + TABEL PEMBAYARAN ===== --}}
    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari transaksi / siswa..."
                   class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
        </div>
        <div class="flex gap-2">
            <select wire:model.live="filterMethod"
                    class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">Semua Metode</option>
                <option value="tunai">Tunai</option>
                <option value="transfer">Transfer</option>
            </select>
            <select wire:model.live="filterStatus"
                    class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">Semua Status</option>
                <option value="pending">Menunggu</option>
                <option value="verified">Terverifikasi</option>
                <option value="rejected">Ditolak</option>
            </select>
        </div>
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">No. Transaksi</th>
                        <th class="px-4 py-2.5">Siswa</th>
                        <th class="px-4 py-2.5">Jenis / Periode</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                        <th class="px-4 py-2.5">Metode</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Dokumen</th>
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
                            <td class="px-4 py-2">
                                @if ($payment->status === 'verified')
                                    <a href="{{ route('payments.receipt', $payment) }}" target="_blank"
                                       class="text-utama-700 hover:text-utama-900 transition-colors" title="Kwitansi">
                                        <x-icon name="printer" class="h-4 w-4" />
                                    </a>
                                @elseif ($payment->proof_path)
                                    <a href="{{ route('payments.proof', $payment) }}" target="_blank"
                                       class="text-netral-500 hover:text-utama-700 transition-colors" title="Bukti">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                @else
                                    <span class="text-netral-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-[13px] text-netral-400">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $payments->links() }}</div>
    </div>
</div>
