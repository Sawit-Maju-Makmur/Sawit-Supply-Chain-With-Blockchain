<?php

$appEnv = (string) env('APP_ENV', 'production');
$isAutomatedTestEnv = in_array($appEnv, ['testing', 'dusk'], true);

return [
    /*
    |--------------------------------------------------------------------------
    | Layar Pembuka (Splash Screen)
    |--------------------------------------------------------------------------
    |
    | Menampilkan layar pembuka berlogo PT Sawit Maju Makmur pada kunjungan
    | pertama tiap tab browser. Otomatis nonaktif pada lingkungan testing
    | dan Dusk agar pengujian otomatis tidak tertahan.
    |
    */
    'splash' => $isAutomatedTestEnv
        ? false
        : filter_var(env('UI_SPLASH', true), FILTER_VALIDATE_BOOLEAN),
];
