<?php

namespace App\Services;

use App\Models\AccountVerificationCode;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Notifications\AccountVerificationOtpNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountVerificationService
{
    public function isPhoneDemoEnabled(): bool
    {
        return ! app()->environment('production')
            && (bool) config('otp.phone_demo', true);
    }

    public function codeLength(): int
    {
        return max(4, min(8, (int) config('otp.length', 6)));
    }

    public function expiresMinutes(): int
    {
        return max(1, (int) config('otp.expires_minutes', 10));
    }

    public function registrationExpiresMinutes(): int
    {
        return max(5, (int) config('otp.registration_expires_minutes', 30));
    }

    public function resendSeconds(): int
    {
        return max(1, (int) config('otp.resend_seconds', 60));
    }

    public function maxAttempts(): int
    {
        return max(1, (int) config('otp.max_attempts', 5));
    }

    public function maxSendsPerHour(): int
    {
        return max(1, (int) config('otp.max_sends_per_hour', 5));
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2) {
            return '***';
        }

        [$local, $domain] = $parts;
        $len = mb_strlen($local);

        if ($len <= 1) {
            return '*@'.$domain;
        }

        $visible = min(3, max(1, $len - 1));

        return mb_substr($local, 0, $visible).'***@'.$domain;
    }

    public function maskPhone(?string $phone): ?string
    {
        $clean = trim((string) ($phone ?? ''));
        if ($clean === '') {
            return null;
        }

        $len = mb_strlen($clean);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        if ($len <= 7) {
            return mb_substr($clean, 0, 2).'****'.mb_substr($clean, -2);
        }

        return mb_substr($clean, 0, 4).'****'.mb_substr($clean, -3);
    }

    public function generateCode(): string
    {
        $length = $this->codeLength();
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    public function generateRegistrationToken(): string
    {
        return Str::random(48);
    }

    public function latestCodeFor(User $user): ?AccountVerificationCode
    {
        return AccountVerificationCode::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();
    }

    public function activeCodeFor(User $user): ?AccountVerificationCode
    {
        return AccountVerificationCode::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->orderByDesc('id')
            ->first();
    }

    public function remainingResendSeconds(User $user): int
    {
        $latest = $this->latestCodeFor($user);

        return $this->remainingSecondsFromTimestamp($latest?->last_sent_at);
    }

    public function remainingResendSecondsForRegistration(RegistrationRequest $registration): int
    {
        return $this->remainingSecondsFromTimestamp($registration->last_sent_at);
    }

    private function remainingSecondsFromTimestamp(?\Illuminate\Support\Carbon $lastSentAt): int
    {
        if (! $lastSentAt) {
            return 0;
        }

        $window = $this->resendSeconds();
        $elapsed = (int) $lastSentAt->diffInSeconds(now(), false);

        if ($elapsed < 0) {
            return $window;
        }

        return $elapsed < $window ? ($window - $elapsed) : 0;
    }

    public function hourlyLimitKey(User $user): string
    {
        return 'account-verification-otp-send:'.$user->id;
    }

    public function registrationEmailHourlyKey(string $email): string
    {
        return 'registration-otp-email:'.strtolower(trim($email));
    }

    public function registrationIpHourlyKey(string $ip): string
    {
        return 'registration-otp-ip:'.$ip;
    }

    /**
     * Buat dan kirim kode OTP baru untuk akun lama yang sudah ada.
     *
     * @return array{
     *     ok: bool,
     *     reason: string,
     *     message: string,
     *     record: ?AccountVerificationCode,
     *     plain_code: ?string,
     *     retry_after?: int
     * }
     */
    public function sendCode(User $user, string $channel, bool $enforceCooldown = false): array
    {
        if (! in_array($channel, [AccountVerificationCode::CHANNEL_EMAIL, AccountVerificationCode::CHANNEL_PHONE], true)) {
            return [
                'ok' => false,
                'reason' => 'invalid_channel',
                'message' => 'Metode verifikasi tidak valid.',
                'record' => null,
                'plain_code' => null,
            ];
        }

        if ($channel === AccountVerificationCode::CHANNEL_PHONE) {
            if (! $this->isPhoneDemoEnabled()) {
                return [
                    'ok' => false,
                    'reason' => 'phone_demo_disabled',
                    'message' => 'Verifikasi lewat nomor HP (mode demo) tidak tersedia saat ini.',
                    'record' => null,
                    'plain_code' => null,
                ];
            }

            if ($user->verificationPhone() === null) {
                return [
                    'ok' => false,
                    'reason' => 'phone_missing',
                    'message' => 'Nomor HP belum diisi. Silakan lengkapi nomor HP di halaman profil terlebih dahulu.',
                    'record' => null,
                    'plain_code' => null,
                ];
            }
        }

        $hourlyKey = $this->hourlyLimitKey($user);
        if (RateLimiter::tooManyAttempts($hourlyKey, $this->maxSendsPerHour())) {
            $retryAfter = RateLimiter::availableIn($hourlyKey);
            $minutes = max(1, (int) ceil($retryAfter / 60));

            return [
                'ok' => false,
                'reason' => 'hourly_limit',
                'message' => "Batas pengiriman kode ({$this->maxSendsPerHour()} kali per jam) tercapai. Coba lagi dalam {$minutes} menit.",
                'record' => null,
                'plain_code' => null,
                'retry_after' => $retryAfter,
            ];
        }

        $remainingCooldown = $this->remainingResendSeconds($user);
        if ($enforceCooldown && $remainingCooldown > 0) {
            return [
                'ok' => false,
                'reason' => 'cooldown',
                'message' => "Terlalu cepat mengirim ulang. Tunggu {$remainingCooldown} detik lagi.",
                'record' => null,
                'plain_code' => null,
                'retry_after' => $remainingCooldown,
            ];
        }

        if (! $enforceCooldown && $remainingCooldown > 0) {
            $active = $this->activeCodeFor($user);
            if ($active && $active->channel === $channel && $active->isActive()) {
                return [
                    'ok' => false,
                    'reason' => 'cooldown',
                    'message' => "Kode baru saja dikirim. Tunggu {$remainingCooldown} detik lagi untuk meminta kode baru.",
                    'record' => null,
                    'plain_code' => null,
                    'retry_after' => $remainingCooldown,
                ];
            }
        }

        $plainCode = $this->generateCode();
        $now = now();
        $expiresMinutes = $this->expiresMinutes();

        $record = DB::transaction(function () use ($user, $channel, $plainCode, $now, $expiresMinutes): AccountVerificationCode {
            AccountVerificationCode::query()
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => $now]);

            return AccountVerificationCode::create([
                'user_id' => $user->id,
                'channel' => $channel,
                'code_hash' => Hash::make($plainCode),
                'expires_at' => $now->copy()->addMinutes($expiresMinutes),
                'attempts' => 0,
                'last_sent_at' => $now,
                'consumed_at' => null,
            ]);
        });

        if ($channel === AccountVerificationCode::CHANNEL_EMAIL) {
            try {
                $user->notify(new AccountVerificationOtpNotification($plainCode, $expiresMinutes, $user->name));
            } catch (TransportExceptionInterface|\ErrorException $exception) {
                if ($exception instanceof \ErrorException && ! $this->isSmtpStreamFailure($exception)) {
                    throw $exception;
                }

                $record->forceFill(['consumed_at' => now()])->save();

                Log::warning('Gagal mengirim email kode OTP verifikasi akun.', [
                    'user_id' => $user->id,
                    'exception_class' => $exception::class,
                ]);

                return [
                    'ok' => false,
                    'reason' => 'smtp_failed',
                    'message' => 'Kode verifikasi belum dapat dikirim ke email. Periksa konfigurasi SMTP, lalu coba lagi atau pilih metode verifikasi lain.',
                    'record' => null,
                    'plain_code' => null,
                ];
            }
        }

        RateLimiter::hit($hourlyKey, 3600);

        return [
            'ok' => true,
            'reason' => 'sent',
            'message' => $channel === AccountVerificationCode::CHANNEL_EMAIL
                ? 'Kode verifikasi telah dikirim ke email Anda.'
                : 'Kode verifikasi mode demo telah dibuat.',
            'record' => $record,
            'plain_code' => $channel === AccountVerificationCode::CHANNEL_PHONE ? $plainCode : null,
        ];
    }

    /**
     * Verifikasi kode OTP milik akun lama yang sedang login.
     *
     * @return array{
     *     ok: bool,
     *     reason: string,
     *     message: string,
     *     channel?: string,
     *     remaining_attempts?: int
     * }
     */
    public function verifyCode(User $user, string $inputCode): array
    {
        $normalized = preg_replace('/\D+/', '', trim($inputCode)) ?? '';
        $record = $this->activeCodeFor($user);

        if (! $record) {
            return [
                'ok' => false,
                'reason' => 'missing',
                'message' => 'Tidak ada kode verifikasi aktif. Silakan kirim ulang kode baru.',
            ];
        }

        if ($record->isExpired()) {
            $record->forceFill(['consumed_at' => now()])->save();

            return [
                'ok' => false,
                'reason' => 'expired',
                'message' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode baru.',
            ];
        }

        $maxAttempts = $this->maxAttempts();
        if ($record->attempts >= $maxAttempts) {
            $record->forceFill(['consumed_at' => now()])->save();

            return [
                'ok' => false,
                'reason' => 'max_attempts',
                'remaining_attempts' => 0,
                'message' => 'Terlalu banyak percobaan salah. Kode telah dibatalkan, silakan minta kode baru.',
            ];
        }

        if ($normalized === '' || ! Hash::check($normalized, $record->code_hash)) {
            $newAttempts = $record->attempts + 1;
            $remaining = max(0, $maxAttempts - $newAttempts);

            $record->attempts = $newAttempts;
            if ($remaining === 0) {
                $record->consumed_at = now();
            }
            $record->save();

            if ($remaining === 0) {
                return [
                    'ok' => false,
                    'reason' => 'max_attempts',
                    'remaining_attempts' => 0,
                    'message' => "Kode salah. Batas {$maxAttempts} kali percobaan tercapai sehingga kode dibatalkan. Silakan minta kode baru.",
                ];
            }

            return [
                'ok' => false,
                'reason' => 'invalid',
                'remaining_attempts' => $remaining,
                'message' => "Kode verifikasi salah. Sisa percobaan: {$remaining} kali.",
            ];
        }

        $consumed = DB::transaction(function () use ($record, $user): bool {
            $updated = AccountVerificationCode::query()
                ->where('id', $record->id)
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            if ($updated !== 1) {
                return false;
            }

            if ($record->channel === AccountVerificationCode::CHANNEL_EMAIL) {
                if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
                    event(new Verified($user));
                }
            } else {
                $user->markPhoneAsVerified();
            }

            return true;
        });

        if (! $consumed) {
            return [
                'ok' => false,
                'reason' => 'already_used',
                'message' => 'Kode verifikasi sudah digunakan. Silakan minta kode baru jika diperlukan.',
            ];
        }

        return [
            'ok' => true,
            'reason' => 'verified',
            'channel' => $record->channel,
            'message' => 'Akun berhasil diverifikasi.',
        ];
    }

    /**
     * Buat dan kirim kode OTP untuk permintaan pendaftaran sementara (belum menjadi akun User).
     *
     * @return array{
     *     ok: bool,
     *     reason: string,
     *     message: string,
     *     registration: ?RegistrationRequest,
     *     plain_code: ?string,
     *     retry_after?: int
     * }
     */
    public function sendCodeForRegistration(
        RegistrationRequest $registration,
        string $channel,
        string $ip,
        bool $enforceCooldown = false
    ): array {
        if ($registration->isExpired()) {
            $registration->delete();

            return [
                'ok' => false,
                'reason' => 'registration_expired',
                'message' => 'Sesi pendaftaran berakhir, silakan daftar ulang.',
                'registration' => null,
                'plain_code' => null,
            ];
        }

        if (! in_array($channel, [AccountVerificationCode::CHANNEL_EMAIL, AccountVerificationCode::CHANNEL_PHONE], true)) {
            return [
                'ok' => false,
                'reason' => 'invalid_channel',
                'message' => 'Metode verifikasi tidak valid.',
                'registration' => null,
                'plain_code' => null,
            ];
        }

        if ($channel === AccountVerificationCode::CHANNEL_PHONE) {
            if (! $this->isPhoneDemoEnabled()) {
                return [
                    'ok' => false,
                    'reason' => 'phone_demo_disabled',
                    'message' => 'Verifikasi lewat nomor HP (mode demo) tidak tersedia saat ini.',
                    'registration' => null,
                    'plain_code' => null,
                ];
            }

            if ($registration->verificationPhone() === null) {
                return [
                    'ok' => false,
                    'reason' => 'phone_missing',
                    'message' => 'Nomor HP belum diisi. Ubah data pendaftaran untuk mengisi nomor HP terlebih dahulu.',
                    'registration' => null,
                    'plain_code' => null,
                ];
            }
        }

        $maxPerHour = $this->maxSendsPerHour();
        $emailKey = $this->registrationEmailHourlyKey($registration->email);
        $ipKey = $this->registrationIpHourlyKey($ip);
        $ipLimit = max($maxPerHour * 4, 20);

        if (RateLimiter::tooManyAttempts($emailKey, $maxPerHour) || $registration->sends_count >= $maxPerHour) {
            $retryAfter = max(60, RateLimiter::availableIn($emailKey));
            $minutes = max(1, (int) ceil($retryAfter / 60));

            return [
                'ok' => false,
                'reason' => 'hourly_limit',
                'message' => "Batas pengiriman kode ({$maxPerHour} kali per jam) tercapai. Coba lagi dalam {$minutes} menit.",
                'registration' => null,
                'plain_code' => null,
                'retry_after' => $retryAfter,
            ];
        }

        if (RateLimiter::tooManyAttempts($ipKey, $ipLimit)) {
            $retryAfter = RateLimiter::availableIn($ipKey);
            $minutes = max(1, (int) ceil($retryAfter / 60));

            return [
                'ok' => false,
                'reason' => 'hourly_limit',
                'message' => "Terlalu banyak permintaan kode dari perangkat ini. Coba lagi dalam {$minutes} menit.",
                'registration' => null,
                'plain_code' => null,
                'retry_after' => $retryAfter,
            ];
        }

        $remainingCooldown = $this->remainingResendSecondsForRegistration($registration);
        if ($enforceCooldown && $remainingCooldown > 0) {
            return [
                'ok' => false,
                'reason' => 'cooldown',
                'message' => "Terlalu cepat mengirim ulang. Tunggu {$remainingCooldown} detik lagi.",
                'registration' => null,
                'plain_code' => null,
                'retry_after' => $remainingCooldown,
            ];
        }

        if (! $enforceCooldown && $remainingCooldown > 0
            && $registration->channel === $channel
            && $registration->hasActiveCode()) {
            return [
                'ok' => false,
                'reason' => 'cooldown',
                'message' => "Kode baru saja dikirim. Tunggu {$remainingCooldown} detik lagi untuk meminta kode baru.",
                'registration' => null,
                'plain_code' => null,
                'retry_after' => $remainingCooldown,
            ];
        }

        $plainCode = $this->generateCode();
        $now = now();
        $expiresMinutes = $this->expiresMinutes();

        $previousState = [
            'channel' => $registration->channel,
            'code_hash' => $registration->code_hash,
            'code_expires_at' => $registration->code_expires_at,
            'attempts' => $registration->attempts,
            'last_sent_at' => $registration->last_sent_at,
            'sends_count' => $registration->sends_count,
        ];

        $registration->forceFill([
            'channel' => $channel,
            'code_hash' => Hash::make($plainCode),
            'code_expires_at' => $now->copy()->addMinutes($expiresMinutes),
            'attempts' => 0,
            'last_sent_at' => $now,
            'sends_count' => $registration->sends_count + 1,
        ])->save();

        if ($channel === AccountVerificationCode::CHANNEL_EMAIL) {
            try {
                Notification::route('mail', [$registration->email => $registration->name])
                    ->notify(new AccountVerificationOtpNotification($plainCode, $expiresMinutes, $registration->name));
            } catch (TransportExceptionInterface|\ErrorException $exception) {
                if ($exception instanceof \ErrorException && ! $this->isSmtpStreamFailure($exception)) {
                    throw $exception;
                }

                // Permintaan pendaftaran tidak hilang, hanya batalkan kode yang gagal terkirim
                $registration->forceFill([
                    'channel' => $previousState['channel'],
                    'code_hash' => null,
                    'code_expires_at' => null,
                    'attempts' => $previousState['attempts'],
                    'last_sent_at' => $previousState['last_sent_at'],
                    'sends_count' => $previousState['sends_count'],
                ])->save();

                Log::warning('Gagal mengirim email kode OTP pendaftaran.', [
                    'registration_request_id' => $registration->id,
                    'exception_class' => $exception::class,
                ]);

                return [
                    'ok' => false,
                    'reason' => 'smtp_failed',
                    'message' => 'Kode verifikasi belum dapat dikirim ke email. Periksa konfigurasi SMTP, lalu coba lagi atau pilih metode verifikasi lain.',
                    'registration' => $registration,
                    'plain_code' => null,
                ];
            }
        }

        RateLimiter::hit($emailKey, 3600);
        RateLimiter::hit($ipKey, 3600);

        return [
            'ok' => true,
            'reason' => 'sent',
            'message' => $channel === AccountVerificationCode::CHANNEL_EMAIL
                ? 'Kode verifikasi telah dikirim ke email Anda.'
                : 'Kode verifikasi mode demo telah dibuat.',
            'registration' => $registration->fresh(),
            'plain_code' => $channel === AccountVerificationCode::CHANNEL_PHONE ? $plainCode : null,
        ];
    }

    /**
     * Verifikasi OTP untuk permintaan pendaftaran, lalu buat akun User + Role + Supplier dalam satu transaksi.
     *
     * @return array{
     *     ok: bool,
     *     reason: string,
     *     message: string,
     *     user?: User,
     *     remaining_attempts?: int
     * }
     */
    public function verifyRegistrationCode(RegistrationRequest $registration, string $inputCode): array
    {
        if ($registration->isExpired()) {
            $registration->delete();

            return [
                'ok' => false,
                'reason' => 'registration_expired',
                'message' => 'Sesi pendaftaran berakhir, silakan daftar ulang.',
            ];
        }

        if (empty($registration->code_hash)) {
            return [
                'ok' => false,
                'reason' => 'missing',
                'message' => 'Tidak ada kode verifikasi aktif. Silakan kirim ulang kode baru.',
            ];
        }

        if ($registration->isCodeExpired()) {
            $registration->forceFill([
                'code_hash' => null,
                'code_expires_at' => null,
            ])->save();

            return [
                'ok' => false,
                'reason' => 'expired',
                'message' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode baru.',
            ];
        }

        $maxAttempts = $this->maxAttempts();
        if ($registration->attempts >= $maxAttempts) {
            $registration->forceFill([
                'code_hash' => null,
                'code_expires_at' => null,
            ])->save();

            return [
                'ok' => false,
                'reason' => 'max_attempts',
                'remaining_attempts' => 0,
                'message' => 'Terlalu banyak percobaan salah. Kode telah dibatalkan, silakan minta kode baru.',
            ];
        }

        $normalized = preg_replace('/\D+/', '', trim($inputCode)) ?? '';

        if ($normalized === '' || ! Hash::check($normalized, (string) $registration->code_hash)) {
            $newAttempts = $registration->attempts + 1;
            $remaining = max(0, $maxAttempts - $newAttempts);

            $registration->attempts = $newAttempts;
            if ($remaining === 0) {
                $registration->code_hash = null;
                $registration->code_expires_at = null;
            }
            $registration->save();

            if ($remaining === 0) {
                return [
                    'ok' => false,
                    'reason' => 'max_attempts',
                    'remaining_attempts' => 0,
                    'message' => "Kode salah. Batas {$maxAttempts} kali percobaan tercapai sehingga kode dibatalkan. Silakan minta kode baru.",
                ];
            }

            return [
                'ok' => false,
                'reason' => 'invalid',
                'remaining_attempts' => $remaining,
                'message' => "Kode verifikasi salah. Sisa percobaan: {$remaining} kali.",
            ];
        }

        try {
            $outcome = DB::transaction(function () use ($registration): array {
                $locked = RegistrationRequest::query()
                    ->whereKey($registration->id)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || empty($locked->code_hash)) {
                    return [
                        'ok' => false,
                        'reason' => 'already_used',
                        'message' => 'Kode verifikasi sudah digunakan. Silakan daftar ulang atau masuk.',
                    ];
                }

                if (User::query()->where('email', $locked->email)->exists()) {
                    $locked->delete();

                    return [
                        'ok' => false,
                        'reason' => 'email_taken',
                        'message' => 'Email ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
                    ];
                }

                $now = now();
                $user = new User([
                    'name' => $locked->name,
                    'email' => $locked->email,
                    'phone' => $locked->verificationPhone(),
                    'address' => $locked->address(),
                    'role' => 'pemasok',
                    'password' => $locked->password_hash,
                ]);

                if ($locked->channel === AccountVerificationCode::CHANNEL_EMAIL) {
                    $user->email_verified_at = $now;
                } else {
                    $user->phone_verified_at = $now;
                }

                $user->save();

                Role::findOrCreate('pemasok', 'web');
                $user->assignRole('pemasok');
                $user->ensureSupplier();

                $locked->delete();

                return [
                    'ok' => true,
                    'reason' => 'registered',
                    'message' => 'Akun berhasil dibuat dan diverifikasi.',
                    'user' => $user,
                ];
            });
        } catch (\Throwable $e) {
            Log::error('Gagal menyelesaikan pembuatan akun pemasok setelah verifikasi OTP.', [
                'registration_request_id' => $registration->id,
                'exception' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'reason' => 'finalization_failed',
                'message' => 'Terjadi kesalahan saat membuat akun Anda. Silakan coba lagi.',
            ];
        }

        return $outcome;
    }

    private function isSmtpStreamFailure(\ErrorException $exception): bool
    {
        $file = str_replace('\\', '/', $exception->getFile());

        return $exception->getMessage() === 'Trying to access array offset on value of type null'
            && str_ends_with($file, '/vendor/symfony/mailer/Transport/Smtp/Stream/AbstractStream.php');
    }
}
