<?php

namespace App\Services\Otp;

use App\Models\PendingRegistration;
use App\Services\Otp\Contracts\OtpChannel;
use App\Services\Otp\Drivers\DemoOtpDriver;
use Illuminate\Support\Facades\Log;

class OtpService
{
    /**
     * Resolve driver OTP aktif dari config/otp.php.
     * Driver baru (mis. sms, email) dapat didaftarkan di sini tanpa mengubah controller atau view.
     */
    public function channel(): OtpChannel
    {
        $driver = (string) config('otp.driver', 'demo');

        return match ($driver) {
            'demo' => app(DemoOtpDriver::class),
            default => throw new \InvalidArgumentException("Driver OTP tidak dikenal: {$driver}"),
        };
    }

    public function send(PendingRegistration $pending): OtpResult
    {
        try {
            return $this->channel()->send($pending);
        } catch (\InvalidArgumentException $e) {
            Log::warning($e->getMessage());

            return OtpResult::fail('Layanan verifikasi OTP belum dikonfigurasi dengan benar.', 'unconfigured_driver');
        }
    }

    public function verify(PendingRegistration $pending, string $code): OtpResult
    {
        try {
            return $this->channel()->verify($pending, $code);
        } catch (\InvalidArgumentException $e) {
            Log::warning($e->getMessage());

            return OtpResult::fail('Layanan verifikasi OTP belum dikonfigurasi dengan benar.', 'unconfigured_driver');
        }
    }

    public function shouldShowDemoHint(): bool
    {
        return ! app()->environment('production')
            && strtolower((string) config('app.env')) !== 'production'
            && config('otp.driver', 'demo') === 'demo'
            && (bool) config('otp.demo_hint', true);
    }

    /**
     * Normalisasi nomor telepon Indonesia ke format E.164 (+628...).
     */
    public static function normalizeIndonesianPhone(?string $raw): string
    {
        if ($raw === null) {
            return '';
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '620')) {
            return '+62'.substr($digits, 3);
        }

        if (str_starts_with($digits, '62')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '+62'.$digits;
        }

        return ($hasPlus ? '+' : '').$digits;
    }

    /**
     * Validasi nomor seluler Indonesia dalam format E.164 (+628xxxxxxxxx, 10-15 digit lokal).
     */
    public static function isValidIndonesianMobile(string $normalized): bool
    {
        return preg_match('/^\+628[1-9][0-9]{6,11}$/', $normalized) === 1;
    }

    /**
     * Daftar bentuk ekuivalen nomor lokal/E.164 untuk pengecekan keunikan di tabel users.
     *
     * @return list<string>
     */
    public static function phoneLookupVariants(string $normalized): array
    {
        if (! str_starts_with($normalized, '+62')) {
            return [$normalized];
        }

        $national = '0'.substr($normalized, 3);
        $withoutPlus = substr($normalized, 1);

        return array_values(array_unique([$normalized, $national, $withoutPlus]));
    }

    /**
     * Samarkan alamat email: budi@gmail.com -> bu***@gmail.com.
     */
    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$domain;
    }

    /**
     * Samarkan nomor E.164: +6281234567890 -> +62 812****7890.
     */
    public static function maskPhone(string $e164): string
    {
        if (str_starts_with($e164, '+62') && strlen($e164) >= 10) {
            $rest = substr($e164, 3);
            $prefix = substr($rest, 0, 3);
            $suffix = substr($rest, -4);

            return '+62 '.$prefix.'****'.$suffix;
        }

        $len = strlen($e164);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($e164, 0, 3).'****'.substr($e164, -4);
    }

    /**
     * Bersihkan pendaftaran tertunda yang kedaluwarsa.
     */
    public static function cleanupExpired(?string $exceptToken = null): int
    {
        $query = PendingRegistration::query()->where('expires_at', '<', now());

        if ($exceptToken !== null) {
            $query->where('token', '!=', $exceptToken);
        }

        return $query->delete();
    }
}
