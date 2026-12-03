<div>
    {{-- Tombol kembali --}}
    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-2 text-dasar font-medium text-utama-700 hover:text-utama-500">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke Daftar Transaksi
        </a>
        <span class="inline-flex items-center rounded-lencana px-2.5 py-0.5 text-keterangan font-medium {{ $transaction->status === \App\Enums\TransactionStatus::Posted ? 'bg-sukses-bg text-sukses' : 'bg-peringatan-bg text-peringatan' }}">
            {{ $transaction->status === \App\Enums\TransactionStatus::Posted ? 'Posted' : 'Draft' }}
        </span>
    </div>

    {{-- Kartu detail --}}
    <div class="grid gap-4 lg:grid-cols-2">
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-dasar font-semibold text-netral-800">Data Transaksi</h2>
            <dl class="space-y-2.5 text-dasar">
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Nomor Bukti</dt><dd class="font-medium text-netral-800">{{ $transaction->transaction_number }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Jenis</dt><dd class="font-medium text-netral-800">{{ $transaction->typeLabel() }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Tanggal</dt><dd class="font-medium text-netral-800">{{ $transaction->transaction_date->format('d/m/Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Akun Debit</dt><dd class="font-medium text-netral-800">{{ $transaction->debitAccount?->code }} {{ $transaction->debitAccount?->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Akun Kredit</dt><dd class="font-medium text-netral-800">{{ $transaction->creditAccount?->code }} {{ $transaction->creditAccount?->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Nominal</dt><dd class="font-medium text-netral-800">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-netral-500">Dibuat oleh</dt><dd class="font-medium text-netral-800">{{ $transaction->creator?->name ?? '-' }}</dd></div>
            </dl>
            <p class="mt-4 border-t border-netral-100 pt-3 text-dasar text-netral-600">{{ $transaction->description }}</p>
        </div>

        {{-- Riwayat koreksi --}}
        <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-dasar font-semibold text-netral-800">Riwayat Koreksi</h2>
            @forelse ($transaction->corrections as $correction)
                <div class="mb-3 rounded-sedang border border-netral-200 bg-netral-50 p-3">
                    <div class="mb-1 flex items-center justify-between">
                        <span class="text-keterangan font-medium text-netral-500">
                            {{ $correction->created_at->format('d/m/Y H:i') }} — diajukan oleh {{ $correction->proposer?->name ?? '-' }}
                        </span>
                        @if ($correction->status === \App\Enums\CorrectionStatus::Diajukan)
                            <span class="inline-flex items-center rounded-lencana bg-peringatan-bg px-2.5 py-0.5 text-keterangan font-medium text-peringatan">Menunggu</span>
                        @elseif ($correction->status === \App\Enums\CorrectionStatus::Disetujui)
                            <span class="inline-flex items-center rounded-lencana bg-sukses-bg px-2.5 py-0.5 text-keterangan font-medium text-sukses">Disetujui</span>
                        @else
                            <span class="inline-flex items-center rounded-lencana bg-bahaya-bg px-2.5 py-0.5 text-keterangan font-medium text-bahaya">Ditolak</span>
                        @endif
                    </div>
                    <p class="text-dasar text-netral-700"><span class="font-medium">Alasan:</span> {{ $correction->reason }}</p>
                    @if ($correction->status === \App\Enums\CorrectionStatus::Disetujui)
                        <p class="mt-1 text-keterangan text-netral-600">
                            Jurnal pembalik: {{ $correction->reversalTransaction?->transaction_number ?? '-' }}
                            @if ($correction->replacementTransaction)
                                — jurnal pengganti: {{ $correction->replacementTransaction->transaction_number }}
                            @endif
                        </p>
                    @endif
                    @if ($correction->rejection_reason)
                        <p class="mt-1 text-keterangan text-bahaya"><span class="font-medium">Alasan penolakan:</span> {{ $correction->rejection_reason }}</p>
                    @endif
                </div>
            @empty
                <p class="text-dasar text-netral-400">Belum ada riwayat koreksi untuk transaksi ini.</p>
            @endforelse
        </div>
    </div>

    {{-- Form ajukan koreksi --}}
    <div class="mt-6 rounded-sedang border border-netral-300 bg-white p-5 shadow-sm">
        <h2 class="mb-1 text-dasar font-semibold text-netral-800">Ajukan Koreksi</h2>

        @if ($blockReason !== null)
            <div class="mt-3 flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
                <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>{{ $blockReason }}</span>
            </div>
        @else
            <p class="mb-4 text-keterangan text-netral-500">
                Koreksi disetujui Kepala Sekolah diterapkan sebagai jurnal pembalik (dan jurnal pengganti bila data diganti). Transaksi asal tidak diubah. Tanggal jurnal koreksi adalah tanggal persetujuan.
            </p>
            <form wire:submit="propose" class="space-y-4">
                <div>
                    <label class="mb-1 block text-dasar font-medium text-netral-800">Jenis Koreksi</label>
                    <select wire:model.live="correctionMode"
                            class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:max-w-xs">
                        <option value="pembatalan">Pembatalan (jurnal pembalik saja)</option>
                        <option value="penggantian">Penggantian data (pembalik + pengganti)</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-dasar font-medium text-netral-800">Alasan Koreksi <span class="text-utama-500">*</span></label>
                    <textarea wire:model="correctionReason" rows="2" placeholder="Wajib diisi — akan diperiksa Kepala Sekolah"
                              class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500"></textarea>
                    @error('reason')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                </div>

                @if ($correctionMode === 'penggantian')
                    <div class="rounded-sedang border border-netral-200 bg-netral-50 p-4">
                        <p class="mb-3 text-keterangan font-medium text-netral-600">Data pengganti</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-dasar font-medium text-netral-800">Nominal (Rp) <span class="text-utama-500">*</span></label>
                                <input wire:model="afterAmount" type="number" step="0.01" min="0"
                                       class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                                @error('amount')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-dasar font-medium text-netral-800">Akun Debit <span class="text-utama-500">*</span></label>
                                <select wire:model="afterDebitAccountId"
                                        class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                                    <option value="">Pilih akun debit</option>
                                    @foreach ($accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                                    @endforeach
                                </select>
                                @error('debit_account_id')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="mb-1 block text-dasar font-medium text-netral-800">Keterangan <span class="text-utama-500">*</span></label>
                            <textarea wire:model="afterDescription" rows="2"
                                      class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500"></textarea>
                            @error('description')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                        </div>
                        <div class="mt-4">
                            <label class="mb-1 block text-dasar font-medium text-netral-800">Akun Kredit <span class="text-utama-500">*</span></label>
                            <select wire:model="afterCreditAccountId"
                                    class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                                <option value="">Pilih akun kredit</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                                @endforeach
                            </select>
                            @error('credit_account_id')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-sedang bg-utama-500 px-4 py-2 text-dasar font-semibold text-white shadow-sm hover:bg-utama-700" wire:loading.attr="disabled">
                        <x-icon name="upload" class="h-4 w-4" /> Ajukan ke Kepala Sekolah
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>
