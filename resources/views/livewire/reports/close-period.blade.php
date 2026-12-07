<div>
    <h2 class="mb-4 text-[16px] font-semibold text-netral-900">Tutup Buku</h2>

    {{-- Pilih periode --}}
    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">Tahun Ajaran</label>
            <select wire:model.live="academicYearId"
                    class="block w-full rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                <option value="">— Pilih —</option>
                @foreach ($academicYears as $ay)
                    <option value="{{ $ay->id }}">{{ $ay->name }} ({{ $ay->semester }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">Bulan</label>
            <input wire:model.live="month" type="month"
                   class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
        </div>
    </div>

    @if ($academicYearId && $month)
        {{-- Status periode --}}
        @if ($existingClosing)
            <div class="mb-4 rounded-sedang border-l-4 border-sukses bg-sukses-bg px-4 py-3 text-[13px] text-sukses">
                <p class="font-semibold">Periode ini sudah ditutup</p>
                <p class="mt-0.5">Ditutup oleh <strong>{{ $existingClosing->closedBy?->name }}</strong> pada {{ $existingClosing->closed_at->format('d M Y H:i') }}</p>
                @if ($existingClosing->notes)
                    <p class="mt-0.5 text-[12px]">Catatan: {{ $existingClosing->notes }}</p>
                @endif
            </div>
        @else
            {{-- Ringkasan periode --}}
            <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-sedang border border-netral-300 bg-white p-3 text-center shadow-menu">
                    <p class="text-[11px] text-netral-500">Transaksi Diposting</p>
                    <p class="text-[18px] font-semibold text-netral-800">{{ number_format($totalPosted) }}</p>
                </div>
                <div class="rounded-sedang border border-netral-300 bg-white p-3 text-center shadow-menu">
                    <p class="text-[11px] text-netral-500">Total Debit</p>
                    <p class="text-[14px] font-semibold text-netral-800">Rp {{ number_format((float)$grandDebit, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-sedang border border-netral-300 bg-white p-3 text-center shadow-menu">
                    <p class="text-[11px] text-netral-500">Total Kredit</p>
                    <p class="text-[14px] font-semibold text-netral-800">Rp {{ number_format((float)$grandCredit, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-sedang border border-netral-300 bg-white p-3 text-center shadow-menu {{ $draftCount > 0 ? 'border-bahaya bg-bahaya-bg' : '' }}">
                    <p class="text-[11px] text-netral-500">Draft Tersisa</p>
                    <p class="text-[18px] font-semibold {{ $draftCount > 0 ? 'text-bahaya' : 'text-sukses' }}">{{ number_format($draftCount) }}</p>
                </div>
            </div>

            {{-- Validasi errors --}}
            @if (! empty($validationErrors))
                <div class="mb-4 rounded-sedang border-l-4 border-bahaya bg-bahaya-bg px-4 py-3 text-[13px] text-bahaya">
                    <p class="mb-1 font-semibold">Periode ini belum dapat ditutup:</p>
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($validationErrors as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="mb-4 rounded-sedang border-l-4 border-sukses bg-sukses-bg px-4 py-3 text-[13px] text-sukses">
                    Semua validasi lolos. Periode ini siap ditutup.
                </div>
            @endif

            {{-- Catatan opsional --}}
            <div class="mb-4">
                <label class="mb-1 block text-[13px] font-medium text-netral-800">Catatan (opsional)</label>
                <input wire:model="notes" type="text" placeholder="mis. Penutupan rutin akhir bulan"
                       class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
            </div>

            {{-- Tombol Tutup Buku --}}
            <button
                @if (! $canClose) disabled @endif
                wire:click="$dispatch('open-modal', { name: 'confirm-close' })"
                class="inline-flex items-center gap-2 rounded-kecil px-5 py-2.5 text-[13px] font-semibold transition-colors
                       {{ $canClose ? 'bg-utama-700 text-white hover:bg-utama-900 cursor-pointer' : 'bg-netral-200 text-netral-400 cursor-not-allowed' }}">
                <x-icon name="lock-closed" class="h-4 w-4" />
                Tutup Buku Periode {{ $month }}
            </button>
        @endif
    @endif

    {{-- Modal konfirmasi --}}
    <x-modal name="confirm-close" title="Konfirmasi Tutup Buku" size="sm">
        <p class="text-[13px] text-netral-700">
            Anda akan menutup buku untuk periode <strong>{{ $month }}</strong>. Setelah ditutup, transaksi pada periode ini tidak dapat diubah secara langsung.
        </p>
        <p class="mt-2 text-[12px] text-peringatan">Tindakan ini tidak dapat dibatalkan langsung. Lanjutkan?</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false"
                    class="rounded-kecil border border-netral-300 px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-50">Batal</button>
            <button wire:click="close" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 disabled:opacity-50">
                <svg wire:loading wire:target="close" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
                Ya, Tutup Buku
            </button>
        </div>
    </x-modal>
</div>
