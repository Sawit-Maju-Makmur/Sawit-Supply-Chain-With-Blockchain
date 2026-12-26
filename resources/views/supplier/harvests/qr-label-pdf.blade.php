@php
    $paper = ($paper ?? 'a6') === 'a4' ? 'a4' : 'a6';
    $colors = $spec['colors'] ?? [];
    $cardSpec = $spec['card'] ?? [];
    $isA4 = $paper === 'a4';
    // Lebar konten kartu = 93mm - (2 * 0.4mm border) = 92.2mm agar total tepat 93.0mm di DomPDF
    $cardInnerWidthMm = number_format((float) ($cardSpec['width_mm'] ?? 93.0) - (2 * (float) ($cardSpec['border_mm'] ?? 0.4)), 2, '.', '');
    $cardBorderMm = number_format((float) ($cardSpec['border_mm'] ?? 0.4), 2, '.', '');
    $pageMarginMm = number_format((float) ($spec['paper']['a6']['margin_mm'] ?? 6.0), 2, '.', '');
    $a4TopOffsetMm = number_format((float) ($spec['paper']['a4']['top_offset_mm'] ?? 14.0), 2, '.', '');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Label QR – {{ $label['kode_panen'] }}</title>
    <style>
        @page {
            size: {{ $isA4 ? '210mm 297mm' : '105mm 148mm' }};
            margin: 0;
        }
        html, body {
            margin: 0;
            padding: 0;
            width: {{ $isA4 ? '210mm' : '105mm' }};
            background: {{ $colors['white'] ?? '#FFFFFF' }};
            font-family: 'DejaVu Sans', sans-serif;
            color: {{ $colors['ink'] ?? '#12261C' }};
        }

        .a4-cut-box {
            width: 104.2mm;
            margin: {{ $a4TopOffsetMm }}mm auto 0 auto;
            border: 0.4mm dashed {{ $colors['cut_line'] ?? '#94A3B8' }};
            padding: 5.6mm 0 5.6mm 0;
            text-align: center;
        }
        .a4-cut-note {
            width: 105mm;
            margin: 3mm auto 0 auto;
            text-align: center;
            font-size: 7pt;
            color: {{ $colors['muted'] ?? '#5D7066' }};
        }

        .label-card {
            width: {{ $cardInnerWidthMm }}mm;
            margin: {{ $isA4 ? '0 auto' : $pageMarginMm.'mm auto 0 auto' }};
            border: {{ $cardBorderMm }}mm solid {{ $colors['border'] ?? '#DFE7E2' }};
            border-radius: 3mm;
            background: {{ $colors['white'] ?? '#FFFFFF' }};
            overflow: hidden;
            text-align: left;
        }

        /* 1. Header #12382A + garis aksen emas #D98E04 */
        table.brand-header {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            background: {{ $colors['deep'] ?? '#12382A' }};
        }
        table.brand-header td.logo-cell {
            width: 34mm;
            padding: 2.6mm 0 2.6mm 4.6mm;
            vertical-align: middle;
        }
        table.brand-header td.logo-cell img {
            height: 8.2mm;
            width: auto;
            display: block;
        }
        table.brand-header td.title-cell {
            padding: 2.3mm 4.6mm 2.3mm 2mm;
            text-align: right;
            vertical-align: middle;
        }
        .app-name {
            color: #FFFFFF;
            font-size: 10.5pt;
            font-weight: bold;
            line-height: 1.15;
            margin: 0;
        }
        .company-name {
            color: #DCE9E2;
            font-size: 6.7pt;
            font-weight: normal;
            line-height: 1.2;
            margin: 0.6mm 0 0 0;
        }
        .gold-accent {
            height: 1.1mm;
            line-height: 1.1mm;
            font-size: 1pt;
            background: {{ $colors['gold'] ?? '#D98E04' }};
        }

        /* 2. Subjudul kecil di tengah */
        .subtitle-bar {
            text-align: center;
            padding: 2.2mm 4.6mm 1.2mm 4.6mm;
            font-size: 6.6pt;
            font-weight: bold;
            letter-spacing: 0.9pt;
            color: {{ $colors['primary'] ?? '#1F7A4F' }};
            text-transform: uppercase;
        }

        /* 3. QR Code dengan bingkai 4 sudut #1F7A4F */
        .qr-section {
            text-align: center;
            padding: 0 4.6mm 1.8mm 4.6mm;
            line-height: 0;
        }
        .qr-section img {
            width: 52mm;
            height: 52mm;
            display: inline-block;
        }

        /* 4. Kotak Kode Verifikasi */
        .code-wrap {
            padding: 0 4.6mm 1.8mm 4.6mm;
        }
        table.code-box {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: {{ $colors['code_bg'] ?? '#E8F3EC' }};
            border: 0.45mm solid {{ $colors['primary'] ?? '#1F7A4F' }};
            border-radius: 2.2mm;
        }
        table.code-box td {
            padding: 1.5mm 2.5mm 1.7mm 2.5mm;
            text-align: center;
        }
        .code-label {
            font-size: 6pt;
            font-weight: bold;
            letter-spacing: 1pt;
            color: {{ $colors['primary'] ?? '#1F7A4F' }};
            text-transform: uppercase;
            margin: 0 0 0.7mm 0;
        }
        .code-value {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 14.5pt;
            font-weight: bold;
            letter-spacing: 2.2pt;
            color: {{ $colors['deep'] ?? '#12382A' }};
            line-height: 1.1;
            margin: 0;
        }

        /* 5. Tabel Informasi Panen */
        .meta-wrap {
            padding: 0 4.6mm 1.6mm 4.6mm;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.1pt;
        }
        table.meta-table td {
            padding: 1.15mm 0.4mm;
            border-bottom: 0.25mm solid {{ $colors['divider'] ?? '#E7EEEA' }};
            vertical-align: top;
            line-height: 1.22;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        table.meta-table tr:last-child td {
            border-bottom: none;
        }
        table.meta-table td.k {
            width: 37%;
            color: {{ $colors['muted'] ?? '#5D7066' }};
            font-weight: bold;
        }
        table.meta-table td.v {
            width: 63%;
            color: {{ $colors['ink'] ?? '#12261C' }};
            font-weight: bold;
            text-align: right;
        }

        /* 6. Footer #F3F6F4 */
        .footer-box {
            background: {{ $colors['footer_bg'] ?? '#F3F6F4' }};
            border-top: 0.3mm solid {{ $colors['border'] ?? '#DFE7E2' }};
            padding: 1.8mm 4.6mm 1.9mm 4.6mm;
            text-align: center;
        }
        .footer-hint {
            font-size: 6pt;
            line-height: 1.3;
            color: {{ $colors['muted'] ?? '#5D7066' }};
            margin: 0 0 1.0mm 0;
        }
        .footer-date {
            font-size: 5.7pt;
            font-weight: bold;
            color: {{ $colors['muted'] ?? '#5D7066' }};
            margin: 0;
        }
    </style>
</head>
<body>
    @if ($isA4)
        <div class="a4-cut-box">
    @endif

    <div class="label-card">
                        {{-- 1. Header #12382A + Logo Putih + Aksen Emas --}}
                        <table class="brand-header">
                            <tr>
                                <td class="logo-cell">
                                    @if (! empty($logoWhiteDataUri))
                                        <img src="{{ $logoWhiteDataUri }}" alt="{{ $label['company_name'] }}">
                                    @endif
                                </td>
                                <td class="title-cell">
                                    <div class="app-name">{{ $label['app_name'] }}</div>
                                    <div class="company-name">{{ $label['company_name'] }}</div>
                                </td>
                            </tr>
                        </table>
                        <div class="gold-accent">&nbsp;</div>

                        {{-- 2. Subjudul --}}
                        <div class="subtitle-bar">{{ $label['subtitle'] }}</div>

                        {{-- 3. QR Code dengan bingkai 4 sudut #1F7A4F --}}
                        <div class="qr-section">
                            <img src="{{ $qrDataUri }}" alt="QR Code {{ $label['kode_panen'] }}">
                        </div>

                        {{-- 4. Kotak Kode Verifikasi --}}
                        <div class="code-wrap">
                            <table class="code-box">
                                <tr>
                                    <td>
                                        <div class="code-label">{{ $label['code_label'] }}</div>
                                        <div class="code-value">{{ $label['kode_verifikasi'] }}</div>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        {{-- 5. Tabel Informasi Panen --}}
                        <div class="meta-wrap">
                            <table class="meta-table">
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
                        </div>

                        {{-- 6. Footer --}}
                        <div class="footer-box">
                            <p class="footer-hint">{{ $label['hint'] }}</p>
                            <p class="footer-date">Dicetak: {{ $label['printed_at_formatted'] }}</p>
                        </div>
                    </div>

    @if ($isA4)
        </div>
        <div class="a4-cut-note">Garis potong A6 (105 &times; 148 mm) &mdash; {{ $label['app_name'] }} &middot; {{ $label['company_name'] }}</div>
    @endif
</body>
</html>
