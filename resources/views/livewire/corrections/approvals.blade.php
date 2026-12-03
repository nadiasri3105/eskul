<div>
    <h1 class="mb-1 text-judul font-semibold text-netral-900">Persetujuan Koreksi</h1>
    <p class="mb-5 text-keterangan text-netral-500">Pengajuan koreksi transaksi dari Bendahara. Menyetujui akan mencatat jurnal pembalik (dan pengganti bila ada) dengan tanggal hari ini; menolak membuat transaksi tetap memakai data sebelumnya.</p>

    {{-- Pengajuan menunggu --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-sm">
        <div class="border-b border-netral-100 bg-netral-50 px-4 py-3">
            <h2 class="text-dasar font-semibold text-netral-800">Menunggu Persetujuan ({{ $pending->total() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-tabel">
                <thead class="bg-netral-100 text-left text-keterangan uppercase text-netral-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Transaksi</th>
                        <th class="px-4 py-3 font-medium">Diajukan</th>
                        <th class="px-4 py-3 font-medium">Data Sebelum</th>
                        <th class="px-4 py-3 font-medium">Data Sesudah</th>
                        <th class="px-4 py-3 font-medium">Alasan</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-netral-100">
                    @forelse ($pending as $correction)
                        <tr class="hover:bg-netral-50">
                            <td class="px-4 py-3">
                                <p class="font-medium text-netral-800">{{ $correction->transaction?->transaction_number }}</p>
                                <p class="text-keterangan text-netral-500">{{ $correction->transaction?->typeLabel() }} · {{ optional($correction->transaction?->transaction_date)->format('d/m/Y') }}</p>
                            </td>
                            <td class="px-4 py-3 text-keterangan text-netral-500">
                                {{ $correction->proposer?->name ?? '-' }}<br>
                                {{ $correction->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-3 text-netral-600">
                                <p class="text-keterangan">Nominal: <span class="font-medium">Rp {{ number_format((float) ($correction->data_before['amount'] ?? 0), 0, ',', '.') }}</span></p>
                                <p class="text-keterangan truncate max-w-[16rem]" title="{{ $correction->data_before['description'] ?? '' }}">{{ \Illuminate\Support\Str::limit($correction->data_before['description'] ?? '-', 60) }}</p>
                                <p class="text-keterangan text-netral-400">{{ $correction->accountNames('debit_account_id') }} → {{ $correction->accountNames('credit_account_id') }}</p>
                            </td>
                            <td class="px-4 py-3 text-netral-600">
                                @if ($correction->data_after === null)
                                    <span class="rounded-lencana bg-netral-100 px-2.5 py-0.5 text-keterangan font-medium text-netral-600">Pembatalan (pembalik saja)</span>
                                @else
                                    <p class="text-keterangan">Nominal: <span class="font-medium">Rp {{ number_format((float) $correction->data_after['amount'], 0, ',', '.') }}</span></p>
                                    <p class="text-keterangan truncate max-w-[16rem]" title="{{ $correction->data_after['description'] }}">{{ \Illuminate\Support\Str::limit($correction->data_after['description'], 60) }}</p>
                                    <p class="text-keterangan text-netral-400">
                                        {{ optional(\App\Models\ChartOfAccount::find($correction->data_after['debit_account_id']))->code }} → {{ optional(\App\Models\ChartOfAccount::find($correction->data_after['credit_account_id']))->code }}
                                    </p>
                                @endif
                            </td>
                            <td class="max-w-[14rem] px-4 py-3 text-netral-600"><p class="text-keterangan" title="{{ $correction->reason }}">{{ \Illuminate\Support\Str::limit($correction->reason, 80) }}</p></td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    <button wire:click="approve({{ $correction->id }})" class="inline-flex items-center gap-1 rounded-sedang bg-sukses px-3 py-1.5 text-keterangan font-semibold text-white hover:opacity-90" title="Setujui dan terapkan koreksi">
                                        <x-icon name="check" class="h-4 w-4" /> Setujui
                                    </button>
                                    <button wire:click="confirmReject({{ $correction->id }})" class="inline-flex items-center gap-1 rounded-sedang bg-bahaya px-3 py-1.5 text-keterangan font-semibold text-white hover:opacity-90" title="Tolak pengajuan">
                                        <x-icon name="x-mark" class="h-4 w-4" /> Tolak
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-dasar text-netral-400">Tidak ada pengajuan koreksi yang menunggu.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pending->hasPages())
            <div class="border-t border-netral-100 px-4 py-3">{{ $pending->links() }}</div>
        @endif
    </div>

    {{-- Riwayat keputusan --}}
    <div class="mt-6 overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-sm">
        <div class="border-b border-netral-100 bg-netral-50 px-4 py-3">
            <h2 class="text-dasar font-semibold text-netral-800">Riwayat Keputusan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-tabel">
                <thead class="bg-netral-100 text-left text-keterangan uppercase text-netral-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Transaksi</th>
                        <th class="px-4 py-3 font-medium">Keputusan</th>
                        <th class="px-4 py-3 font-medium">Ditinjau</th>
                        <th class="px-4 py-3 font-medium">Alasan</th>
                        <th class="px-4 py-3 font-medium">Jurnal Koreksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-netral-100">
                    @forelse ($history as $correction)
                        <tr class="hover:bg-netral-50">
                            <td class="px-4 py-3 font-medium text-netral-800">{{ $correction->transaction?->transaction_number }}</td>
                            <td class="px-4 py-3">
                                @if ($correction->status === \App\Enums\CorrectionStatus::Disetujui)
                                    <span class="inline-flex items-center rounded-lencana bg-sukses-bg px-2.5 py-0.5 text-keterangan font-medium text-sukses">Disetujui</span>
                                @else
                                    <span class="inline-flex items-center rounded-lencana bg-bahaya-bg px-2.5 py-0.5 text-keterangan font-medium text-bahaya">Ditolak</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-keterangan text-netral-500">
                                {{ $correction->reviewer?->name ?? '-' }}<br>
                                {{ optional($correction->reviewed_at)->format('d/m/Y H:i') }}
                            </td>
                            <td class="max-w-[14rem] px-4 py-3 text-keterangan text-netral-600" title="{{ $correction->rejection_reason ?? $correction->reason }}">
                                {{ \Illuminate\Support\Str::limit($correction->rejection_reason ?? $correction->reason, 80) }}
                            </td>
                            <td class="px-4 py-3 text-keterangan text-netral-600">
                                @if ($correction->reversalTransaction)
                                    Pembalik {{ $correction->reversalTransaction->transaction_number }}
                                    @if ($correction->replacementTransaction)
                                        <br>Pengganti {{ $correction->replacementTransaction->transaction_number }}
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-dasar text-netral-400">Belum ada keputusan koreksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($history->hasPages())
            <div class="border-t border-netral-100 px-4 py-3">{{ $history->links() }}</div>
        @endif
    </div>

    {{-- Modal tolak --}}
    <x-modal name="reject" title="Tolak Koreksi" size="sm">
        <p class="text-dasar text-netral-600">Transaksi akan tetap memakai data sebelumnya dan tidak ada jurnal baru. Alasan penolakan wajib diisi.</p>
        <div class="mt-4">
            <label class="mb-1 block text-dasar font-medium text-netral-800">Alasan Penolakan <span class="text-utama-500">*</span></label>
            <textarea wire:model="rejectionReason" rows="3" placeholder="Alasan penolakan"
                      class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500"></textarea>
            @error('rejectionReason')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-sedang border border-netral-300 px-4 py-2 text-dasar font-medium text-netral-700 hover:bg-netral-100">Batal</button>
            <button wire:click="reject" class="rounded-sedang bg-bahaya px-4 py-2 text-dasar font-semibold text-white hover:opacity-90">Tolak</button>
        </div>
    </x-modal>
</div>
