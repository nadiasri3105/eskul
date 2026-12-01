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

        {{-- Password --}}
        <div>
            <label for="password" class="mb-1 block text-[13px] font-medium text-netral-800">
                Kata Sandi
            </label>
            <input id="password" type="password" wire:model="password"
                   class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] text-netral-800 placeholder-netral-400
                          focus:border-2 focus:border-informasi focus:outline-none"
                   placeholder="••••••••">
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

        {{-- Tombol utama: latar utama-700, hover utama-900 — MP9 token --}}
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
    </form>

    {{-- Akun demo --}}
    <div class="mt-6 rounded-sedang border border-netral-300 bg-netral-50 p-4 text-[12px] text-netral-600">
        <p class="mb-1.5 font-semibold text-netral-800">Akun Demo — password: <code class="rounded-kecil bg-netral-100 px-1 font-mono">password</code></p>
        <ul class="space-y-0.5">
            <li>Admin: <code class="rounded-kecil bg-netral-100 px-1 font-mono">admin@smait.sch.id</code></li>
            <li>Bendahara: <code class="rounded-kecil bg-netral-100 px-1 font-mono">bendahara@smait.sch.id</code></li>
            <li>Orang Tua/Wali: <code class="rounded-kecil bg-netral-100 px-1 font-mono">wali1@smait.sch.id</code></li>
            <li>Kepala Sekolah: <code class="rounded-kecil bg-netral-100 px-1 font-mono">kepala@smait.sch.id</code></li>
        </ul>
    </div>
</div>
