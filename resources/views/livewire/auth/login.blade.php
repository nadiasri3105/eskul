<div>
    <p class="mb-5 text-[13px] text-netral-500">Silakan masuk untuk melanjutkan.</p>

    <form wire:submit="login" class="space-y-4">
        {{-- Email --}}
        <div>
            <label for="email" class="mb-1 block text-[13px] font-medium text-netral-800">
                Email
            </label>
            <input id="email" type="email" wire:model="email" autofocus
                   class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] text-netral-800 placeholder-netral-400
                          focus:border-2 focus:border-informasi focus:outline-none"
                   placeholder="nama@sekolah.sch.id">
            @error('email')
                <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Password dengan toggle ikon mata (PRD v1.4 F01) --}}
        <div>
            <label for="password" class="mb-1 block text-[13px] font-medium text-netral-800">
                Kata Sandi
            </label>
            <div x-data="{ show: false }" class="relative">
                <input id="password" :type="show ? 'text' : 'password'" wire:model="password"
                       class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 pr-10 text-[13px] text-netral-800 placeholder-netral-400
                              focus:border-2 focus:border-informasi focus:outline-none"
                       placeholder="••••••••">
                <button type="button" @click="show = !show"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-netral-400 hover:text-netral-700 focus:outline-none"
                        :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    {{-- Ikon mata terbuka (tampil saat password disembunyikan) --}}
                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    {{-- Ikon mata coret (tampil saat password ditampilkan) --}}
                    <svg x-show="show" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.343 6.343A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.957 9.957 0 01-1.333 2.646M6.343 6.343L3 3m3.343 3.343l11.314 11.314M17.657 17.657L21 21" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Ingat saya --}}
        <label class="flex items-center gap-2 text-[13px] text-netral-600">
            <input type="checkbox" wire:model="remember"
                   class="rounded-kecil border-netral-500 text-utama-700 focus:ring-utama-500">
            <span>Ingat saya</span>
        </label>

        {{-- Tombol masuk --}}
        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-kecil bg-utama-700 px-4 py-2.5 text-[13px] font-semibold text-white
                       transition-colors hover:bg-utama-900 focus:outline-none focus:ring-2 focus:ring-informasi focus:ring-offset-2
                       disabled:cursor-not-allowed disabled:bg-netral-100 disabled:text-netral-400"
                wire:loading.attr="disabled">
            <svg wire:loading wire:target="login" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Menyimpan…</span>
        </button>

        {{-- Tautan ke halaman pendaftaran --}}
        <p class="text-center text-[12px] text-netral-500">
            Orang Tua/Wali?
            <a href="{{ route('register') }}" class="font-medium text-utama-700 hover:text-utama-900 hover:underline transition-colors">
                Daftar akun baru
            </a>
        </p>
    </form>
    {{-- Blok akun demo dihapus (PRD v1.4 F01) --}}
</div>
