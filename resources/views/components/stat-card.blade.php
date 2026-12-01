@props([
    'label' => null,
    'value' => null,
    'icon'  => 'square',
    'color' => 'utama',
    'hint'  => null,
])

@php
/*
 * Palet sesuai token E-Skul (MP9):
 * utama=merah, aksen=kuning, sukses=hijau, peringatan=kuning-tua, bahaya=merah-tua, netral=abu
 */
$colors = [
    'utama'     => 'bg-utama-50   text-utama-700',
    'sukses'    => 'bg-sukses-bg  text-sukses',
    'peringatan'=> 'bg-peringatan-bg text-peringatan',
    'bahaya'    => 'bg-bahaya-bg  text-bahaya',
    'informasi' => 'bg-informasi-bg text-informasi',
    'netral'    => 'bg-netral-100 text-netral-600',
    'aksen'     => 'bg-aksen text-aksen-teks',
];
@endphp

<div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[12px] font-medium text-netral-500">{{ $label }}</p>
            {{-- Nilai: 15px/semibold — sejajar dengan sidebar (13px/medium), tidak jauh lebih besar.
                 whitespace-nowrap mencegah "Rp" dan angka nominal pecah ke baris berbeda. --}}
            <p class="mt-1 text-[15px] font-semibold leading-snug text-netral-900 whitespace-nowrap overflow-hidden text-ellipsis">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-[11px] text-netral-400">{{ $hint }}</p>
            @endif
        </div>
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-sedang {{ $colors[$color] ?? $colors['utama'] }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </div>
    </div>
</div>
