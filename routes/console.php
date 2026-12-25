<?php

use App\Console\Commands\CheckDocumentExpiry;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Jadwal pemeriksaan kedaluwarsa dokumen (setiap hari pukul 07:00) ──────────
Schedule::command(CheckDocumentExpiry::class, ['--days=7'])
    ->dailyAt('07:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/document-expiry.log'));

// ── Bersihkan pendaftaran OTP yang kedaluwarsa setiap jam ─────────────────────
Schedule::call(fn () => OtpService::cleanupExpired())->hourly();

