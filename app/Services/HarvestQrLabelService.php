<?php

namespace App\Services;

use App\Models\Harvest;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\ByteMatrix;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\CarbonInterface;
use RuntimeException;

class HarvestQrLabelService
{
    /**
     * Spesifikasi terpusat dari config/label_qr.php.
     *
     * @return array<string, mixed>
     */
    public function spec(): array
    {
        return (array) config('label_qr');
    }

    /**
     * Satu titik deteksi ketersediaan ekstensi PHP GD beserta fungsi dan font TTF yang dibutuhkan.
     * Method ini disengaja public agar dapat dipalsukan (mock) di pengujian.
     */
    public function isGdAvailable(): bool
    {
        if (
            ! extension_loaded('gd')
            || ! function_exists('imagecreatetruecolor')
            || ! function_exists('imagepng')
            || ! function_exists('imagejpeg')
            || ! function_exists('imagecreatefrompng')
            || ! function_exists('imagettftext')
        ) {
            return false;
        }

        $fonts = $this->fontPaths();

        return is_file($fonts['sans_regular'])
            && is_file($fonts['sans_bold'])
            && is_file($fonts['mono_bold']);
    }

    public function supportsGdRaster(): bool
    {
        return $this->isGdAvailable();
    }

    /**
     * Render SVG QR Code untuk pratinjau halaman web (dan cadangan jika GD tidak aktif).
     */
    public function renderSvg(Harvest $harvest, int $size = 320): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(
                size: $size,
                margin: 4,
                fill: Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(18, 38, 28)),
            ),
            new SvgImageBackEnd
        );

        $writer = new Writer($renderer);

        return $writer->writeString(
            $harvest->qr_url,
            Encoder::DEFAULT_BYTE_MODE_ENCODING,
            ErrorCorrectionLevel::H()
        );
    }

    /**
     * Render SVG data URI (tetap dipertahankan untuk kompatibilitas).
     */
    public function renderSvgDataUri(Harvest $harvest, int $size = 320): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->renderSvg($harvest, $size));
    }

    /**
     * Render data URI QR terbaik untuk DomPDF: PNG resolusi tinggi jika GD tersedia,
     * atau SVG lengkap dengan bingkai 4 sudut #1F7A4F jika GD tidak aktif.
     */
    public function renderPdfQrDataUri(Harvest $harvest, int $size = 660): string
    {
        if ($this->isGdAvailable()) {
            return 'data:image/png;base64,'.base64_encode($this->renderQrWithBracketsPngBinary($harvest, $size));
        }

        return 'data:image/svg+xml;base64,'.base64_encode($this->renderQrWithBracketsSvg($harvest, $size));
    }

    /**
     * Render SVG QR Code murni tanpa GD lengkap dengan quiet zone & bingkai 4 sudut #1F7A4F.
     */
    public function renderQrWithBracketsSvg(Harvest $harvest, int $targetSize = 660): string
    {
        $matrix = $this->encodeQrMatrix($harvest->qr_url);
        $matrixWidth = $matrix->getWidth();
        $quietModules = 2;
        $totalModules = $matrixWidth + ($quietModules * 2);

        $framePadPx = max(18, (int) round($targetSize * 0.04));
        $innerTarget = $targetSize - ($framePadPx * 2);
        $modulePx = max(2, (int) floor($innerTarget / $totalModules));
        $qrActualPx = $modulePx * $totalModules;
        $canvasSize = $qrActualPx + ($framePadPx * 2);

        $inkHex = (string) config('label_qr.colors.ink', '#12261C');
        $primaryHex = (string) config('label_qr.colors.primary', '#1F7A4F');

        $pathData = [];
        for ($y = 0; $y < $matrixWidth; $y++) {
            for ($x = 0; $x < $matrixWidth; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = $framePadPx + ($x + $quietModules) * $modulePx;
                    $py = $framePadPx + ($y + $quietModules) * $modulePx;
                    $pathData[] = "M{$px},{$py}h{$modulePx}v{$modulePx}h-{$modulePx}z";
                }
            }
        }

        $bLen = max(36, (int) round($canvasSize * 0.10));
        $bThick = max(6, (int) round($canvasSize * 0.014));
        $max = $canvasSize;

        $brackets = [
            // Kiri atas
            sprintf('<rect x="0" y="0" width="%d" height="%d" fill="%s"/>', $bLen, $bThick, $primaryHex),
            sprintf('<rect x="0" y="0" width="%d" height="%d" fill="%s"/>', $bThick, $bLen, $primaryHex),
            // Kanan atas
            sprintf('<rect x="%d" y="0" width="%d" height="%d" fill="%s"/>', $max - $bLen, $bLen, $bThick, $primaryHex),
            sprintf('<rect x="%d" y="0" width="%d" height="%d" fill="%s"/>', $max - $bThick, $bThick, $bLen, $primaryHex),
            // Kiri bawah
            sprintf('<rect x="0" y="%d" width="%d" height="%d" fill="%s"/>', $max - $bThick, $bLen, $bThick, $primaryHex),
            sprintf('<rect x="0" y="%d" width="%d" height="%d" fill="%s"/>', $max - $bLen, $bThick, $bLen, $primaryHex),
            // Kanan bawah
            sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="%s"/>', $max - $bLen, $max - $bThick, $bLen, $bThick, $primaryHex),
            sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="%s"/>', $max - $bThick, $max - $bLen, $bThick, $bLen, $primaryHex),
        ];

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 %1$d %1$d"><rect width="%1$d" height="%1$d" fill="#FFFFFF"/><path d="%2$s" fill="%3$s"/>%4$s</svg>',
            $canvasSize,
            implode('', $pathData),
            $inkHex,
            implode('', $brackets)
        );
    }

    /**
     * Render QR Code PNG tajam lengkap dengan quiet zone dan bingkai sudut tipis #1F7A4F (untuk konsistensi PDF & gambar).
     */
    public function renderQrWithBracketsPngBinary(Harvest $harvest, int $targetSize = 660): string
    {
        $matrix = $this->encodeQrMatrix($harvest->qr_url);
        $matrixWidth = $matrix->getWidth();
        $quietModules = 2;
        $totalModules = $matrixWidth + ($quietModules * 2);

        $framePadPx = max(18, (int) round($targetSize * 0.04));
        $innerTarget = $targetSize - ($framePadPx * 2);
        $modulePx = max(2, (int) floor($innerTarget / $totalModules));
        $qrActualPx = $modulePx * $totalModules;
        $canvasSize = $qrActualPx + ($framePadPx * 2);

        $img = imagecreatetruecolor($canvasSize, $canvasSize);
        if ($img === false) {
            throw new RuntimeException('Gagal menginisialisasi kanvas QR GD.');
        }

        $white = $this->allocateHex($img, '#FFFFFF');
        $dark = $this->allocateHex($img, (string) config('label_qr.colors.ink', '#12261C'));
        $primary = $this->allocateHex($img, (string) config('label_qr.colors.primary', '#1F7A4F'));
        imagefilledrectangle($img, 0, 0, $canvasSize - 1, $canvasSize - 1, $white);

        for ($y = 0; $y < $matrixWidth; $y++) {
            for ($x = 0; $x < $matrixWidth; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = $framePadPx + ($x + $quietModules) * $modulePx;
                    $py = $framePadPx + ($y + $quietModules) * $modulePx;
                    imagefilledrectangle($img, $px, $py, $px + $modulePx - 1, $py + $modulePx - 1, $dark);
                }
            }
        }

        $bracketLen = max(36, (int) round($canvasSize * 0.10));
        $bracketThick = max(6, (int) round($canvasSize * 0.014));
        $this->drawCornerBrackets($img, 0, 0, $canvasSize - 1, $canvasSize - 1, $bracketLen, $bracketThick, $primary);

        ob_start();
        imagepng($img, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    /**
     * Data URI logo putih PT Sawit Maju Makmur untuk DomPDF.
     * DomPDF membutuhkan GD untuk memuat PNG, sehingga saat GD tidak aktif dipakai versi JPEG
     * yang sudah diratakan di atas latar #12382A (tanpa ketergantungan GD).
     */
    public function logoWhiteDataUri(): string
    {
        if ($this->isGdAvailable()) {
            $pngPath = public_path((string) config('label_qr.brand.logo_white_path', 'images/brand/logo-white.png'));
            if (is_file($pngPath)) {
                $bytes = file_get_contents($pngPath);
                if ($bytes !== false) {
                    return 'data:image/png;base64,'.base64_encode($bytes);
                }
            }
        }

        $jpgPath = public_path((string) config('label_qr.brand.logo_white_jpg_path', 'images/brand/logo-white-on-deep.jpg'));
        if (is_file($jpgPath)) {
            $bytes = file_get_contents($jpgPath);
            if ($bytes !== false) {
                return 'data:image/jpeg;base64,'.base64_encode($bytes);
            }
        }

        return '';
    }

    /**
     * Render QR Code biner PNG tajam (tanpa anti-aliasing) langsung dari matriks BaconQrCode.
     */
    public function renderQrPngBinary(Harvest $harvest, int $targetSize = 640, int $quietModules = 2): string
    {
        $matrix = $this->encodeQrMatrix($harvest->qr_url);
        $matrixWidth = $matrix->getWidth();
        $totalModules = $matrixWidth + ($quietModules * 2);
        $modulePx = max(2, (int) floor($targetSize / $totalModules));
        $actualSize = $modulePx * $totalModules;

        $img = imagecreatetruecolor($actualSize, $actualSize);
        if ($img === false) {
            throw new RuntimeException('Gagal menginisialisasi kanvas QR GD.');
        }

        $white = $this->allocateHex($img, '#FFFFFF');
        $dark = $this->allocateHex($img, (string) config('label_qr.colors.ink', '#12261C'));
        imagefilledrectangle($img, 0, 0, $actualSize - 1, $actualSize - 1, $white);

        for ($y = 0; $y < $matrixWidth; $y++) {
            for ($x = 0; $x < $matrixWidth; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = ($x + $quietModules) * $modulePx;
                    $py = ($y + $quietModules) * $modulePx;
                    imagefilledrectangle($img, $px, $py, $px + $modulePx - 1, $py + $modulePx - 1, $dark);
                }
            }
        }

        ob_start();
        imagepng($img, null, 6);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    /**
     * Data label QR standar (tanpa token panjang, URL panjang, NIK, NPWP, atau alamat pemasok).
     *
     * @return array{
     *     app_name: string,
     *     company_name: string,
     *     brand_header: string,
     *     subtitle: string,
     *     code_label: string,
     *     kode_verifikasi: string,
     *     kode_verifikasi_raw: string,
     *     kode_panen: string,
     *     jenis_komoditas: string,
     *     jumlah_formatted: string,
     *     tanggal_panen_formatted: string,
     *     nama_kebun: string,
     *     hint: string,
     *     printed_at_formatted: string,
     *     filename_base: string
     * }
     */
    public function labelData(Harvest $harvest, ?CarbonInterface $printedAt = null): array
    {
        $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $harvest->kode_panen) ?: 'panen';
        $now = ($printedAt ?? now(config('app.timezone')))->copy()->locale('id');
        $brand = (array) config('label_qr.brand', []);

        return [
            'app_name' => (string) ($brand['app_name'] ?? 'SIPS Sawit'),
            'company_name' => (string) ($brand['company_name'] ?? 'PT Sawit Maju Makmur'),
            'brand_header' => ((string) ($brand['app_name'] ?? 'SIPS Sawit')).' · '.((string) ($brand['company_name'] ?? 'PT Sawit Maju Makmur')),
            'subtitle' => (string) ($brand['subtitle'] ?? 'LABEL VERIFIKASI HASIL PANEN'),
            'code_label' => (string) ($brand['code_label'] ?? 'KODE VERIFIKASI'),
            'kode_verifikasi' => $harvest->formatted_kode_verifikasi,
            'kode_verifikasi_raw' => (string) ($harvest->kode_verifikasi ?? ''),
            'kode_panen' => (string) $harvest->kode_panen,
            'jenis_komoditas' => (string) $harvest->jenis_komoditas,
            'jumlah_formatted' => number_format((float) $harvest->jumlah_kg, 2, ',', '.').' kg',
            'tanggal_panen_formatted' => $harvest->tanggal_panen?->locale('id')->translatedFormat('d F Y') ?? '-',
            'nama_kebun' => (string) ($harvest->lahan?->nama_kebun ?? '-'),
            'hint' => (string) ($brand['footer_hint'] ?? 'Pindai QR atau masukkan kode verifikasi di menu Pindai QR SIPS Sawit.'),
            'printed_at_formatted' => $now->translatedFormat('d F Y'),
            'filename_base' => 'QR-'.$safeCode,
        ];
    }

    /**
     * Render label QR lengkap berukuran A6 300 DPI (1240 x 1748 px) di server menggunakan GD + DejaVu TTF.
     *
     * @param  'png'|'jpg'  $format
     */
    public function renderLabelImage(Harvest $harvest, string $format = 'png', ?CarbonInterface $printedAt = null): string
    {
        if (! $this->supportsGdRaster()) {
            throw new RuntimeException('Ekstensi GD atau font DejaVu tidak tersedia.');
        }

        $spec = $this->spec();
        $label = $this->labelData($harvest, $printedAt);
        $colors = (array) $spec['colors'];
        $fonts = $this->fontPaths();

        $dpi = (float) $spec['dpi'];
        $mm = static fn (float $val): int => (int) round($val * ($dpi / 25.4));
        // PHP GD imagettftext menggunakan 96 DPI sebagai basis poin, sehingga skala 300 DPI = dpi / 96
        $pt = static fn (float $val): float => $val * ($dpi / 96.0);

        $pageW = (int) $spec['paper']['a6']['width_px'];   // 1240
        $pageH = (int) $spec['paper']['a6']['height_px'];  // 1748

        $img = imagecreatetruecolor($pageW, $pageH);
        if ($img === false) {
            throw new RuntimeException('Gagal membuat kanvas gambar label.');
        }

        imagealphablending($img, true);
        imagesavealpha($img, true);
        if (function_exists('imageantialias')) {
            @imageantialias($img, true);
        }

        // Warna-warna dari spesifikasi terpusat
        $cWhite = $this->allocateHex($img, $colors['white']);
        $cDeep = $this->allocateHex($img, $colors['deep']);
        $cPrimary = $this->allocateHex($img, $colors['primary']);
        $cGold = $this->allocateHex($img, $colors['gold']);
        $cCodeBg = $this->allocateHex($img, $colors['code_bg']);
        $cFooterBg = $this->allocateHex($img, $colors['footer_bg']);
        $cBorder = $this->allocateHex($img, $colors['border']);
        $cDivider = $this->allocateHex($img, $colors['divider']);
        $cInk = $this->allocateHex($img, $colors['ink']);
        $cMuted = $this->allocateHex($img, $colors['muted']);
        $cWhiteMuted = imagecolorallocatealpha($img, 255, 255, 255, 24); // ~81% putih

        // Latar halaman putih penuh (penting untuk JPG)
        imagefilledrectangle($img, 0, 0, $pageW - 1, $pageH - 1, $cWhite);

        // Koordinat kartu 93 x 136 mm tepat di tengah halaman (margin 6 mm)
        $cardW = $mm((float) $spec['card']['width_mm']);   // 1098
        $cardH = $mm((float) $spec['card']['height_mm']);  // 1606
        $cardX = (int) round(($pageW - $cardW) / 2);       // 71
        $cardY = (int) round(($pageH - $cardH) / 2);       // 71
        $cardR = $mm((float) $spec['card']['radius_mm']);  // 35
        $borderPx = max(2, $mm((float) $spec['card']['border_mm'])); // 5
        $padX = $mm((float) $spec['card']['padding_x_mm']); // 59

        // Isi dasar kartu putih
        $this->fillRoundedRect($img, $cardX, $cardY, $cardW, $cardH, $cardR, $cWhite);

        // 1. Header #12382A sudut atas membulat + garis emas #D98E04
        $headerH = $mm((float) $spec['card']['header_height_mm']); // 189
        $goldH = $mm((float) $spec['card']['gold_bar_mm']);        // 13
        $this->fillTopRoundedRect($img, $cardX, $cardY, $cardW, $headerH, $cardR, $cDeep);
        imagefilledrectangle($img, $cardX, $cardY + $headerH, $cardX + $cardW - 1, $cardY + $headerH + $goldH - 1, $cGold);

        // Logo putih SMM di kiri header
        $logoPath = public_path((string) $spec['brand']['logo_white_path']);
        if (is_file($logoPath)) {
            $logoSrc = @imagecreatefrompng($logoPath);
            if ($logoSrc !== false) {
                $srcW = imagesx($logoSrc);
                $srcH = imagesy($logoSrc);
                $targetLogoH = $mm(9.0);
                $targetLogoW = (int) round($targetLogoH * ($srcW / max(1, $srcH)));
                $logoX = $cardX + $padX;
                $logoY = $cardY + (int) round(($headerH - $targetLogoH) / 2);
                imagecopyresampled($img, $logoSrc, $logoX, $logoY, 0, 0, $targetLogoW, $targetLogoH, $srcW, $srcH);
                imagedestroy($logoSrc);
            }
        }

        // Teks merek di kanan header
        $rightEdge = $cardX + $cardW - $padX;
        $this->drawTextRight($img, $pt(10.5), $fonts['sans_bold'], $cWhite, $label['app_name'], $rightEdge, $cardY + $mm(7.6));
        $this->drawTextRight($img, $pt(6.7), $fonts['sans_regular'], $cWhiteMuted, $label['company_name'], $rightEdge, $cardY + $mm(11.8));

        // 2. Judul kecil di tengah: LABEL VERIFIKASI HASIL PANEN
        $cursorY = $cardY + $headerH + $goldH + $mm(4.8);
        $this->drawTextCenteredSpaced(
            $img,
            $pt(6.6),
            $fonts['sans_bold'],
            $cPrimary,
            $label['subtitle'],
            $cardX + (int) round($cardW / 2),
            $cursorY,
            3.5
        );

        // 3. QR Code besar di tengah + bingkai sudut tipis #1F7A4F
        $qrTargetPx = $mm((float) $spec['card']['qr_size_mm'] - 2.0);    // ~590
        $framePadPx = $mm((float) $spec['card']['qr_frame_pad_mm']);     // ~26
        $bracketLen = $mm((float) $spec['card']['qr_bracket_len_mm']);   // ~65
        $bracketThick = max(4, $mm((float) $spec['card']['qr_bracket_thick_mm'])); // ~9

        $matrix = $this->encodeQrMatrix($harvest->qr_url);
        $matrixWidth = $matrix->getWidth();
        $quietModules = 2;
        $totalModules = $matrixWidth + ($quietModules * 2);
        $modulePx = max(2, (int) floor($qrTargetPx / $totalModules));
        $qrActualPx = $modulePx * $totalModules;

        $qrX = $cardX + (int) round(($cardW - $qrActualPx) / 2);
        $qrY = $cursorY + $mm(4.0);

        // Latar putih area QR
        $frameX1 = $qrX - $framePadPx;
        $frameY1 = $qrY - $framePadPx;
        $frameX2 = $qrX + $qrActualPx + $framePadPx - 1;
        $frameY2 = $qrY + $qrActualPx + $framePadPx - 1;
        imagefilledrectangle($img, $frameX1, $frameY1, $frameX2, $frameY2, $cWhite);

        // Gambar modul QR (piksel presisi)
        for ($my = 0; $my < $matrixWidth; $my++) {
            for ($mx = 0; $mx < $matrixWidth; $mx++) {
                if ($matrix->get($mx, $my) === 1) {
                    $px = $qrX + ($mx + $quietModules) * $modulePx;
                    $py = $qrY + ($my + $quietModules) * $modulePx;
                    imagefilledrectangle($img, $px, $py, $px + $modulePx - 1, $py + $modulePx - 1, $cInk);
                }
            }
        }

        // Bingkai 4 sudut #1F7A4F di luar area quiet zone QR
        $this->drawCornerBrackets($img, $frameX1, $frameY1, $frameX2, $frameY2, $bracketLen, $bracketThick, $cPrimary);

        // 4. Kotak Kode Verifikasi (#E8F3EC, border #1F7A4F)
        $boxX = $cardX + $padX;
        $boxW = $cardW - ($padX * 2);
        $boxH = $mm(13.8);
        $boxY = $frameY2 + $mm(2.8);
        $boxR = $mm(2.2);

        $this->fillRoundedRect($img, $boxX, $boxY, $boxW, $boxH, $boxR, $cCodeBg);
        $this->strokeRoundedRect($img, $boxX, $boxY, $boxW, $boxH, $boxR, $cPrimary, $borderPx);

        $centerX = $cardX + (int) round($cardW / 2);
        $this->drawTextCenteredSpaced(
            $img,
            $pt(6.0),
            $fonts['sans_bold'],
            $cPrimary,
            $label['code_label'],
            $centerX,
            $boxY + $mm(4.3),
            3.0
        );
        $this->drawTextCenteredSpaced(
            $img,
            $pt(14.5),
            $fonts['mono_bold'],
            $cDeep,
            $label['kode_verifikasi'],
            $centerX,
            $boxY + $mm(11.1),
            6.5
        );

        // 5. Tabel informasi 2 kolom dengan pembungkusan baris aman
        $footerH = $mm((float) $spec['card']['footer_height_mm']); // 142
        $footerY = $cardY + $cardH - $footerH;

        $rows = [
            ['Kode Panen', $label['kode_panen']],
            ['Komoditas', $label['jenis_komoditas']],
            ['Jumlah', $label['jumlah_formatted']],
            ['Tanggal Panen', $label['tanggal_panen_formatted']],
            ['Lahan / Kebun', $label['nama_kebun']],
        ];

        $tableLeft = $cardX + $padX;
        $tableRight = $cardX + $cardW - $padX;
        $tableW = $tableRight - $tableLeft;
        $maxValW = (int) round($tableW * 0.63);

        $fontLabelSize = $pt(7.2);
        $fontValSize = $pt(7.2);
        $lineH = $mm(3.3);
        $rowPadTop = $mm(1.2);
        $rowPadBot = $mm(1.3);

        $preparedRows = [];
        foreach ($rows as [$k, $v]) {
            $lines = $this->wrapTtfText($v, $fonts['sans_bold'], $fontValSize, $maxValW, 2);
            $preparedRows[] = ['key' => $k, 'lines' => $lines];
        }

        $rowY = $boxY + $boxH + $mm(2.4);
        $maxTableBottom = $footerY - $mm(1.2);

        foreach ($preparedRows as $idx => $row) {
            $lineCount = count($row['lines']);
            $rowHeight = $rowPadTop + ($lineCount * $lineH) + $rowPadBot;
            if ($rowY + $rowHeight > $maxTableBottom) {
                $rowHeight = max($lineH + $mm(1.0), $maxTableBottom - $rowY);
            }

            $baselineY = $rowY + $rowPadTop + (int) round($fontValSize * 1.15);
            imagettftext($img, $fontLabelSize, 0, $tableLeft, $baselineY, $cMuted, $fonts['sans_bold'], $row['key']);

            foreach ($row['lines'] as $lIdx => $lineText) {
                $this->drawTextRight($img, $fontValSize, $fonts['sans_bold'], $cInk, $lineText, $tableRight, $baselineY + ($lIdx * $lineH));
            }

            $rowY += $rowHeight;
            if ($idx < count($preparedRows) - 1 && $rowY < $maxTableBottom) {
                imagefilledrectangle($img, $tableLeft, $rowY - 1, $tableRight, $rowY, $cDivider);
            }
        }

        // 6. Footer #F3F6F4 sudut bawah membulat
        $this->fillBottomRoundedRect($img, $cardX, $footerY, $cardW, $footerH, $cardR, $cFooterBg);
        imagefilledrectangle($img, $cardX, $footerY, $cardX + $cardW - 1, $footerY + 2, $cBorder);

        $hintLines = $this->wrapTtfText($label['hint'], $fonts['sans_regular'], $pt(6.0), $tableW, 2);
        $hintStartY = $footerY + $mm(4.3);
        foreach ($hintLines as $hIdx => $hLine) {
            $this->drawTextCentered($img, $pt(6.0), $fonts['sans_regular'], $cMuted, $hLine, $centerX, $hintStartY + ($hIdx * $mm(2.7)));
        }

        $printedText = 'Dicetak: '.$label['printed_at_formatted'];
        $this->drawTextCentered($img, $pt(5.7), $fonts['sans_bold'], $cMuted, $printedText, $centerX, $footerY + $footerH - $mm(2.8));

        // Bingkai luar kartu tipis #DFE7E2 (digambar terakhir agar sudut bersih)
        $this->strokeRoundedRect($img, $cardX, $cardY, $cardW, $cardH, $cardR, $cBorder, $borderPx);

        ob_start();
        if ($format === 'jpg') {
            imageinterlace($img, true);
            imagejpeg($img, null, (int) ($spec['jpg_quality'] ?? 92));
        } else {
            imagepng($img, null, 6);
        }
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    private function encodeQrMatrix(string $payload): ByteMatrix
    {
        return Encoder::encode(
            $payload,
            ErrorCorrectionLevel::H(),
            Encoder::DEFAULT_BYTE_MODE_ENCODING
        )->getMatrix();
    }

    /**
     * @return array{sans_regular: string, sans_bold: string, mono_bold: string}
     */
    private function fontPaths(): array
    {
        $fonts = (array) config('label_qr.fonts', []);

        return [
            'sans_regular' => base_path((string) ($fonts['sans_regular'] ?? 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf')),
            'sans_bold' => base_path((string) ($fonts['sans_bold'] ?? 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf')),
            'mono_bold' => base_path((string) ($fonts['mono_bold'] ?? 'vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Bold.ttf')),
        ];
    }

    private function allocateHex(\GdImage $img, string $hex): int
    {
        $clean = ltrim($hex, '#');
        $r = hexdec(substr($clean, 0, 2));
        $g = hexdec(substr($clean, 2, 2));
        $b = hexdec(substr($clean, 4, 2));

        return (int) imagecolorallocate($img, (int) $r, (int) $g, (int) $b);
    }

    private function fillRoundedRect(\GdImage $img, int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        $r = min($r, (int) floor($w / 2), (int) floor($h / 2));
        imagefilledrectangle($img, $x + $r, $y, $x + $w - $r - 1, $y + $h - 1, $color);
        imagefilledrectangle($img, $x, $y + $r, $x + $w - 1, $y + $h - $r - 1, $color);
        imagefilledellipse($img, $x + $r, $y + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x + $w - $r - 1, $y + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x + $r, $y + $h - $r - 1, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x + $w - $r - 1, $y + $h - $r - 1, $r * 2, $r * 2, $color);
    }

    private function fillTopRoundedRect(\GdImage $img, int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        $r = min($r, (int) floor($w / 2), $h);
        imagefilledrectangle($img, $x + $r, $y, $x + $w - $r - 1, $y + $h - 1, $color);
        imagefilledrectangle($img, $x, $y + $r, $x + $w - 1, $y + $h - 1, $color);
        imagefilledellipse($img, $x + $r, $y + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x + $w - $r - 1, $y + $r, $r * 2, $r * 2, $color);
    }

    private function fillBottomRoundedRect(\GdImage $img, int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        $r = min($r, (int) floor($w / 2), $h);
        imagefilledrectangle($img, $x, $y, $x + $w - 1, $y + $h - $r - 1, $color);
        imagefilledrectangle($img, $x + $r, $y + $h - $r, $x + $w - $r - 1, $y + $h - 1, $color);
        imagefilledellipse($img, $x + $r, $y + $h - $r - 1, $r * 2, $r * 2, $color);
        imagefilledellipse($img, $x + $w - $r - 1, $y + $h - $r - 1, $r * 2, $r * 2, $color);
    }

    private function strokeRoundedRect(\GdImage $img, int $x, int $y, int $w, int $h, int $r, int $color, int $thickness): void
    {
        $r = min($r, (int) floor($w / 2), (int) floor($h / 2));
        for ($i = 0; $i < $thickness; $i++) {
            $ix = $x + $i;
            $iy = $y + $i;
            $iw = $w - ($i * 2);
            $ih = $h - ($i * 2);
            $ir = max(1, $r - $i);
            $d = $ir * 2;

            imageline($img, $ix + $ir, $iy, $ix + $iw - $ir - 1, $iy, $color);
            imageline($img, $ix + $ir, $iy + $ih - 1, $ix + $iw - $ir - 1, $iy + $ih - 1, $color);
            imageline($img, $ix, $iy + $ir, $ix, $iy + $ih - $ir - 1, $color);
            imageline($img, $ix + $iw - 1, $iy + $ir, $ix + $iw - 1, $iy + $ih - $ir - 1, $color);

            imagearc($img, $ix + $ir, $iy + $ir, $d, $d, 180, 270, $color);
            imagearc($img, $ix + $iw - $ir - 1, $iy + $ir, $d, $d, 270, 360, $color);
            imagearc($img, $ix + $iw - $ir - 1, $iy + $ih - $ir - 1, $d, $d, 0, 90, $color);
            imagearc($img, $ix + $ir, $iy + $ih - $ir - 1, $d, $d, 90, 180, $color);
        }
    }

    private function drawCornerBrackets(
        \GdImage $img,
        int $x1,
        int $y1,
        int $x2,
        int $y2,
        int $len,
        int $thick,
        int $color
    ): void {
        // Kiri atas
        imagefilledrectangle($img, $x1, $y1, $x1 + $len, $y1 + $thick - 1, $color);
        imagefilledrectangle($img, $x1, $y1, $x1 + $thick - 1, $y1 + $len, $color);
        // Kanan atas
        imagefilledrectangle($img, $x2 - $len, $y1, $x2, $y1 + $thick - 1, $color);
        imagefilledrectangle($img, $x2 - $thick + 1, $y1, $x2, $y1 + $len, $color);
        // Kiri bawah
        imagefilledrectangle($img, $x1, $y2 - $thick + 1, $x1 + $len, $y2, $color);
        imagefilledrectangle($img, $x1, $y2 - $len, $x1 + $thick - 1, $y2, $color);
        // Kanan bawah
        imagefilledrectangle($img, $x2 - $len, $y2 - $thick + 1, $x2, $y2, $color);
        imagefilledrectangle($img, $x2 - $thick + 1, $y2 - $len, $x2, $y2, $color);
    }

    private function drawTextCentered(\GdImage $img, float $size, string $font, int $color, string $text, int $centerX, int $baselineY): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        $textW = $box !== false ? (int) abs($box[2] - $box[0]) : 0;
        $x = $centerX - (int) round($textW / 2);
        imagettftext($img, $size, 0, $x, $baselineY, $color, $font, $text);
    }

    private function drawTextCenteredSpaced(
        \GdImage $img,
        float $size,
        string $font,
        int $color,
        string $text,
        int $centerX,
        int $baselineY,
        float $extraSpacingPx
    ): void {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $widths = [];
        $totalW = 0.0;
        foreach ($chars as $idx => $ch) {
            $box = imagettfbbox($size, 0, $font, $ch);
            $w = $box !== false ? (float) ($box[2] - $box[0]) : ($size * 0.6);
            if ($ch === ' ') {
                $w = $size * 0.35;
            }
            $widths[] = $w;
            $totalW += $w + ($idx < count($chars) - 1 ? $extraSpacingPx : 0.0);
        }

        $cursorX = $centerX - ($totalW / 2.0);
        foreach ($chars as $idx => $ch) {
            if ($ch !== ' ') {
                imagettftext($img, $size, 0, (int) round($cursorX), $baselineY, $color, $font, $ch);
            }
            $cursorX += $widths[$idx] + $extraSpacingPx;
        }
    }

    private function drawTextRight(\GdImage $img, float $size, string $font, int $color, string $text, int $rightX, int $baselineY): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        $textW = $box !== false ? (int) abs($box[2] - $box[0]) : 0;
        $x = $rightX - $textW;
        imagettftext($img, $size, 0, $x, $baselineY, $color, $font, $text);
    }

    /**
     * Bungkus teks TTF ke beberapa baris agar tidak melebihi lebar maksimum.
     *
     * @return list<string>
     */
    private function wrapTtfText(string $text, string $font, float $size, int $maxWidth, int $maxLines = 2): array
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($words === []) {
            return ['-'];
        }

        $lines = [];
        $current = '';

        foreach ($words as $index => $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            $box = imagettfbbox($size, 0, $font, $candidate);
            $w = $box !== false ? (int) abs($box[2] - $box[0]) : 0;

            if ($w <= $maxWidth || $current === '') {
                $current = $candidate;
            } else {
                $lines[] = $current;
                if (count($lines) >= $maxLines - 1) {
                    $current = implode(' ', array_slice($words, $index));
                    break;
                }
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        // Potong dengan elipsis hanya jika baris terakhir masih meluber dari kolom
        $lastIdx = count($lines) - 1;
        $last = $lines[$lastIdx];
        while (mb_strlen($last) > 3) {
            $box = imagettfbbox($size, 0, $font, $last);
            $w = $box !== false ? (int) abs($box[2] - $box[0]) : 0;
            if ($w <= $maxWidth) {
                break;
            }
            $last = mb_substr($last, 0, -2).'…';
        }
        $lines[$lastIdx] = $last;

        return array_slice($lines, 0, $maxLines);
    }
}
