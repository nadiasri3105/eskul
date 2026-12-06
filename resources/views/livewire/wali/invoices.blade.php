<div>
    {{-- Filter --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari tagihan / nama anak..."
                   class="w-full rounded-kecil border border-netral-500 pl-9 pr-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
        </div>
        <select wire:model.live="filterStatus"
                class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
            <option value="">Semua Status</option>
            <option value="unpaid">Belum Bayar</option>
            <option value="partial">Sebagian</option>
            <option value="paid">Lunas</option>
            <option value="overdue">Jatuh Tempo</option>
        </select>
    </div>

    {{-- Panel tagihan terpilih + tombol bayar --}}
    @if (count($selectedIds) > 0)
        <div class="mb-4 flex flex-col gap-3 rounded-sedang border border-informasi bg-informasi-bg px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-[13px] text-informasi">
                <span class="font-semibold">{{ count($selectedIds) }} tagihan dipilih</span> —
                Total sisa: <span class="font-mono font-semibold">Rp {{ number_format($selectedTotal, 0, ',', '.') }}</span>
            </div>
            <div class="flex flex-wrap gap-2">
                <button wire:click="openPayModal('transfer')"
                        class="inline-flex items-center gap-1.5 rounded-kecil bg-utama-700 px-3 py-1.5 text-[12px] font-semibold text-white hover:bg-utama-900 transition-colors">
                    <x-icon name="banknotes" class="h-3.5 w-3.5" /> Transfer
                </button>
                <button wire:click="openPayModal('qris')"
                        class="inline-flex items-center gap-1.5 rounded-kecil border border-utama-700 bg-white px-3 py-1.5 text-[12px] font-semibold text-utama-700 hover:bg-utama-50 transition-colors">
                    <x-icon name="qrcode" class="h-3.5 w-3.5" /> QRIS
                </button>
                <button wire:click="$set('selectedIds', [])"
                        class="text-[12px] text-netral-500 hover:text-bahaya transition-colors">
                    Batal
                </button>
            </div>
        </div>
    @endif

    {{-- Tabel tagihan --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]" style="font-variant-numeric:tabular-nums">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-3 py-2.5">
                            <span class="sr-only">Pilih</span>
                        </th>
                        <th class="px-4 py-2.5">No. Tagihan</th>
                        <th class="px-4 py-2.5">Anak</th>
                        <th class="px-4 py-2.5">Jenis / Periode</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                        <th class="px-4 py-2.5 text-right">Sisa</th>
                        <th class="px-4 py-2.5">Jatuh Tempo</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoices as $i => $invoice)
                        @php $canPay = ! $invoice->isPaid(); @endphp
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:34px">
                            <td class="px-3 py-2 text-center">
                                @if ($canPay)
                                    <input type="checkbox"
                                           wire:model="selectedIds"
                                           value="{{ $invoice->id }}"
                                           class="rounded-kecil border-netral-500 text-utama-700 focus:ring-informasi">
                                @endif
                            </td>
                            <td class="px-4 py-2 font-mono text-[12px] text-netral-600">{{ $invoice->invoice_number }}</td>
                            <td class="px-4 py-2 text-netral-800">{{ $invoice->student->name }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $invoice->paymentType->name }}<div class="text-[11px] text-netral-400">{{ $invoice->period }}</div></td>
                            <td class="px-4 py-2 text-right text-netral-800">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right font-medium {{ $canPay ? 'text-bahaya' : 'text-netral-400' }}">Rp {{ number_format($invoice->remaining_amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $invoice->due_date->format('d M Y') }}</td>
                            <td class="px-4 py-2"><x-status-badge :status="$invoice->status" type="invoice" /></td>
                            <td class="px-4 py-2 text-right">
                                <div class="flex justify-end items-center gap-1">
                                    <a href="{{ route('wali.invoices.show', $invoice) }}"
                                       class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700 transition-colors inline-flex"
                                       title="Lihat"><x-icon name="eye" class="h-4 w-4" /></a>
                                    @if ($canPay)
                                        <button wire:click="openPayForInvoice({{ $invoice->id }}, 'transfer')"
                                                class="rounded-kecil px-2 py-1 text-[11px] font-semibold bg-utama-700 text-white hover:bg-utama-900 transition-colors"
                                                title="Bayar Transfer">Transfer</button>
                                        <button wire:click="openPayForInvoice({{ $invoice->id }}, 'qris')"
                                                class="rounded-kecil px-2 py-1 text-[11px] font-semibold border border-utama-700 text-utama-700 hover:bg-utama-50 transition-colors"
                                                title="Bayar QRIS">QRIS</button>
                                    @elseif ($invoice->isPaid())
                                        <span class="text-[11px] text-sukses font-medium">Lunas</span>
                                    @else
                                        <span class="text-[11px] text-peringatan font-medium">Menunggu verif.</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10 text-center text-[13px] text-netral-400">Tidak ada tagihan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $invoices->links() }}</div>
    </div>

    {{-- Modal Pembayaran Transfer --}}
    @if ($showPayModal && $payMethod === 'transfer')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-netral-900/60 px-4"
             x-data x-on:keydown.escape.window="$wire.closePayModal()">
            <div class="w-full max-w-md rounded-sedang bg-white p-6 shadow-menu">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-[16px] font-semibold text-netral-800">Pembayaran Transfer</h2>
                    <button wire:click="closePayModal" class="text-netral-400 hover:text-netral-700"><x-icon name="x-mark" class="h-5 w-5" /></button>
                </div>

                {{-- Info rekening --}}
                <div class="mb-4 rounded-sedang border border-netral-300 bg-netral-50 p-3 text-[13px]">
                    <div class="mb-1 font-semibold text-netral-700">Transfer ke rekening berikut:</div>
                    <div class="text-netral-800">Bank: <span class="font-medium">{{ $bankName }}</span></div>
                    <div class="text-netral-800">No. Rekening: <span class="font-mono font-semibold text-utama-700">{{ $bankAccount }}</span></div>
                    <div class="text-netral-800">Atas Nama: <span class="font-medium">{{ $bankHolder }}</span></div>
                    <div class="mt-2 text-[14px] font-bold text-bahaya">Total: Rp {{ number_format($selectedTotal, 0, ',', '.') }}</div>
                </div>

                <form wire:submit="submitPayment" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">
                            Bukti Transfer <span class="text-bahaya">*</span>
                        </label>
                        <input wire:model="proof" type="file" accept=".jpg,.jpeg,.png,.pdf"
                               class="block w-full text-[13px] text-netral-700 file:mr-4 file:rounded-kecil file:border-0 file:bg-utama-50 file:px-3 file:py-1.5 file:text-[12px] file:font-semibold file:text-utama-700 hover:file:bg-utama-100">
                        <p class="mt-1 text-[11px] text-netral-400">JPG/PNG/PDF, maks. 2 MB.</p>
                        @error('proof')<p class="mt-1 text-[12px] text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">Catatan (opsional)</label>
                        <input wire:model="notes" type="text" placeholder="mis. Transfer dari BCA"
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closePayModal"
                                class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 disabled:opacity-50">
                            <svg wire:loading wire:target="submitPayment" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Kirim Bukti
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Pembayaran QRIS --}}
    @if ($showPayModal && $payMethod === 'qris')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-netral-900/60 px-4"
             x-data x-on:keydown.escape.window="$wire.closePayModal()">
            <div class="w-full max-w-md rounded-sedang bg-white p-6 shadow-menu">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-[16px] font-semibold text-netral-800">Pembayaran QRIS</h2>
                    <button wire:click="closePayModal" class="text-netral-400 hover:text-netral-700"><x-icon name="x-mark" class="h-5 w-5" /></button>
                </div>

                <div class="mb-4 text-center">
                    @if ($qrisPath)
                        <img src="{{ route('admin.qris.preview') }}" alt="QRIS Sekolah"
                             class="mx-auto h-48 w-48 rounded-sedang border border-netral-300 object-contain p-2 shadow-sm">
                    @else
                        <div class="mx-auto flex h-48 w-48 items-center justify-center rounded-sedang border border-netral-300 bg-netral-100 text-[12px] text-netral-400">
                            QRIS belum dikonfigurasi
                        </div>
                    @endif
                    <div class="mt-2 text-[14px] font-bold text-bahaya">Total: Rp {{ number_format($selectedTotal, 0, ',', '.') }}</div>
                    <p class="mt-1 text-[11px] text-netral-400">Scan QRIS di atas, lalu unggah bukti pembayaran.</p>
                    <p class="text-[11px] text-peringatan">QRIS ini diverifikasi manual oleh Bendahara, bukan otomatis.</p>
                </div>

                <form wire:submit="submitPayment" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">
                            Bukti Pembayaran QRIS <span class="text-bahaya">*</span>
                        </label>
                        <input wire:model="proof" type="file" accept=".jpg,.jpeg,.png,.pdf"
                               class="block w-full text-[13px] text-netral-700 file:mr-4 file:rounded-kecil file:border-0 file:bg-utama-50 file:px-3 file:py-1.5 file:text-[12px] file:font-semibold file:text-utama-700 hover:file:bg-utama-100">
                        <p class="mt-1 text-[11px] text-netral-400">JPG/PNG/PDF, maks. 2 MB.</p>
                        @error('proof')<p class="mt-1 text-[12px] text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium text-netral-800">Catatan (opsional)</label>
                        <input wire:model="notes" type="text"
                               class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closePayModal"
                                class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 disabled:opacity-50">
                            <svg wire:loading wire:target="submitPayment" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            Kirim Bukti
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
