<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Services\AccountVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public const SESSION_TOKEN_KEY = 'registration_request.token';

    public const SESSION_DEMO_KEY = 'registration_request.demo_otp';

    public function __construct(
        private readonly AccountVerificationService $verificationService,
    ) {}

    /**
     * Display the registration view.
     */
    public function create(Request $request): View
    {
        $pendingRegistration = null;
        $token = $request->session()->get(self::SESSION_TOKEN_KEY);

        if (is_string($token)) {
            $candidate = RegistrationRequest::findByPlainToken($token);
            if ($candidate && ! $candidate->isExpired()) {
                $pendingRegistration = $candidate;
            } else {
                $candidate?->delete();
                $request->session()->forget([self::SESSION_TOKEN_KEY, self::SESSION_DEMO_KEY]);
            }
        }

        return view('auth.register', [
            'pendingRegistration' => $pendingRegistration,
        ]);
    }

    /**
     * Simpan permintaan pendaftaran sementara (belum membuat baris di tabel users).
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $ipKey = 'register-submit-ip:'.$request->ip();
        $emailKey = 'register-submit-email:'.strtolower($validated['email']);

        if (RateLimiter::tooManyAttempts($ipKey, 15) || RateLimiter::tooManyAttempts($emailKey, 10)) {
            $retryAfter = max(RateLimiter::availableIn($ipKey), RateLimiter::availableIn($emailKey), 60);
            $minutes = max(1, (int) ceil($retryAfter / 60));

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['register' => "Terlalu banyak percobaan pendaftaran. Silakan coba lagi dalam {$minutes} menit."]);
        }

        try {
            $existingToken = $request->session()->get(self::SESSION_TOKEN_KEY);
            $existing = is_string($existingToken) ? RegistrationRequest::findByPlainToken($existingToken) : null;

            $phone = trim((string) ($validated['phone'] ?? ''));
            $address = trim((string) ($validated['address'] ?? ''));
            $expiresAt = now()->addMinutes($this->verificationService->registrationExpiresMinutes());

            if ($existing && ! $existing->isExpired()) {
                $contactChanged = $existing->email !== $validated['email']
                    || ($existing->verificationPhone() ?? '') !== $phone;

                $existing->forceFill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $phone !== '' ? $phone : null,
                    'payload' => ['address' => $address !== '' ? $address : null],
                    'password_hash' => Hash::make($validated['password']),
                    'expires_at' => $expiresAt,
                ]);

                if ($contactChanged) {
                    $existing->forceFill([
                        'channel' => null,
                        'code_hash' => null,
                        'code_expires_at' => null,
                        'attempts' => 0,
                    ]);
                    $request->session()->forget(self::SESSION_DEMO_KEY);
                }

                $existing->save();
            } else {
                $existing?->delete();

                $plainToken = $this->verificationService->generateRegistrationToken();

                RegistrationRequest::create([
                    'token_hash' => RegistrationRequest::hashToken($plainToken),
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $phone !== '' ? $phone : null,
                    'payload' => ['address' => $address !== '' ? $address : null],
                    'password_hash' => Hash::make($validated['password']),
                    'expires_at' => $expiresAt,
                ]);

                $request->session()->put(self::SESSION_TOKEN_KEY, $plainToken);
                $request->session()->forget(self::SESSION_DEMO_KEY);
            }

            RateLimiter::hit($ipKey, 3600);
            RateLimiter::hit($emailKey, 3600);
        } catch (\Throwable $e) {
            Log::error('Gagal menyimpan permintaan pendaftaran sementara.', [
                'email' => $validated['email'],
                'exception' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['register' => 'Terjadi kesalahan saat memproses pendaftaran. Silakan coba lagi.']);
        }

        return redirect(route('verification.notice', absolute: false));
    }
}
