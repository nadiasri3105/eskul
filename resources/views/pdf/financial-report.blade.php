<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1F2937; margin: 0; padding: 16px 20px; }

        /* ---- Kop ---- */
        .kop { display: table; width: 100%; border-bottom: 2px solid #B5121B; padding-bottom: 10px; margin-bottom: 14px; }
        .kop-logo { display: table-cell; vertical-align: middle; width: 60px; }
        .kop-logo img { width: 50px; height: 50px; object-fit: contain; }
        .kop-text { display: table-cell; vertical-align: middle; padding-left: 10px; }
        .kop-text h1 { font-size: 14px; color: #B5121B; margin: 0 0 2px; font-weight: bold; }
        .kop-text p  { font-size: 9px; color: #6B7280; margin: 0; }

        /* ---- Judul laporan ---- */
        .report-title { text-align: center; font-size: 12px; font-weight: bold; text-transform: uppercase;
                        letter-spacing: 0.5px; margin-bottom: 4px; }
        .report-subtitle { text-align: center; font-size: 9px; color: #6B7280; margin-bottom: 12px; }

        /* ---- Tabel ---- */
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th { background: #B5121B; color: #fff; font-size: 9px; font-weight: bold;
             text-transform: uppercase; letter-spacing: 0.3px; padding: 5px 6px; text-align: left; }
        td { padding: 4px 6px; vertical-align: top; border-bottom: 1px solid #E5E7EB; font-size: 9px; }
        tr:nth-child(even) td { background: #F9FAFB; }
        .text-right { text-align: right; }
        .text-mono  { font-family: DejaVu Sans Mono, monospace; font-size: 8.5px; }
        .text-gray  { color: #6B7280; }
        .total-row td { font-weight: bold; background: #FEF2F2; border-top: 2px solid #B5121B;
                         border-bottom: none; font-size: 9.5px; }

        /* ---- Footer ---- */
        .footer { margin-top: 12px; font-size: 8.5px; color: #9CA3AF; text-align: center;
                  border-top: 1px solid #E5E7EB; padding-top: 6px; }
    </style>
</head>
<body>

    {{-- Kop Surat --}}
    <div class="kop">
        <div class="kop-logo">
            @php $logoPath = public_path('images/logo-eskul.png'); @endphp
            @if (file_exists($logoPath))
                <img src="{{ $logoPath }}" alt="Logo E-Skul">
            @endif
        </div>
        <div class="kop-text">
            <h1>E-Skul — SMA Pasundan 4 Bandung</h1>
            <p>Sistem Informasi Pengelolaan Keuangan Sekolah</p>
            <p>Jl. Pasundan No. 4, Bandung</p>
        </div>
    </div>

    {{-- Judul --}}
    <div class="report-title">Laporan Keuangan</div>
    <div class="report-subtitle">
        @if ($academicYear)Tahun Ajaran: {{ $academicYear->name }}@endif
        @if ($month) &nbsp;|&nbsp; Periode: {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y') }}@endif
        &nbsp;|&nbsp; Hanya Transaksi Diposting
    </div>

    {{-- Tabel Transaksi --}}
    <table>
        <thead>
            <tr>
                <th>No. Bukti</th>
                <th>Tanggal</th>
                <th>Keterangan</th>
                <th>Jenis</th>
                <th>Akun Debit</th>
                <th>Akun Kredit</th>
                <th class="text-right">Nominal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="text-mono">{{ $t->transaction_number }}</td>
                    <td>{{ $t->transaction_date->translatedFormat('d/m/Y') }}</td>
                    <td>{{ $t->description }}</td>
                    <td>{{ $t->typeLabel() }}</td>
                    <td class="text-gray">{{ $t->debitAccount?->code }} {{ $t->debitAccount?->name }}</td>
                    <td class="text-gray">{{ $t->creditAccount?->code }} {{ $t->creditAccount?->name }}</td>
                    <td class="text-right">{{ number_format((float) $t->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:16px; color:#9CA3AF;">
                        Tidak ada transaksi untuk filter yang dipilih.
                    </td>
                </tr>
            @endforelse

            {{-- Total --}}
            @if ($transactions->count() > 0)
            <tr class="total-row">
                <td colspan="6" class="text-right">Total</td>
                <td class="text-right">{{ number_format($totalDebit, 0, ',', '.') }}</td>
            </tr>
            @endif
        </tbody>
    </table>

    <div class="footer">
        Dicetak oleh: {{ $generatedBy }} &nbsp;|&nbsp;
        {{ $generatedAt->translatedFormat('d F Y H:i') }} WIB &nbsp;|&nbsp;
        Jumlah transaksi: {{ $transactions->count() }}
    </div>

</body>
</html>
