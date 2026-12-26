<?php

namespace App\Services;

use App\Models\Harvest;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class HarvestQrLabelService
{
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

    public function renderSvgDataUri(Harvest $harvest, int $size = 320): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($this->renderSvg($harvest, $size));
    }

    /**
     * Data label QR standar (tanpa token panjang, URL panjang, NIK, NPWP, atau alamat pemasok).
     *
     * @return array{
     *     brand_header: string,
     *     kode_verifikasi: string,
     *     kode_verifikasi_raw: string,
     *     kode_panen: string,
     *     jenis_komoditas: string,
     *     jumlah_formatted: string,
     *     tanggal_panen_formatted: string,
     *     nama_kebun: string,
     *     hint: string,
     *     filename_base: string
     * }
     */
    public function labelData(Harvest $harvest): array
    {
        $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $harvest->kode_panen) ?: 'panen';

        return [
            'brand_header' => 'SIPS Sawit · Sawit Maju Makmur',
            'kode_verifikasi' => $harvest->formatted_kode_verifikasi,
            'kode_verifikasi_raw' => (string) ($harvest->kode_verifikasi ?? ''),
            'kode_panen' => (string) $harvest->kode_panen,
            'jenis_komoditas' => (string) $harvest->jenis_komoditas,
            'jumlah_formatted' => number_format((float) $harvest->jumlah_kg, 2, ',', '.').' kg',
            'tanggal_panen_formatted' => $harvest->tanggal_panen?->locale('id')->translatedFormat('d F Y') ?? '-',
            'nama_kebun' => (string) ($harvest->lahan?->nama_kebun ?? '-'),
            'hint' => 'Pindai QR untuk verifikasi. Tidak bisa memindai? Masukkan kode verifikasi di menu Pindai QR.',
            'filename_base' => 'QR-'.$safeCode,
        ];
    }
}
