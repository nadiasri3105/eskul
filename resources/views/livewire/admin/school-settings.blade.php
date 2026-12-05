<div>
    <div class="max-w-2xl rounded-sedang border border-netral-300 bg-white p-6 shadow-menu">
        <form wire:submit="save" class="space-y-5">

            <div class="border-b border-netral-200 pb-4">
                <h2 class="text-[15px] font-semibold text-netral-800">Rekening Bank Sekolah</h2>
                <p class="mt-1 text-[12px] text-netral-500">Data ini ditampilkan pada pop-up pembayaran transfer Orang Tua/Wali.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">
                        Nama Bank <span class="text-bahaya">*</span>
                    </label>
                    <input wire:model="bankName" type="text" placeholder="mis. Bank BRI"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('bankName')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">
                        Nomor Rekening <span class="text-bahaya">*</span>
                    </label>
                    <input wire:model="bankAccount" type="text" placeholder="mis. 1234567890"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] font-mono focus:border-2 focus:border-informasi focus:outline-none">
                    @error('bankAccount')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-[13px] font-medium text-netral-800">
                        Atas Nama <span class="text-bahaya">*</span>
                    </label>
                    <input wire:model="bankHolder" type="text" placeholder="mis. SMA Pasundan 4 Bandung"
                           class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
                    @error('bankHolder')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="border-b border-netral-200 pb-1 pt-3">
                <h2 class="text-[15px] font-semibold text-netral-800">QRIS Sekolah</h2>
                <p class="mt-1 text-[12px] text-netral-500">Gambar QRIS statis sekolah. Verifikasi dilakukan manual oleh Bendahara lewat bukti.</p>
            </div>

            {{-- Pratinjau QRIS yang tersimpan --}}
            @if ($qrisPath)
                <div class="mb-3">
                    <p class="mb-2 text-[12px] font-medium text-netral-700">QRIS saat ini:</p>
                    <img src="{{ route('admin.qris.preview') }}" alt="QRIS Sekolah"
                         class="h-40 w-40 rounded-sedang border border-netral-300 object-contain p-1 shadow-sm">
                </div>
            @endif

            <div>
                <label class="mb-1 block text-[13px] font-medium text-netral-800">
                    Unggah Gambar QRIS {{ $qrisPath ? '(kosongkan untuk tidak mengubah)' : '' }}
                </label>
                <input wire:model="qrisImage" type="file" accept="image/png,image/jpeg"
                       class="block w-full text-[13px] text-netral-700 file:mr-4 file:rounded-kecil file:border-0 file:bg-utama-50 file:px-4 file:py-2 file:text-[13px] file:font-semibold file:text-utama-700 hover:file:bg-utama-100">
                <p class="mt-1 text-[11px] text-netral-400">JPG atau PNG, maksimal 2 MB.</p>
                @error('qrisImage')<p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya"><x-icon name="exclamation" class="h-3.5 w-3.5" />{{ $message }}</p>@enderror
                <div wire:loading wire:target="qrisImage" class="mt-1 text-[12px] text-informasi">Mengunggah…</div>

                {{-- Pratinjau file baru sebelum disimpan --}}
                @if ($qrisImage && method_exists($qrisImage, 'isPreviewable') && $qrisImage->isPreviewable())
                    <div class="mt-2">
                        <p class="mb-1 text-[11px] text-netral-500">Pratinjau file baru:</p>
                        <img src="{{ $qrisImage->temporaryUrl() }}" alt="Pratinjau QRIS"
                             class="h-32 w-32 rounded-sedang border border-informasi object-contain p-1">
                    </div>
                @endif
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-kecil bg-utama-700 px-5 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors disabled:bg-netral-100 disabled:text-netral-400"
                        wire:loading.attr="disabled">
                    <svg wire:loading wire:target="save" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>
