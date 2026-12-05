<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi {{ $payment->transaction_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1F2937; margin: 0; padding: 20px; }
        .header { text-align: center; border-bottom: 2px solid #B5121B; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { font-size: 16px; color: #B5121B; margin: 0 0 2px; }
        .header p { margin: 0; font-size: 11px; color: #6B7280; }
        .title { font-size: 14px; font-weight: bold; text-align: center; margin-bottom: 14px; text-transform: uppercase; letter-spacing: 1px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 5px 8px; vertical-align: top; }
        td:first-child { width: 40%; color: #6B7280; }
        td:last-child { font-weight: 500; }
        .divider { border-top: 1px dashed #D1D5DB; margin: 10px 0; }
        .amount { font-size: 16px; font-weight: bold; color: #B5121B; }
        .footer { margin-top: 20px; font-size: 10px; color: #9CA3AF; text-align: center; border-top: 1px solid #D1D5DB; padding-top: 8px; }
        .badge { display: inline-block; background: #DCFCE7; color: #166534; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>E-Skul — SMA Pasundan 4 Bandung</h1>
        <p>Sistem Informasi Pengelolaan Keuangan Sekolah</p>
    </div>

    <div class="title">Kwitansi Pembayaran SPP</div>

    <table>
        <tr><td>No. Kwitansi</td><td>{{ $payment->transaction_number }}</td></tr>
        <tr><td>Tanggal</td><td>{{ $payment->payment_date->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Siswa</td><td>{{ $payment->invoice->student->name ?? '—' }}</td></tr>
        <tr><td>NIS</td><td>{{ $payment->invoice->student->nis ?? '—' }}</td></tr>
        <tr><td>Kelas</td><td>{{ $payment->invoice->student->class?->name ?? '—' }}</td></tr>
        <tr><td>Jenis Pembayaran</td><td>{{ $payment->invoice->paymentType->name ?? '—' }}</td></tr>
        <tr><td>Periode</td><td>{{ $payment->invoice->period ?? '—' }}</td></tr>
        <tr><td>Metode</td><td>{{ $payment->methodLabel() }}</td></tr>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td>Jumlah Dibayar</td>
            <td class="amount">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Status</td>
            <td><span class="badge">Terverifikasi</span></td>
        </tr>
        @if ($payment->verifications->isNotEmpty())
        <tr>
            <td>Diverifikasi oleh</td>
            <td>{{ $payment->verifications->last()?->verifiedBy?->name ?? '—' }}</td>
        </tr>
        @endif
    </table>

    <div class="footer">
        Kwitansi ini diterbitkan secara digital oleh sistem E-Skul.
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }}.
    </div>
</body>
</html>
