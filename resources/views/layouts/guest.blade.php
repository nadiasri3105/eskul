@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        utama:    { 50:'#FFF1F1',100:'#FFE1E2',300:'#FF9DA2',500:'#ED1B24',700:'#B5121B',900:'#6B0F14' },
                        aksen:    { DEFAULT:'#FFCB03', teks:'#332500' },
                        netral:   { 0:'#FFFFFF',50:'#F9FAFB',100:'#F3F4F6',300:'#D1D5DB',400:'#9CA3AF',500:'#6B7280',600:'#4B5563',800:'#1F2937',900:'#111827' },
                        sukses:   { DEFAULT:'#166534', bg:'#DCFCE7' },
                        peringatan:{ DEFAULT:'#92400E', bg:'#FEF3C7' },
                        bahaya:   { DEFAULT:'#991B1B', bg:'#FEE2E2' },
                        informasi:{ DEFAULT:'#1E40AF', bg:'#DBEAFE' },
                    },
                    fontFamily: { sans: ['Inter','Segoe UI','Arial','sans-serif'] },
                    borderRadius: { 'kecil':'4px','sedang':'8px','lencana':'999px' },
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-variant-numeric: tabular-nums; }</style>
    @livewireStyles
</head>
<body class="min-h-screen bg-netral-100 font-sans text-netral-800 antialiased" style="font-size:14px;line-height:1.5">
    {{--
        Latar halaman login: merah utama-700 (#B5121B) sebagai warna dominan,
        aksen garis kuning di bagian bawah panel — mengikuti identitas logo SMA Pasundan 4
    --}}
    <div class="flex min-h-screen items-center justify-center bg-utama-700 px-4 py-10">
        <div class="w-full max-w-md">
            {{-- Header branding --}}
            <div class="mb-5 text-center">
                {{-- Logo E-Skul (PRD F15).
                     Latar halaman merah (utama-700), logo merah tidak terlihat tanpa wadah putih.
                     Wadah putih 80×80 px, rounded-sedang, padding p-2, shadow-sm. --}}
                <div class="mx-auto mb-3 flex h-20 w-20 items-center justify-center rounded-sedang bg-white p-2 shadow-sm">
                    <img src="{{ asset('images/logo-eskul.png') }}"
                         alt="Logo E-Skul"
                         class="h-full w-full object-contain">
                </div>
                <h1 class="text-xl font-bold text-white">E-Skul</h1>
                <p class="mt-0.5 text-[13px] text-white/70">SMA Pasundan 4 · Sistem Informasi SPP</p>
            </div>

            {{-- Panel putih --}}
            <div class="rounded-sedang bg-white px-6 py-7 shadow-menu sm:px-8">
                {{-- Garis atas aksen kuning --}}
                <div class="mb-5 h-1 w-12 rounded-lencana bg-aksen"></div>
                {{-- Flash setelah pendaftaran berhasil --}}
                @if (session('register_success'))
                    <div class="mb-4 flex items-start gap-2 rounded-sedang border-l-4 border-sukses bg-sukses-bg px-4 py-3 text-[12px] text-sukses">
                        <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>{{ session('register_success') }}</span>
                    </div>
                @endif
                {{ $slot }}
            </div>

            <p class="mt-5 text-center text-[11px] text-white/50">&copy; {{ date('Y') }} E-Skul — SMA Pasundan 4 Bandung</p>
        </div>
    </div>
    @livewireScripts
</body>
</html>
