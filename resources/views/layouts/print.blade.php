@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" type="image/x-icon">
    {{-- Catatan Fase 4: kop laporan PDF (dompdf) akan menampilkan logo dari
         public/images/logo-eskul.png menggunakan path absolut, bukan asset(). --}}
    <script src="https://cdn.tailwindcss.com?plugins=typography"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        utama:    { 50:'#FFF1F1',100:'#FFE1E2',300:'#FF9DA2',500:'#ED1B24',700:'#B5121B',900:'#6B0F14' },
                        aksen:    { DEFAULT:'#FFCB03', teks:'#332500' },
                        netral:   { 0:'#FFFFFF',50:'#F9FAFB',100:'#F3F4F6',300:'#D1D5DB',400:'#9CA3AF',500:'#6B7280',600:'#4B5563',800:'#1F2937',900:'#111827' },
                        sukses:   { DEFAULT:'#166534', bg:'#DCFCE7' },
                    },
                    fontFamily: { sans: ['Inter','Segoe UI','Arial','sans-serif'] },
                    borderRadius: { 'kecil':'4px','sedang':'8px','lencana':'999px' },
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-variant-numeric: tabular-nums; font-size:14px; line-height:1.5; }
        @media print {
            .no-print { display: none !important; }
            body { background:#fff !important; padding:0 !important; }
            .receipt { box-shadow: none !important; border: none !important; }
        }
    </style>
    @livewireStyles
</head>
<body class="bg-netral-100 font-sans text-netral-800 antialiased">
    <div class="mx-auto max-w-3xl p-4 print:p-0">
        {{-- Tombol cetak --}}
        <div class="mb-4 flex justify-end gap-2 no-print">
            <button onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-sedang bg-utama-700 px-4 py-2 text-[13px] font-semibold text-white hover:bg-utama-900 transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-4 w-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a2.18 2.18 0 0 0 .66-.526m-.66.526c.305.04.605.09.906.15M9 15.75v-4.5a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 .75.75v4.5m-6 0h6m-7.5-9V3.75A1.5 1.5 0 0 1 9 2.25h6a1.5 1.5 0 0 1 1.5 1.5V9m-9 0h9" />
                </svg>
                Cetak / Simpan PDF
            </button>
        </div>
        {{-- Kwitansi --}}
        <div class="receipt rounded-sedang bg-white p-8 shadow-menu sm:p-10">
            {{ $slot }}
        </div>
    </div>
    @livewireScripts
</body>
</html>
