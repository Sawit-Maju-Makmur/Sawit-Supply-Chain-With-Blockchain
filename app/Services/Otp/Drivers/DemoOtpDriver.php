<?php

namespace App\Services\Otp\Drivers;

use App\Models\PendingRegistration;
use App\Services\Otp\Contracts\OtpChannel;
use App\Services\Otp\OtpResult;
use Illuminate\Support\Facades\Log;

class DemoOtpDriver implements OtpChannel
{
    public const ERROR_PRODUCTION_GUARD = 'demo_disabled_in_production';

    public function send(PendingRegistration $pending): OtpResult
    {
        if ($this->isBlockedInProduction()) {
            Log::warning('Pengiriman OTP demo ditolak karena APP_ENV=production.', [
                'email' => $pending->email,
                'driver' => 'demo',
            ]);

            return OtpResult::fail(
                'Verifikasi OTP belum dikonfigurasi untuk lingkungan produksi. Silakan hubungi administrator.',
                self::ERROR_PRODUCTION_GUARD
            );
        }

        // Mode demo: tidak mengirim SMS atau email sungguhan.
        return OtpResult::ok('Kode verifikasi baru telah dikirim (mode demo).');
    }

    public function verify(PendingRegistration $pending, string $code): OtpResult
    {
        if ($this->isBlockedInProduction()) {
            Log::warning('Verifikasi OTP demo ditolak karena APP_ENV=production.', [
                'email' => $pending->email,
                'driver' => 'demo',
            ]);

            return OtpResult::fail(
                'Verifikasi OTP belum dikonfigurasi untuk lingkungan produksi. Silakan hubungi administrator.',
                self::ERROR_PRODUCTION_GUARD
            );
        }

        $expectedCode = (string) config('otp.demo_code', '');

        if ($expectedCode === '' || ! hash_equals($expectedCode, $code)) {
            return OtpResult::fail('Kode verifikasi yang Anda masukkan salah.', 'invalid_code');
        }

        return OtpResult::ok('Kode verifikasi valid.');
    }

    public function isDemo(): bool
    {
        return true;
    }

    private function isBlockedInProduction(): bool
    {
        return app()->environment('production')
            || strtolower((string) config('app.env')) === 'production';
    }
}
