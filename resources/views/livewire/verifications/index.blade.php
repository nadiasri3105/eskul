<div>
    <div class="mb-4 flex gap-2">
        <select wire:model.live="filterStatus"
                class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:outline-none focus:border-2 focus:border-informasi">
            <option value="pending">Menunggu Verifikasi ({{ $pendingCount }})</option>
            <option value="verified">Terverifikasi</option>
            <option value="rejected">Ditolak</option>
        </select>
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
                        <th class="px-4 py-2.5">Diajukan Oleh</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Bukti</th>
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
                            <td class="px-4 py-2 text-netral-600">{{ $payment->submittedBy->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="px-4 py-2">
                                @if ($payment->proof_path)
                                    <a href="{{ route('payments.proof', $payment) }}" target="_blank"
                                       class="inline-flex items-center gap-1 text-[12px] text-utama-700 hover:text-utama-900 transition-colors">
                                        <x-icon name="eye" class="h-4 w-4" /> Lihat
                                    </a>
                                @else
                                    <span class="text-netral-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-2"><x-status-badge :status="$payment->status" type="payment" /></td>
                            <td class="px-4 py-2 text-right">
                                @if ($payment->status === 'pending')
                                    <div class="flex justify-end gap-1.5">
                                        {{-- Tombol utama: Setujui --}}
                                        <button wire:click="approve({{ $payment->id }})"
                                                wire:confirm="Verifikasi pembayaran transfer ini?"
                                                class="rounded-kecil bg-sukses px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90 transition-opacity">
                                            Setujui
                                        </button>
                                        {{-- Tombol bahaya: Tolak (MP9 token) --}}
                                        <button wire:click="openReject({{ $payment->id }})"
                                                class="rounded-kecil border border-bahaya bg-white px-2.5 py-1 text-[11px] font-semibold text-bahaya hover:bg-bahaya-bg transition-colors">
                                            Tolak
                                        </button>
                                    </div>
                                @else
                                    <span class="text-[12px] text-netral-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10 text-center text-[13px] text-netral-400">Tidak ada pembayaran dengan status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $payments->links() }}</div>
    </div>

    {{-- Dialog tolak (MP9: tindakan berbahaya — ikon peringatan, tombol bahaya, fokus awal Batal) --}}
    <x-modal name="reject" title="Tolak Pembayaran Transfer" size="md">
        <form wire:submit="reject" class="space-y-4">
            {{-- Pesan peringatan (MP9 Tugas 8: pesan menyebut nilai dan akibat) --}}
            <div class="flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
                <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>Pembayaran yang ditolak tidak akan tercatat sebagai penerimaan. Wali akan melihat alasan penolakan ini.</span>
            </div>
            <div>
                <label class="mb-1 block text-[13px] font-medium text-netral-800">
                    Alasan Penolakan <span class="text-bahaya">*</span>
                </label>
                <textarea wire:model="rejectionReason" rows="4"
                          class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"
                          placeholder="contoh: Nominal transfer tidak sesuai tagihan. Mohon transfer ulang sesuai sisa tagihan."></textarea>
                @error('rejectionReason')
                    <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                        <x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}
                    </p>
                @enderror
            </div>
            <div class="flex justify-end gap-2">
                {{-- Tombol sekunder: Batal (fokus awal per MP9) --}}
                <button type="button" @click="open = false"
                        class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
                    Batal
                </button>
                {{-- Tombol bahaya: latar bahaya-600 pada dialog (MP9 Tugas 8) --}}
                <button type="submit"
                        class="rounded-kecil bg-bahaya px-4 py-2 text-[13px] font-semibold text-white hover:opacity-90 transition-opacity">
                    Tolak Pembayaran
                </button>
            </div>
        </form>
    </x-modal>
</div>
