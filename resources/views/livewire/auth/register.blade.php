<div>
    <p class="mb-5 text-[13px] text-netral-500">Daftarkan akun Orang Tua/Wali untuk memantau tagihan dan pembayaran anak.</p>

    <form wire:submit="register" class="space-y-4">

        {{-- Nama Lengkap --}}
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">
                Nama Lengkap <span class="text-bahaya">*</span>
            </label>
            <input wire:model="name" type="text" autocomplete="name"
                   class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] text-netral-800 placeholder-netral-400
                          focus:border-2 focus:border-informasi focus:outline-none"
                   placeholder="Nama sesuai KTP">
            @error('name')
                <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Nomor Telepon --}}
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">
                Nomor Telepon <span class="text-bahaya">*</span>
            </label>
            <input wire:model="phone" type="tel" autocomplete="tel"
                   class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] text-netral-800 placeholder-netral-400
                          focus:border-2 focus:border-informasi focus:outline-none"
                   placeholder="mis. 08123456789">
            <p class="mt-1 text-[11px] text-netral-400">Dipakai Admin untuk mencocokkan data wali.</p>
            @error('phone')
                <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Email --}}
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">
                Email <span class="text-bahaya">*</span>
            </label>
            <input wire:model="email" type="email" autocomplete="email"
                   class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] text-netral-800 placeholder-netral-400
                          focus:border-2 focus:border-informasi focus:outline-none"
                   placeholder="nama@email.com">
            @error('email')
                <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Password --}}
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">
                Kata Sandi <span class="text-bahaya">*</span>
            </label>
            <div x-data="{ show: false }" class="relative">
                <input wire:model="password" :type="show ? 'text' : 'password'" autocomplete="new-password"
                       class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 pr-10 text-[13px] text-netral-800 placeholder-netral-400
                              focus:border-2 focus:border-informasi focus:outline-none"
                       placeholder="Min. 8 karakter">
                <button type="button" @click="show = !show"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-netral-400 hover:text-netral-700 focus:outline-none"
                        :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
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

        {{-- Konfirmasi Password --}}
        <div>
            <label class="mb-1 block text-[13px] font-medium text-netral-800">
                Konfirmasi Kata Sandi <span class="text-bahaya">*</span>
            </label>
            <div x-data="{ show: false }" class="relative">
                <input wire:model="password_confirmation" :type="show ? 'text' : 'password'" autocomplete="new-password"
                       class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 pr-10 text-[13px] text-netral-800 placeholder-netral-400
                              focus:border-2 focus:border-informasi focus:outline-none"
                       placeholder="Ulangi kata sandi">
                <button type="button" @click="show = !show"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-netral-400 hover:text-netral-700 focus:outline-none"
                        :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="show" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.223-3.592M6.343 6.343A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.957 9.957 0 01-1.333 2.646M6.343 6.343L3 3m3.343 3.343l11.314 11.314M17.657 17.657L21 21" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Data Siswa --}}
        <div>
            <div class="mb-2 flex items-center justify-between">
                <label class="text-[13px] font-medium text-netral-800">
                    Data Anak <span class="text-bahaya">*</span>
                </label>
                <button type="button" wire:click="addStudent"
                        class="inline-flex items-center gap-1 rounded-kecil border border-utama-700 px-2.5 py-1 text-[12px] font-medium text-utama-700 hover:bg-utama-50 transition-colors">
                    <x-icon name="plus" class="h-3.5 w-3.5" /> Tambah Anak
                </button>
            </div>

            @foreach ($students as $index => $row)
                <div class="mb-3 rounded-sedang border border-netral-300 bg-netral-50 p-3">
                    <div class="mb-1 flex items-center justify-between">
                        <span class="text-[12px] font-semibold text-netral-600">Anak {{ $index + 1 }}</span>
                        @if (count($students) > 1)
                            <button type="button" wire:click="removeStudent({{ $index }})"
                                    class="text-[12px] text-bahaya hover:underline">
                                Hapus
                            </button>
                        @endif
                    </div>

                    @if ($row['student_id'])
                        {{-- Sudah terpilih --}}
                        <div class="flex items-center justify-between rounded-kecil border border-sukses bg-sukses-bg px-3 py-2">
                            <div>
                                <span class="text-[13px] font-medium text-sukses">{{ $row['student_name'] }}</span>
                                <span class="ml-2 text-[12px] text-netral-500">{{ $row['student_class'] }}</span>
                            </div>
                            <button type="button" wire:click="clearStudent({{ $index }})"
                                    class="text-[12px] text-netral-500 hover:text-bahaya">
                                Ganti
                            </button>
                        </div>
                    @else
                        {{-- Autocomplete pencarian --}}
                        <div class="relative" x-data>
                            <input wire:model.live.debounce.400ms="students.{{ $index }}.search"
                                   wire:updated="searchStudents({{ $index }})"
                                   type="search"
                                   placeholder="Ketik min. 3 huruf nama anak..."
                                   class="block w-full rounded-kecil border border-netral-500 bg-white px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">

                            @if (!empty($autocomplete[$index]['open']) && count($autocomplete[$index]['suggestions']) > 0)
                                <div class="absolute z-10 mt-1 w-full rounded-sedang border border-netral-300 bg-white shadow-menu">
                                    @foreach ($autocomplete[$index]['suggestions'] as $suggestion)
                                        <button type="button"
                                                wire:click="selectStudent({{ $index }}, {{ $suggestion['id'] }}, '{{ addslashes($suggestion['name']) }}', '{{ addslashes($suggestion['class']) }}')"
                                                class="flex w-full items-center justify-between px-3 py-2 text-left text-[13px] hover:bg-utama-50 transition-colors first:rounded-t-sedang last:rounded-b-sedang">
                                            <span class="font-medium text-netral-800">{{ $suggestion['name'] }}</span>
                                            <span class="text-[12px] text-netral-500">{{ $suggestion['class'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    @error("students.{$index}.search")
                        <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                            <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                        </p>
                    @enderror
                    @error("students.{$index}.student_id")
                        <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                            <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                        </p>
                    @enderror
                </div>
            @endforeach

            @error('students')
                <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                    <x-icon name="exclamation" class="h-3.5 w-3.5 shrink-0" /> {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Info pending --}}
        <div class="rounded-sedang border-l-4 border-informasi bg-informasi-bg px-4 py-3 text-[12px] text-informasi">
            <p>Setelah mendaftar, Admin sekolah akan memverifikasi penautan akun dengan data siswa. Anda sudah bisa masuk, tetapi data tagihan baru tampil setelah diverifikasi.</p>
        </div>

        {{-- Tombol Daftar --}}
        <button type="submit"
                class="flex w-full items-center justify-center gap-2 rounded-kecil bg-utama-700 px-4 py-2.5 text-[13px] font-semibold text-white
                       transition-colors hover:bg-utama-900 focus:outline-none focus:ring-2 focus:ring-informasi focus:ring-offset-2
                       disabled:cursor-not-allowed disabled:bg-netral-100 disabled:text-netral-400"
                wire:loading.attr="disabled">
            <svg wire:loading wire:target="register" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <span wire:loading.remove wire:target="register">Daftar</span>
            <span wire:loading wire:target="register">Mendaftar…</span>
        </button>

        <p class="text-center text-[12px] text-netral-500">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-medium text-utama-700 hover:text-utama-900 hover:underline transition-colors">Masuk</a>
        </p>
    </form>
</div>
