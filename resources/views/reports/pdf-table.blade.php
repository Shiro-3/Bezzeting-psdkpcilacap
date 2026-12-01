<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $dataset['title'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f2c59; padding-bottom: 8px; margin-bottom: 12px; }
        .header .ministry { font-size: 10px; font-weight: bold; text-transform: uppercase; color: #334e68; }
        .header .upt { font-size: 13px; font-weight: bold; color: #0f2c59; margin-top: 2px; }
        .header .addr { font-size: 8.5px; color: #475569; margin-top: 2px; }
        .report-title { font-size: 12px; font-weight: bold; text-align: center; margin: 10px 0 4px; color: #0f2c59; }
        .meta { text-align: center; font-size: 8.5px; color: #64748b; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        thead th { background-color: #0f2c59; color: #ffffff; font-weight: bold; font-size: 8.5px; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
        .footer-sign { margin-top: 20px; width: 100%; }
        .footer-sign td { border: 0; }
    </style>
</head>
<body>
    <div class="header">
        <div class="ministry">{{ $settings['upt_kementerian'] }}</div>
        <div class="upt">{{ $settings['upt_nama'] }}</div>
        <div class="addr">{{ $settings['upt_alamat'] }}</div>
    </div>

    <div class="report-title">{{ strtoupper($dataset['title']) }}</div>
    <div class="meta">Dicetak pada: {{ $printedAt }} WIB &mdash; Aplikasi E-Bezetting PSDKP Cilacap</div>

    <table>
        <thead>
        <tr>
            @foreach ($dataset['headers'] as $h)
                <th>{{ $h }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @forelse ($dataset['rows'] as $row)
            <tr>
                @foreach ($row as $cell)
                    <td>{{ $cell }}</td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td colspan="{{ count($dataset['headers']) }}" style="text-align: center;">Tidak ada data.</td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <table class="footer-sign">
        <tr>
            <td style="width: 65%;"></td>
            <td style="width: 35%; text-align: center;">
                Cilacap, {{ now()->format('d/m/Y') }}<br>
                {{ $settings['upt_kepala'] }}
                <br><br><br><br>
                ___________________________
            </td>
        </tr>
    </table>
</body>
</html>
