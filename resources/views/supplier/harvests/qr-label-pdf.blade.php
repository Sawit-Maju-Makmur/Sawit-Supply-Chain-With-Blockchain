<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label QR – {{ $label['kode_panen'] }}</title>
    <style>
        @page {
            size: a6 portrait;
            margin: 5mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', Arial, sans-serif;
            background: #ffffff;
            color: #12261C;
        }
        .label-card {
            width: 100%;
            border: 1.2pt solid #DFE7E2;
            border-radius: 8pt;
            padding: 7pt 10pt 7pt;
            background: #ffffff;
        }
        .brand-header {
            text-align: center;
            color: #1F7A4F;
            font-size: 9pt;
            font-weight: bold;
            letter-spacing: 0.3pt;
            padding-bottom: 5pt;
            border-bottom: 0.8pt solid #DFE7E2;
            margin-bottom: 4pt;
        }
        .qr-frame {
            text-align: center;
            padding: 2pt;
            background: #ffffff;
        }
        .qr-frame img {
            width: 44mm;
            height: 44mm;
            display: inline-block;
        }
        .code-box {
            margin: 4pt auto 6pt;
            padding: 5pt 8pt;
            background: #E8F3EC;
            border: 1.2pt solid #1F7A4F;
            border-radius: 6pt;
            text-align: center;
        }
        .code-label {
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 1pt;
            color: #1F7A4F;
            text-transform: uppercase;
            margin-bottom: 1.5pt;
        }
        .code-value {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 2.2pt;
            color: #12382A;
            line-height: 1.15;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1pt;
            font-size: 7.6pt;
        }
        table.meta td {
            padding: 2.6pt 2pt;
            border-bottom: 0.6pt solid #EDF2EF;
            vertical-align: top;
        }
        table.meta tr:last-child td {
            border-bottom: none;
        }
        table.meta td.k {
            color: #5D7066;
            font-weight: bold;
            width: 38%;
        }
        table.meta td.v {
            color: #12261C;
            font-weight: bold;
            text-align: right;
            width: 62%;
        }
        .hint {
            margin-top: 5pt;
            padding-top: 5pt;
            border-top: 0.8pt solid #DFE7E2;
            font-size: 6.6pt;
            line-height: 1.35;
            color: #5D7066;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="label-card">
        <div class="brand-header">{{ $label['brand_header'] }}</div>

        <div class="qr-frame">
            <img src="{{ $qrSvgDataUri }}" alt="QR Code {{ $label['kode_panen'] }}">
        </div>

        <div class="code-box">
            <div class="code-label">KODE VERIFIKASI</div>
            <div class="code-value">{{ $label['kode_verifikasi'] }}</div>
        </div>

        <table class="meta">
            <tr>
                <td class="k">Kode Panen</td>
                <td class="v">{{ $label['kode_panen'] }}</td>
            </tr>
            <tr>
                <td class="k">Komoditas</td>
                <td class="v">{{ $label['jenis_komoditas'] }}</td>
            </tr>
            <tr>
                <td class="k">Jumlah</td>
                <td class="v">{{ $label['jumlah_formatted'] }}</td>
            </tr>
            <tr>
                <td class="k">Tanggal Panen</td>
                <td class="v">{{ $label['tanggal_panen_formatted'] }}</td>
            </tr>
            <tr>
                <td class="k">Lahan / Kebun</td>
                <td class="v">{{ $label['nama_kebun'] }}</td>
            </tr>
        </table>

        <div class="hint">{{ $label['hint'] }}</div>
    </div>
</body>
</html>
