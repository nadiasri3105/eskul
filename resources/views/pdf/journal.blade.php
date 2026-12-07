<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jurnal Umum</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1F2937; margin: 0; padding: 14px 18px; }

        /* ---- Kop ---- */
        .kop { display: table; width: 100%; border-bottom: 2px solid #B5121B; padding-bottom: 8px; margin-bottom: 10px; }
        .kop-logo { display: table-cell; vertical-align: middle; width: 55px; }
        .kop-logo img { width: 46px; height: 46px; object-fit: contain; }
        .kop-text { display: table-cell; vertical-align: middle; padding-left: 8px; }
        .kop-text h1 { font-size: 13px; color: #B5121B; margin: 0 0 2px; font-weight: bold; }
        .kop-text p  { font-size: 8px; color: #6B7280; margin: 0; }

        /* ---- Judul ---- */
        .report-title    { text-align: center; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; }
        .report-subtitle { text-align: center; font-size: 8px; color: #6B7280; margin-bottom: 10px; }

        /* ---- Tabel Jurnal Umum ---- */
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        thead th { background: #B5121B; color: #fff; font-size: 8px; font-weight: bold;
                   text-transform: uppercase; letter-spacing: 0.3px; padding: 4px 5px; text-align: left; }
        thead th.text-right { text-align: right; }

        td { padding: 3px 5px; vertical-align: top; border-bottom: 1px solid #E5E7EB; font-size: 8.5px; }
        .text-right  { text-align: right; }
        .text-mono   { font-family: DejaVu Sans Mono, monospace; font-size: 8px; color: #6B7280; }
        .text-gray   { color: #9CA3AF; }
        .text-italic { font-style: italic; color: #9CA3AF; font-size: 8px; }
        .indent      { padding-left: 18px; }
        .row-even    { background: #F9FAFB; }
        .sep-row td  { border-top: 2px solid #E5E7EB; padding: 0; }

        /* ---- Baris Jumlah ---- */
        tfoot td { font-weight: bold; background: #B5121B; color: #fff; font-size: 9px; padding: 4px 5px; border: none; }
        tfoot td.text-right { text-align: right; }

        /* ---- Penanda seimbang ---- */
        .balanced { text-align: center; font-size: 8px; padding: 3px; background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; margin-top: 4px; }
        .unbalanced { text-align: center; font-size: 8px; padding: 3px; background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; margin-top: 4px; }

        /* ---- Footer ---- */
        .footer { margin-top: 10px; font-size: 7.5px; color: #9CA3AF; text-align: center; border-top: 1px solid #E5E7EB; padding-top: 5px; }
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
            <h1>SMA Pasundan 4 Bandung</h1>
            <p>Sistem Informasi Keuangan E-Skul</p>
        </div>
    </div>

    <div class="report-title">Jurnal Umum</div>
    <div class="report-subtitle">
        Periode: {{ $periodLabel }}
        &nbsp;|&nbsp; Dicetak: {{ $generatedAt->format('d/m/Y H:i') }}
        &nbsp;|&nbsp; Oleh: {{ $generatedBy }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:52px">Tgl</th>
                <th>Perkiraan</th>
                <th style="width:52px">Ref.</th>
                <th class="text-right" style="width:72px">Debet</th>
                <th class="text-right" style="width:72px">Kredit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entries as $entry)
                @php
                    $debitLines  = $entry->lines->filter(fn ($l) => (float) $l->debit > 0)->values();
                    $creditLines = $entry->lines->filter(fn ($l) => (float) $l->credit > 0)->values();
                    $allLines    = $debitLines->concat($creditLines);
                @endphp

                @foreach ($allLines as $lineIdx => $line)
                    @php $isDebit = (float) $line->debit > 0; @endphp
                    <tr class="{{ $loop->parent->iteration % 2 === 0 ? 'row-even' : '' }}">
                        {{-- Tgl: hanya di baris pertama tiap jurnal --}}
                        <td>{{ $lineIdx === 0 ? $entry->entry_date->format('d/m/Y') : '' }}</td>
                        {{-- Perkiraan: debit rata kiri, kredit menjorok --}}
                        <td class="{{ $isDebit ? '' : 'indent' }}">
                            @if ($isDebit)
                                <strong>{{ $line->account?->name }}</strong>
                            @else
                                {{ $line->account?->name }}
                            @endif
                            @if (! $isDebit && $loop->last)
                                <br><span class="text-italic">{{ $entry->description }} · {{ $entry->transaction?->transaction_number }}</span>
                            @endif
                        </td>
                        <td class="text-mono">{{ $line->account?->code }}</td>
                        <td class="text-right">{{ $isDebit ? 'Rp '.number_format((float) $line->debit, 0, ',', '.') : '' }}</td>
                        <td class="text-right">{{ (! $isDebit) ? 'Rp '.number_format((float) $line->credit, 0, ',', '.') : '' }}</td>
                    </tr>
                @endforeach

                {{-- Pemisah antar-jurnal --}}
                <tr class="sep-row"><td colspan="5"></td></tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:16px;color:#9CA3AF;">Belum ada entri jurnal pada periode ini.</td></tr>
            @endforelse
        </tbody>
        @if ($entries->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="3" class="text-right">Jumlah</td>
                    <td class="text-right">Rp {{ number_format((float) $grandDebit, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) $grandCredit, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if ($entries->isNotEmpty())
        @if (bccomp((string) $grandDebit, (string) $grandCredit, 2) === 0)
            <div class="balanced">✓ Jurnal Seimbang — Total Debet = Total Kredit</div>
        @else
            <div class="unbalanced">⚠ Jurnal Tidak Seimbang!</div>
        @endif
    @endif

    <div class="footer">
        Dicetak dari Sistem E-Skul SMA Pasundan 4 Bandung &bull; {{ $generatedAt->format('d/m/Y H:i:s') }}
    </div>

</body>
</html>
