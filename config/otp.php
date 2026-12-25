<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Driver OTP
    |--------------------------------------------------------------------------
    |
    | Driver yang dipakai untuk mengirim dan memverifikasi kode OTP registrasi.
    | Nilai bawaan 'demo' tidak mengirim SMS/email dan hanya aktif jika
    | APP_ENV bukan 'production'.
    |
    */
    'driver' => env('OTP_DRIVER', 'demo'),

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Mode Demo
    |--------------------------------------------------------------------------
    */
    'demo_code' => env('OTP_DEMO_CODE', '123456'),

    'demo_hint' => filter_var(env('OTP_DEMO_HINT', true), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Aturan Keamanan OTP
    |--------------------------------------------------------------------------
    */
    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),

    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),

    'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
];
