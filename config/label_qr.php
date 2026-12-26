<?php

return [
    'dpi' => 300,

    // Kertas A6 portrait (105 x 148 mm) & A4 portrait (210 x 297 mm)
    'paper' => [
        'a6' => [
            'width_mm' => 105.0,
            'height_mm' => 148.0,
            'margin_mm' => 6.0,
            'width_px' => 1240,
            'height_px' => 1748,
        ],
        'a4' => [
            'width_mm' => 210.0,
            'height_mm' => 297.0,
            'top_offset_mm' => 14.0,
        ],
    ],

    // Dimensi kartu label tetap 93 x 136 mm (A6 minus margin 6 mm tiap sisi)
    'card' => [
        'width_mm' => 93.0,
        'height_mm' => 136.0,
        'border_mm' => 0.4,
        'radius_mm' => 3.0,
        'padding_x_mm' => 5.0,
        'header_height_mm' => 16.0,
        'gold_bar_mm' => 1.1,
        'qr_size_mm' => 52.0,
        'qr_frame_pad_mm' => 2.2,
        'qr_bracket_len_mm' => 5.5,
        'qr_bracket_thick_mm' => 0.75,
        'footer_height_mm' => 12.0,
    ],

    'colors' => [
        'white' => '#FFFFFF',
        'deep' => '#12382A',
        'primary' => '#1F7A4F',
        'gold' => '#D98E04',
        'code_bg' => '#E8F3EC',
        'footer_bg' => '#F3F6F4',
        'border' => '#DFE7E2',
        'divider' => '#E7EEEA',
        'ink' => '#12261C',
        'muted' => '#5D7066',
        'cut_line' => '#94A3B8',
    ],

    'brand' => [
        'app_name' => 'SIPS Sawit',
        'company_name' => 'PT Sawit Maju Makmur',
        'subtitle' => 'LABEL VERIFIKASI HASIL PANEN',
        'code_label' => 'KODE VERIFIKASI',
        'footer_hint' => 'Pindai QR atau masukkan kode verifikasi di menu Pindai QR SIPS Sawit.',
        'logo_white_path' => 'images/brand/logo-white.png',
        'logo_white_jpg_path' => 'images/brand/logo-white-on-deep.jpg',
    ],

    'fonts' => [
        'sans_regular' => 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf',
        'sans_bold' => 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf',
        'mono_bold' => 'vendor/dompdf/dompdf/lib/fonts/DejaVuSansMono-Bold.ttf',
    ],

    'jpg_quality' => 92,
];
