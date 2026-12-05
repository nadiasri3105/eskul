@props(['title' => null])

@php
$navByRole = [
    'admin' => [
        ['route' => 'dashboard.admin',       'label' => 'Dashboard',          'icon' => 'home',         'match' => 'dashboard.admin'],
        ['route' => 'students.index',        'label' => 'Data Siswa',         'icon' => 'users',        'match' => 'students.index*'],
        ['route' => 'students.promotion',     'label' => 'Kenaikan Kelas',     'icon' => 'arrow-right',  'match' => 'students.promotion*'],
        ['route' => 'classes.index',          'label' => 'Data Kelas',         'icon' => 'building',     'match' => 'classes.*'],
        ['route' => 'guardians.index',        'label' => 'Data Wali',          'icon' => 'academic-cap', 'match' => 'guardians.*'],
        ['route' => 'academic-years.index',   'label' => 'Tahun Ajaran',       'icon' => 'calendar',     'match' => 'academic-years.*'],
        ['route' => 'payment-types.index',    'label' => 'Jenis Pembayaran',   'icon' => 'credit-card',  'match' => 'payment-types.*'],
        ['route' => 'chart-of-accounts.index','label' => 'Bagan Akun',         'icon' => 'book-open',    'match' => 'chart-of-accounts.*'],
        ['route' => 'payment-rates.index',    'label' => 'Tarif',              'icon' => 'currency',     'match' => 'payment-rates.*'],
        ['route' => 'guardian-link-requests.index', 'label' => 'Konfirmasi Wali', 'icon' => 'check-badge', 'match' => 'guardian-link-requests.*'],
        ['route' => 'school-settings.index',       'label' => 'Pengaturan Pembayaran', 'icon' => 'cog',    'match' => 'school-settings.*'],
    ],
    'bendahara' => [
        ['route' => 'dashboard.bendahara',  'label' => 'Dashboard',          'icon' => 'home',         'match' => 'dashboard.bendahara'],
        ['route' => 'bendahara.students.index', 'label' => 'Data Siswa',     'icon' => 'users',        'match' => 'bendahara.students.*'],
        ['route' => 'invoices.index',       'label' => 'Tagihan',            'icon' => 'document-text','match' => 'invoices.*'],
        ['route' => 'payments.index',       'label' => 'Pembayaran',         'icon' => 'banknotes',    'match' => 'payments.*'],
        ['route' => 'verifications.index',  'label' => 'Verifikasi Transfer','icon' => 'check-badge',  'match' => 'verifications.*'],
        ['route' => 'transactions.index',   'label' => 'Input Transaksi',    'icon' => 'pencil-square','match' => 'transactions.*'],
        ['route' => 'journals.index',       'label' => 'Jurnal Umum',      'icon' => 'clipboard-list','match' => 'journals.*'],
        ['route' => 'ledger.index',         'label' => 'Buku Besar',        'icon' => 'book-open',    'match' => 'ledger.*'],
        ['route' => 'reports.index',        'label' => 'Laporan',            'icon' => 'chart-bar',    'match' => 'reports.*'],
        ['route' => 'activity-logs.index',  'label' => 'Riwayat Aktivitas',  'icon' => 'clock',        'match' => 'activity-logs.*'],
    ],
    'wali' => [
        ['route' => 'wali.dashboard', 'label' => 'Dashboard',          'icon' => 'home',         'match' => 'wali.dashboard'],
        ['route' => 'wali.students',  'label' => 'Data Anak',          'icon' => 'academic-cap', 'match' => 'wali.students*'],
        ['route' => 'wali.invoices',  'label' => 'Tagihan',            'icon' => 'document-text','match' => 'wali.invoices*'],
        ['route' => 'wali.payments',  'label' => 'Pembayaran',         'icon' => 'banknotes',    'match' => 'wali.payments*'],
        ['route' => 'wali.history',   'label' => 'Riwayat Pembayaran', 'icon' => 'clock',        'match' => 'wali.history*'],
    ],
    'kepala_sekolah' => [
        ['route' => 'dashboard.kepala',         'label' => 'Dashboard', 'icon' => 'home',       'match' => 'dashboard.kepala'],
        ['route' => 'kepala.reports.income',    'label' => 'Penerimaan','icon' => 'banknotes',  'match' => 'kepala.reports.income*'],
        ['route' => 'kepala.reports.arrears',   'label' => 'Tunggakan', 'icon' => 'exclamation','match' => 'kepala.reports.arrears*'],
        ['route' => 'kepala.reports.statistics','label' => 'Statistik', 'icon' => 'chart-pie',  'match' => 'kepala.reports.statistics*'],
        ['route' => 'kepala.reports.index',     'label' => 'Laporan',   'icon' => 'chart-bar',  'match' => 'kepala.reports.index*'],
    ],
];
$navItems = $navByRole[auth()->user()->role->value] ?? [];
$roleLabel = auth()->user()->role->label();
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' — ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <script src="https://cdn.tailwindcss.com?plugins=forms,typography"></script>
    <script>
        /**
         * Token warna E-Skul (MP9 — UI Style Guide Tim E-Skul, SMA Pasundan 4)
         * Warna utama: Merah #ED1B24 · Putih #FEFEFE · Kuning aksen #FFCB03
         */
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        /* Warna utama (identitas logo SMA Pasundan 4) */
                        utama: {
                            50:  '#FFF1F1',
                            100: '#FFE1E2',
                            300: '#FF9DA2',
                            500: '#ED1B24',
                            700: '#B5121B',
                            900: '#6B0F14',
                        },
                        /* Warna aksen kuning */
                        aksen: {
                            DEFAULT: '#FFCB03',
                            teks:    '#332500',
                        },
                        /* Netral — abu sesuai token */
                        netral: {
                            0:   '#FFFFFF',
                            50:  '#F9FAFB',
                            100: '#F3F4F6',
                            300: '#D1D5DB',
                            400: '#9CA3AF',
                            500: '#6B7280',
                            600: '#4B5563',
                            800: '#1F2937',
                            900: '#111827',
                        },
                        /* Semantik */
                        sukses:    { DEFAULT: '#166534', bg: '#DCFCE7' },
                        peringatan:{ DEFAULT: '#92400E', bg: '#FEF3C7' },
                        bahaya:    { DEFAULT: '#991B1B', bg: '#FEE2E2' },
                        informasi: { DEFAULT: '#1E40AF', bg: '#DBEAFE' },
                    },
                    fontFamily: {
                        sans: ['Inter', 'Segoe UI', 'Arial', 'sans-serif'],
                    },
                    fontSize: {
                        'judul-halaman': ['24px', { lineHeight: '1.25', fontWeight: '700' }],
                        'judul-bagian':  ['18px', { lineHeight: '1.30', fontWeight: '600' }],
                        'dasar':         ['14px', { lineHeight: '1.50' }],
                        'tabel':         ['13px', { lineHeight: '1.40' }],
                        'keterangan':    ['12px', { lineHeight: '1.40' }],
                    },
                    borderRadius: {
                        'kecil':   '4px',
                        'sedang':  '8px',
                        'lencana': '999px',
                    },
                    boxShadow: {
                        'menu': '0 2px 8px rgba(0,0,0,.12)',
                    },
                }
            }
        }
    </script>
    {{-- Inter dari Google Fonts (4 tebal: 400 500 600 700) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <style>
        /* Angka tabular — tuntutan persona Bendahara (MP9 Tugas 6) */
        body { font-variant-numeric: tabular-nums; }
    </style>
    @livewireStyles
    @stack('styles')
    <x-eskul-styles />
</head>
<body class="bg-netral-50 font-sans text-netral-800 antialiased" style="font-size:14px;line-height:1.5">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen">
        {{-- Mobile backdrop --}}
        <div x-show="sidebarOpen" x-cloak x-transition.opacity
             class="fixed inset-0 z-30 bg-netral-900/50 lg:hidden"
             @click="sidebarOpen = false"></div>

        {{-- ===== SIDEBAR ===== --}}
        {{-- Warna sidebar: utama-700 (#B5121B) sebagai kepala tabel/sidebar — MP9 token --}}
        <aside
            x-bind:class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 w-64 transform bg-utama-700 text-white transition-transform duration-200 ease-in-out lg:translate-x-0"
        >
            {{-- Logo di sidebar merah: logo merah harus ditaruh dalam wadah putih agar terlihat (PRD F15) --}}
            <div class="flex h-16 items-center gap-3 border-b border-utama-900/40 px-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-kecil bg-white p-1 shadow-sm">
                    <img src="{{ asset('images/logo-eskul.png') }}"
                         alt="Logo E-Skul"
                         class="h-full w-full object-contain">
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="truncate text-sm font-bold">E-SKUL</div>
                    <div class="truncate text-[11px] text-white/60">SMA Pasundan 4</div>
                </div>
            </div>

            {{-- Nav items --}}
            <nav class="flex h-[calc(100vh-4rem)] flex-col overflow-y-auto px-2 py-3">
                <div class="space-y-0.5">
                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <a href="{{ route($item['route']) }}"
                           class="group flex items-center gap-3 rounded-sedang px-3 py-2.5 text-[13px] font-medium transition-colors
                                  {{ $active
                                      ? 'bg-white/15 text-white'
                                      : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                            <span class="shrink-0 {{ $active ? 'text-aksen' : '' }}">
                                <x-icon :name="$item['icon']" class="h-[18px] w-[18px]" />
                            </span>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>

                {{-- Keluar --}}
                <div class="mt-auto border-t border-white/15 pt-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex w-full items-center gap-3 rounded-sedang px-3 py-2.5 text-[13px] font-medium text-white/75 transition-colors hover:bg-white/10 hover:text-white">
                            <span class="shrink-0"><x-icon name="logout" class="h-[18px] w-[18px]" /></span>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </nav>
        </aside>

        {{-- ===== KONTEN UTAMA ===== --}}
        <div class="lg:pl-64">
            {{-- Topbar --}}
            <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-netral-300 bg-white px-4 md:px-5">
                {{-- Hamburger mobile --}}
                <button @click="sidebarOpen = true"
                        class="rounded-sedang p-1.5 text-netral-500 hover:bg-netral-100 lg:hidden">
                    <x-icon name="menu" class="h-5 w-5" />
                </button>

                {{-- Judul halaman --}}
                <div class="flex-1 min-w-0">
                    <h1 class="truncate text-[14px] font-semibold text-netral-800">{{ $title ?? '' }}</h1>
                </div>

                {{-- Role badge --}}
                <span class="hidden shrink-0 rounded-lencana bg-utama-50 px-3 py-1 text-[11px] font-medium text-utama-700 sm:inline">
                    {{ $roleLabel }}
                </span>

                {{-- Avatar + nama --}}
                <div class="flex shrink-0 items-center gap-2">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lencana bg-utama-700 text-[12px] font-semibold text-white">
                        {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="hidden leading-tight sm:block">
                        <div class="text-[13px] font-medium text-netral-800">{{ auth()->user()->name }}</div>
                        <div class="text-[11px] text-netral-500">{{ auth()->user()->email }}</div>
                    </div>
                </div>
            </header>

            {{-- Konten --}}
            <main class="px-4 py-5 md:px-5">
                {{-- Flash success --}}
                @if (session('success'))
                    <div class="mb-4 flex items-start gap-2 rounded-sedang border-l-4 border-sukses bg-sukses-bg px-4 py-3 text-[13px] text-sukses"
                         x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
                        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                {{-- Flash error --}}
                @if (session('error'))
                    <div class="mb-4 flex items-start gap-2 rounded-sedang border-l-4 border-bahaya bg-bahaya-bg px-4 py-3 text-[13px] text-bahaya"
                         x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
                        <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    <livewire:toast />
    @stack('scripts')
</body>
</html>
