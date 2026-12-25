<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\VerifyRegistrationOtpRequest;
use App\Models\PendingRegistration;
use App\Models\User;
use App\Services\Otp\Drivers\DemoOtpDriver;
use App\Services\Otp\OtpService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    public const SESSION_TOKEN_KEY = 'registration_pending_token';

    public function __construct(
        protected OtpService $otpService
    ) {}

    /**
     * Tampilkan formulir registrasi pemasok.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Validasi form, simpan pendaftaran tertunda (BELUM membuat akun), lalu arahkan ke verifikasi OTP.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $ip = (string) ($request->ip() ?? 'unknown');

        // Rate limit pengiriman OTP per email, per nomor telepon, dan per IP
        if ($retryAfter = $this->checkRateLimit('otp-send', $validated['email'], $validated['phone'], $ip, 5, 10, 300)) {
            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['register' => "Terlalu banyak permintaan pendaftaran. Silakan coba lagi dalam {$retryAfter} detik."]);
        }

        OtpService::cleanupExpired();

        $existingToken = $request->session()->get(self::SESSION_TOKEN_KEY);
        if (is_string($existingToken) && $existingToken !== '') {
            PendingRegistration::query()->where('token', $existingToken)->delete();
        }

        $ttlMinutes = max(1, (int) config('otp.ttl_minutes', 5));
        $now = now();

        $pending = PendingRegistration::create([
            'token' => Str::random(64),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address' => $validated['address'] ?? null,
            'password' => Hash::make($validated['password']),
            'expires_at' => $now->copy()->addMinutes($ttlMinutes),
            'attempts' => 0,
            'last_sent_at' => $now,
            'ip_address' => $ip,
        ]);

        $sendResult = $this->otpService->send($pending);
        if (! $sendResult->success) {
            $pending->delete();

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['register' => $sendResult->message]);
        }

        $this->hitRateLimit('otp-send', $validated['email'], $validated['phone'], $ip, 300);

        $request->session()->put(self::SESSION_TOKEN_KEY, $pending->token);

        return redirect()->route('register.otp.show');
    }

    /**
     * Tampilkan halaman verifikasi 6 digit kode OTP.
     */
    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $pending = $this->resolvePendingFromSession($request);

        if (! $pending) {
            return redirect()->route('register')
                ->withErrors(['register' => 'Sesi pendaftaran tidak ditemukan. Silakan isi formulir pendaftaran terlebih dahulu.']);
        }

        OtpService::cleanupExpired($pending->token);

        $cooldownSeconds = max(1, (int) config('otp.resend_cooldown_seconds', 60));
        $maxAttempts = max(1, (int) config('otp.max_attempts', 5));

        return view('auth.verify-otp', [
            'maskedEmail' => OtpService::maskEmail($pending->email),
            'maskedPhone' => OtpService::maskPhone($pending->phone),
            'cooldownRemaining' => $pending->resendCooldownRemaining($cooldownSeconds),
            'expiresAtTimestamp' => $pending->expires_at->timestamp,
            'isExpired' => $pending->isExpired(),
            'attemptsExceeded' => $pending->hasExceededAttempts($maxAttempts),
            'remainingAttempts' => max(0, $maxAttempts - $pending->attempts),
            'showDemoHint' => $this->otpService->shouldShowDemoHint(),
            'demoCode' => (string) config('otp.demo_code', ''),
        ]);
    }

    /**
     * Verifikasi kode OTP; akun hanya dibuat jika kode valid dan memenuhi seluruh aturan keamanan.
     */
    public function verifyOtp(VerifyRegistrationOtpRequest $request): RedirectResponse
    {
        $pending = $this->resolvePendingFromSession($request);

        if (! $pending) {
            return redirect()->route('register')
                ->withErrors(['register' => 'Sesi pendaftaran tidak ditemukan atau sudah berakhir. Silakan daftar ulang.']);
        }

        $ip = (string) ($request->ip() ?? 'unknown');

        if ($retryAfter = $this->checkRateLimit('otp-verify', $pending->email, $pending->phone, $ip, 10, 20, 300)) {
            return back()->withErrors([
                'code' => "Terlalu banyak percobaan verifikasi. Silakan coba lagi dalam {$retryAfter} detik.",
            ]);
        }

        $maxAttempts = max(1, (int) config('otp.max_attempts', 5));

        if ($pending->hasExceededAttempts($maxAttempts)) {
            return back()->withErrors([
                'code' => "Batas maksimal {$maxAttempts} kali percobaan telah tercapai. Silakan tekan \"Kirim ulang kode\" untuk mendapatkan kode baru.",
            ]);
        }

        if ($pending->isExpired()) {
            return back()->withErrors([
                'code' => 'Kode verifikasi telah kedaluwarsa. Silakan tekan "Kirim ulang kode" untuk meminta kode baru.',
            ]);
        }

        $result = $this->otpService->verify($pending, $request->validated('code'));

        if (! $result->success) {
            if ($result->errorCode === DemoOtpDriver::ERROR_PRODUCTION_GUARD) {
                return back()->withErrors(['code' => $result->message]);
            }

            $pending->increment('attempts');
            $pending->refresh();
            $this->hitRateLimit('otp-verify', $pending->email, $pending->phone, $ip, 300);

            if ($pending->hasExceededAttempts($maxAttempts)) {
                return back()->withErrors([
                    'code' => "Kode verifikasi salah. Batas maksimal {$maxAttempts} kali percobaan tercapai; silakan tekan \"Kirim ulang kode\".",
                ]);
            }

            $remaining = max(0, $maxAttempts - $pending->attempts);

            return back()->withErrors([
                'code' => "Kode verifikasi salah. Sisa percobaan: {$remaining} kali.",
            ]);
        }

        // Pastikan email & nomor masih unik sebelum membuat akun (cegah race condition)
        $phoneVariants = OtpService::phoneLookupVariants($pending->phone);
        if (User::query()->where('email', $pending->email)->exists()
            || User::query()->whereIn('phone', $phoneVariants)->exists()) {
            $pending->delete();
            $request->session()->forget(self::SESSION_TOKEN_KEY);

            return redirect()->route('register')->withErrors([
                'register' => 'Email atau nomor telepon sudah digunakan oleh akun lain. Silakan masuk atau daftar dengan data lain.',
            ]);
        }

        try {
            $user = DB::transaction(function () use ($pending): User {
                $user = User::create([
                    'name' => $pending->name,
                    'email' => $pending->email,
                    'phone' => $pending->phone,
                    'address' => $pending->address,
                    'role' => 'pemasok',
                    'password' => $pending->password,
                ]);

                // Tandai terverifikasi setelah lolos OTP (tanpa menghapus MustVerifyEmail bawaan)
                $verifiedAt = now();
                $user->email_verified_at = $verifiedAt;
                $user->phone_verified_at = $verifiedAt;
                $user->save();

                Role::findOrCreate('pemasok', 'web');
                $user->assignRole('pemasok');
                $user->ensureSupplier();

                $pending->delete();

                return $user;
            });
        } catch (\Throwable $e) {
            Log::error('Gagal membuat akun pemasok setelah verifikasi OTP.', [
                'email' => $pending->email,
                'exception' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'code' => 'Terjadi kesalahan saat membuat akun. Silakan coba lagi.',
            ]);
        }

        $request->session()->forget(self::SESSION_TOKEN_KEY);
        $this->clearRateLimit('otp-verify', $user->email, (string) $user->phone, $ip);

        event(new Registered($user));
        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }

    /**
     * Kirim ulang kode OTP dengan jeda 60 detik dan rate limit.
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        $pending = $this->resolvePendingFromSession($request);

        if (! $pending) {
            return redirect()->route('register')
                ->withErrors(['register' => 'Sesi pendaftaran tidak ditemukan. Silakan isi formulir pendaftaran terlebih dahulu.']);
        }

        $cooldownSeconds = max(1, (int) config('otp.resend_cooldown_seconds', 60));
        $remainingCooldown = $pending->resendCooldownRemaining($cooldownSeconds);

        if ($remainingCooldown > 0) {
            return back()->withErrors([
                'code' => "Harap tunggu {$remainingCooldown} detik sebelum mengirim ulang kode verifikasi.",
            ]);
        }

        $ip = (string) ($request->ip() ?? 'unknown');
        if ($retryAfter = $this->checkRateLimit('otp-resend', $pending->email, $pending->phone, $ip, 5, 10, 900)) {
            return back()->withErrors([
                'code' => "Terlalu banyak permintaan kirim ulang kode. Coba lagi dalam {$retryAfter} detik.",
            ]);
        }

        $sendResult = $this->otpService->send($pending);
        if (! $sendResult->success) {
            return back()->withErrors(['code' => $sendResult->message]);
        }

        $ttlMinutes = max(1, (int) config('otp.ttl_minutes', 5));
        $now = now();

        $pending->update([
            'expires_at' => $now->copy()->addMinutes($ttlMinutes),
            'attempts' => 0,
            'last_sent_at' => $now,
        ]);

        $this->hitRateLimit('otp-resend', $pending->email, $pending->phone, $ip, 900);

        return redirect()->route('register.otp.show')->with('status', $sendResult->message);
    }

    /**
     * Kembali ke form pendaftaran dengan data lama terisi (kecuali kata sandi).
     */
    public function editPending(Request $request): RedirectResponse
    {
        $pending = $this->resolvePendingFromSession($request);

        if (! $pending) {
            return redirect()->route('register');
        }

        return redirect()->route('register')->withInput([
            'name' => $pending->name,
            'email' => $pending->email,
            'phone' => $pending->phone,
            'address' => $pending->address,
        ]);
    }

    protected function resolvePendingFromSession(Request $request): ?PendingRegistration
    {
        $token = $request->session()->get(self::SESSION_TOKEN_KEY);

        if (! is_string($token) || $token === '') {
            return null;
        }

        return PendingRegistration::query()->where('token', $token)->first();
    }

    protected function checkRateLimit(
        string $prefix,
        string $email,
        string $phone,
        string $ip,
        int $maxPerIdentifier,
        int $maxPerIp,
        int $decaySeconds
    ): ?int {
        $checks = [
            ["{$prefix}:email:".sha1(strtolower($email)), $maxPerIdentifier],
            ["{$prefix}:phone:".sha1($phone), $maxPerIdentifier],
            ["{$prefix}:ip:".sha1($ip), $maxPerIp],
        ];

        foreach ($checks as [$key, $limit]) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                return max(1, RateLimiter::availableIn($key));
            }
        }

        return null;
    }

    protected function hitRateLimit(
        string $prefix,
        string $email,
        string $phone,
        string $ip,
        int $decaySeconds
    ): void {
        RateLimiter::hit("{$prefix}:email:".sha1(strtolower($email)), $decaySeconds);
        RateLimiter::hit("{$prefix}:phone:".sha1($phone), $decaySeconds);
        RateLimiter::hit("{$prefix}:ip:".sha1($ip), $decaySeconds);
    }

    protected function clearRateLimit(string $prefix, string $email, string $phone, string $ip): void
    {
        RateLimiter::clear("{$prefix}:email:".sha1(strtolower($email)));
        RateLimiter::clear("{$prefix}:phone:".sha1($phone));
        RateLimiter::clear("{$prefix}:ip:".sha1($ip));
    }
}
