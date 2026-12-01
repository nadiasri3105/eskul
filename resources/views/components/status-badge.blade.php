@props([
    'status' => null,
    'type'   => 'invoice',
])

@php
/*
 * Penanda status — teks + warna, warna tidak boleh satu-satunya penanda (MP9 Tugas 8).
 * Palet semantik E-Skul: sukses=hijau, peringatan=kuning-tua, bahaya=merah-tua, netral=abu.
 */
$maps = [
    'invoice' => [
        'unpaid'  => ['Belum Bayar',  'bg-peringatan-bg text-peringatan'],
        'partial' => ['Sebagian',      'bg-informasi-bg  text-informasi'],
        'paid'    => ['Lunas',         'bg-sukses-bg     text-sukses'],
        'overdue' => ['Jatuh Tempo',   'bg-bahaya-bg     text-bahaya'],
    ],
    'payment' => [
        'pending'  => ['Menunggu Verifikasi', 'bg-peringatan-bg text-peringatan'],
        'verified' => ['Terverifikasi',       'bg-sukses-bg     text-sukses'],
        'rejected' => ['Ditolak',             'bg-bahaya-bg     text-bahaya'],
    ],
    'student' => [
        'aktif'    => ['Aktif',    'bg-sukses-bg     text-sukses'],
        'nonaktif' => ['Nonaktif', 'bg-netral-100    text-netral-500'],
        'lulus'    => ['Lulus',    'bg-informasi-bg  text-informasi'],
    ],
];
$map = $maps[$type] ?? $maps['invoice'];
[$label, $class] = $map[$status] ?? [ucfirst((string) $status), 'bg-netral-100 text-netral-600'];
@endphp

{{-- radius-lencana = 999px sesuai token E-Skul --}}
<span class="inline-flex items-center rounded-lencana px-2.5 py-0.5 text-[11px] font-medium {{ $class }}">
    {{ $label }}
</span>
