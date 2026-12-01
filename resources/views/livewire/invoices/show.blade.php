<div>
    <div class="mb-4">
        <a href="{{ route('invoices.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-slate-500 hover:text-brand-600">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke daftar tagihan
        </a>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Invoice info --}}
        <div class="lg:col-span-2 space-y-6">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-200 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-800">Tagihan {{ $invoice->invoice_number }}</h2>
                        <p class="text-sm text-slate-500">{{ $invoice->paymentType->name }} · Periode {{ $invoice->period }}</p>
                    </div>
                    <x-status-badge :status="$invoice->status" type="invoice" />
                </div>
                <div class="grid grid-cols-2 gap-4 px-6 py-5 text-sm sm:grid-cols-4">
                    <div>
                        <p class="text-slate-400">Nominal</p>
                        <p class="mt-1 text-lg font-bold text-slate-800">@rupiah($invoice->amount)</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Terbayar</p>
                        <p class="mt-1 text-lg font-bold text-green-600">@rupiah($invoice->paid_amount)</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Sisa</p>
                        <p class="mt-1 text-lg font-bold text-red-600">@rupiah($invoice->remaining_amount)</p>
                    </div>
                    <div>
                        <p class="text-slate-400">Jatuh Tempo</p>
                        <p class="mt-1 font-medium text-slate-700">{{ $invoice->due_date->format('d M Y') }}</p>
                    </div>
                </div>
                @if ($invoice->notes)
                    <div class="border-t border-slate-100 px-6 py-3 text-sm text-slate-600">
                        <span class="font-medium text-slate-500">Catatan:</span> {{ $invoice->notes }}
                    </div>
                @endif
            </div>

            {{-- Payments --}}
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-6 py-4">
                    <h3 class="font-semibold text-slate-800">Riwayat Pembayaran</h3>
                </div>
                @if ($invoice->payments->isEmpty())
                    <div class="px-6 py-10 text-center text-sm text-slate-400">Belum ada pembayaran untuk tagihan ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-5 py-3 font-medium">No. Transaksi</th>
                                    <th class="px-5 py-3 font-medium">Tanggal</th>
                                    <th class="px-5 py-3 font-medium">Metode</th>
                                    <th class="px-5 py-3 font-medium">Nominal</th>
                                    <th class="px-5 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($invoice->payments as $payment)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $payment->transaction_number }}</td>
                                        <td class="px-5 py-3 text-slate-600">{{ $payment->payment_date->format('d M Y') }}</td>
                                        <td class="px-5 py-3 text-slate-600">{{ $payment->methodLabel() }}</td>
                                        <td class="px-5 py-3 font-medium text-slate-800">@rupiah($payment->amount)</td>
                                        <td class="px-5 py-3"><x-status-badge :status="$payment->status" type="payment" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Student sidebar --}}
        <div class="space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 font-semibold text-slate-800">Data Siswa</h3>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-400">Nama</dt><dd class="font-medium text-slate-700">{{ $invoice->student->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">NIS</dt><dd class="text-slate-700">{{ $invoice->student->nis }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">Kelas</dt><dd class="text-slate-700">{{ $invoice->student->class?->name ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-400">Tahun Ajaran</dt><dd class="text-slate-700">{{ $invoice->academicYear?->name }}</dd></div>
                </dl>
            </div>

            @if (auth()->user()->isBendahara())
                @if (! $invoice->isPaid())
                    <a href="{{ route('payments.index', ['invoice' => $invoice->id]) }}" class="block rounded-lg bg-brand-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-brand-700">
                        <x-icon name="banknotes" class="mr-1 inline h-4 w-4" /> Catat Pembayaran Tunai
                    </a>
                @else
                    <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">Tagihan sudah lunas.</div>
                @endif
            @endif
        </div>
    </div>
</div>
