<?php

/*
 * SCRUM-25 - Pengaturan self-assessment sustainability & traceability.
 * (Pertanyaan disimpan di database: tabel assessment_questions.)
 * Jawaban: ya = 2 poin, sebagian = 1 poin, tidak = 0 poin.
 */
return [
    'options' => [
        'ya'        => ['label' => 'Ya',        'score' => 2],
        'sebagian'  => ['label' => 'Sebagian',  'score' => 1],
        'tidak'     => ['label' => 'Tidak',     'score' => 0],
    ],

    // Judul tiap kategori. Daftar pertanyaannya sekarang disimpan di tabel `assessment_questions`.
    'categories' => [
        'traceability' => 'A. Ketertelusuran (Traceability)',
        'lingkungan'   => 'B. Praktik Ramah Lingkungan',
        'sosial'       => 'C. Sosial & Kepatuhan',
    ],

    // Batas persentase tingkat kepatuhan
    'levels' => [
        ['min' => 80, 'label' => 'Tinggi',  'class' => 'badge-high',   'note' => 'Praktik sudah sangat baik, pertahankan dan siapkan sertifikasi.'],
        ['min' => 60, 'label' => 'Sedang',  'class' => 'badge-medium', 'note' => 'Cukup baik, perbaiki poin yang masih "Sebagian" atau "Tidak".'],
        ['min' => 0,  'label' => 'Rendah',  'class' => 'badge-low',    'note' => 'Perlu pendampingan dan perbaikan praktik secara bertahap.'],
    ],
];
