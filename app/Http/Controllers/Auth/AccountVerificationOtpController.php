<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountVerificationCode;
use App\Models\RegistrationRequest;
use App\Services\AccountVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AccountVerificationOtpController extends Controller
{
    private const SESSION_DEMO_KEY = 'account_verification.demo_otp';

    private const SESSION_CHANNEL_KEY = 'account_verification.channel';

    public function __construct(
        private readonly AccountVerificationService $verificationService,
    ) {}

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return $this->sendForUser($request);
        }

        return $this->sendForRegistration($request);
    }

    public function show(Request $request): RedirectResponse|View
    {
        if ($request->user()) {
            return $this->showForUser($request);
        }

        return $this->showForRegistration($request);
    }

    public function verify(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return $this->verifyForUser($request);
        }

        return $this->verifyForRegistration($request);
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return $this->resendForUser($request);
        }

        return $this->resendForRegistration($request);
    }

    public function editRegistration(Request $request): RedirectResponse
    {
        $registration = $this->resolveActiveRegistration($request);
        if (! $registration) {
            return $this->expiredRegistrationRedirect($request);
        }

        return redirect()
            ->route('register')
            ->withInput([
                'name' => $registration->name,
                'email' => $registration->email,
                'phone' => $registration->verificationPhone(),
                'address' => $registration->address(),
            ]);
    }

    public function cancelRegistration(Request $request): RedirectResponse
    {
        $token = $request->session()->get(RegisteredUserController::SESSION_TOKEN_KEY);
        if (is_string($token)) {
            RegistrationRequest::findByPlainToken($token)?->delete();
        }

        $request->session()->forget([
            RegisteredUserController::SESSION_TOKEN_KEY,
            RegisteredUserController::SESSION_DEMO_KEY,
        ]);

        return redirect()
            ->route('register')
            ->with('status', 'Pendaftaran dibatalkan.');
    }

    // ─── Alur Pendaftaran Sementara (Tamu) ───────────────────────────────────

    private function sendForRegistration(Request $request): RedirectResponse
    {
        $registration = $this->resolveActiveRegistration($request);
        if (! $registration) {
            return $this->expiredRegistrationRedirect($request);
        }

        $validated = $request->validate([
            'channel' => ['required', 'string', 'in:email,phone'],
        ], [
            'channel.required' => 'Pilih metode verifikasi terlebih dahulu.',
            'channel.in' => 'Metode verifikasi tidak valid.',
        ]);

        $channel = $validated['channel'];
        $result = $this->verificationService->sendCodeForRegistration(
            $registration,
            $channel,
            (string) $request->ip(),
            enforceCooldown: false
        );

        if (! $result['ok']) {
            if ($result['reason'] === 'registration_expired') {
                return $this->expiredRegistrationRedirect($request);
            }

            if ($result['reason'] === 'cooldown') {
                return redirect()
                    ->route('verification.otp.show')
                    ->withErrors(['resend' => $result['message']]);
            }

            return redirect()
                ->route('verification.notice')
                ->withInput()
                ->withErrors(['channel' => $result['message']]);
        }

        $updated = $result['registration'];

        if ($channel === AccountVerificationCode::CHANNEL_PHONE
            && $this->verificationService->isPhoneDemoEnabled()
            && $result['plain_code'] !== null
            && $updated !== null) {
            $request->session()->put(RegisteredUserController::SESSION_DEMO_KEY, [
                'token_hash' => $updated->token_hash,
                'sent_at' => $updated->last_sent_at?->timestamp,
                'code' => $result['plain_code'],
            ]);
        } else {
            $request->session()->forget(RegisteredUserController::SESSION_DEMO_KEY);
        }

        return redirect()
            ->route('verification.otp.show')
            ->with('status', $channel === AccountVerificationCode::CHANNEL_PHONE ? 'otp-demo-sent' : 'otp-email-sent');
    }

    private function showForRegistration(Request $request): RedirectResponse|View
    {
        $registration = $this->resolveActiveRegistration($request);
        if (! $registration) {
            return $this->expiredRegistrationRedirect($request);
        }

        if (empty($registration->channel)) {
            return redirect()->route('verification.notice');
        }

        $channel = $registration->channel;

        if ($channel === AccountVerificationCode::CHANNEL_PHONE && ! $this->verificationService->isPhoneDemoEnabled()) {
            $request->session()->forget(RegisteredUserController::SESSION_DEMO_KEY);

            return redirect()
                ->route('verification.notice')
                ->withErrors(['channel' => 'Mode demo nomor HP tidak tersedia di lingkungan ini. Silakan gunakan verifikasi Email.']);
        }

        $maskedTarget = $channel === AccountVerificationCode::CHANNEL_PHONE
            ? ($this->verificationService->maskPhone($registration->verificationPhone()) ?? '-')
            : $this->verificationService->maskEmail($registration->email);

        $remainingResendSeconds = $this->verificationService->remainingResendSecondsForRegistration($registration);
        $maxAttempts = $this->verificationService->maxAttempts();
        $isActive = $registration->hasActiveCode();
        $isExpired = ! empty($registration->code_hash) && $registration->isCodeExpired();
        $isInvalidated = empty($registration->code_hash);
        $remainingAttempts = $isActive ? max(0, $maxAttempts - $registration->attempts) : 0;

        $demoCode = null;
        if ($channel === AccountVerificationCode::CHANNEL_PHONE
            && $this->verificationService->isPhoneDemoEnabled()
            && $isActive) {
            $demoData = $request->session()->get(RegisteredUserController::SESSION_DEMO_KEY);
            if (is_array($demoData)
                && ($demoData['token_hash'] ?? null) === $registration->token_hash
                && ($demoData['sent_at'] ?? null) === $registration->last_sent_at?->timestamp
                && is_string($demoData['code'] ?? null)) {
                $demoCode = $demoData['code'];
            }
        } elseif ($channel !== AccountVerificationCode::CHANNEL_PHONE) {
            $request->session()->forget(RegisteredUserController::SESSION_DEMO_KEY);
        }

        return view('auth.verify-otp', [
            'isRegistrationFlow' => true,
            'channel' => $channel,
            'maskedTarget' => $maskedTarget,
            'codeLength' => $this->verificationService->codeLength(),
            'expiresMinutes' => $this->verificationService->expiresMinutes(),
            'remainingResendSeconds' => $remainingResendSeconds,
            'remainingAttempts' => $remainingAttempts,
            'isActive' => $isActive,
            'isExpired' => $isExpired,
            'isInvalidated' => $isInvalidated,
            'demoCode' => $demoCode,
            'isLogMailer' => config('mail.default') === 'log',
        ]);
    }

    private function verifyForRegistration(Request $request): RedirectResponse
    {
        $registration = $this->resolveActiveRegistration($request);
        if (! $registration) {
            return $this->expiredRegistrationRedirect($request);
        }

        $length = $this->verificationService->codeLength();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ], [
            'code.required' => "Masukkan kode verifikasi {$length} digit.",
        ]);

        $result = $this->verificationService->verifyRegistrationCode($registration, $validated['code']);

        if (! $result['ok']) {
            if ($result['reason'] === 'registration_expired') {
                return $this->expiredRegistrationRedirect($request);
            }

            if ($result['reason'] === 'email_taken') {
                $request->session()->forget([
                    RegisteredUserController::SESSION_TOKEN_KEY,
                    RegisteredUserController::SESSION_DEMO_KEY,
                ]);

                return redirect()
                    ->route('login')
                    ->withErrors(['email' => $result['message']]);
            }

            if (in_array($result['reason'], ['expired', 'max_attempts', 'missing', 'already_used'], true)) {
                $request->session()->forget(RegisteredUserController::SESSION_DEMO_KEY);
            }

            return redirect()
                ->route('verification.otp.show')
                ->withErrors(['code' => $result['message']]);
        }

        $user = $result['user'];

        $request->session()->forget([
            RegisteredUserController::SESSION_TOKEN_KEY,
            RegisteredUserController::SESSION_DEMO_KEY,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('dashboard', absolute: false))
            ->with('status', 'Akun berhasil dibuat dan diverifikasi.')
            ->with('success', 'Akun berhasil dibuat dan diverifikasi.');
    }

    private function resendForRegistration(Request $request): RedirectResponse
    {
        $registration = $this->resolveActiveRegistration($request);
        if (! $registration) {
            return $this->expiredRegistrationRedirect($request);
        }

        $channel = $registration->channel;
        if (! in_array($channel, [AccountVerificationCode::CHANNEL_EMAIL, AccountVerificationCode::CHANNEL_PHONE], true)) {
            return redirect()->route('verification.notice');
        }

        $result = $this->verificationService->sendCodeForRegistration(
            $registration,
            $channel,
            (string) $request->ip(),
            enforceCooldown: true
        );

        if (! $result['ok']) {
            if ($result['reason'] === 'registration_expired') {
                return $this->expiredRegistrationRedirect($request);
            }

            if (in_array($result['reason'], ['phone_demo_disabled', 'phone_missing'], true)) {
                $request->session()->forget(RegisteredUserController::SESSION_DEMO_KEY);

                return redirect()
                    ->route('verification.notice')
                    ->withErrors(['channel' => $result['message']]);
            }

            return redirect()
                ->route('verification.otp.show')
                ->withErrors(['resend' => $result['message']]);
        }

        $updated = $result['registration'];

        if ($channel === AccountVerificationCode::CHANNEL_PHONE
            && $this->verificationService->isPhoneDemoEnabled()
            && $result['plain_code'] !== null
            && $updated !== null) {
            $request->session()->put(RegisteredUserController::SESSION_DEMO_KEY, [
                'token_hash' => $updated->token_hash,
                'sent_at' => $updated->last_sent_at?->timestamp,
                'code' => $result['plain_code'],
            ]);
        } else {
            $request->session()->forget(RegisteredUserController::SESSION_DEMO_KEY);
        }

        return redirect()
            ->route('verification.otp.show')
            ->with('status', $channel === AccountVerificationCode::CHANNEL_PHONE ? 'otp-demo-resent' : 'otp-email-resent');
    }

    private function resolveActiveRegistration(Request $request): ?RegistrationRequest
    {
        $token = $request->session()->get(RegisteredUserController::SESSION_TOKEN_KEY);
        if (! is_string($token)) {
            return null;
        }

        $registration = RegistrationRequest::findByPlainToken($token);
        if (! $registration || $registration->isExpired()) {
            $registration?->delete();

            return null;
        }

        return $registration;
    }

    private function expiredRegistrationRedirect(Request $request): RedirectResponse
    {
        $request->session()->forget([
            RegisteredUserController::SESSION_TOKEN_KEY,
            RegisteredUserController::SESSION_DEMO_KEY,
        ]);

        return redirect()
            ->route('register')
            ->withErrors(['register' => 'Sesi pendaftaran berakhir, silakan daftar ulang.']);
    }

    // ─── Alur Akun Lama (Authenticated Unverified User) ──────────────────────

    private function sendForUser(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedAccount()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $validated = $request->validate([
            'channel' => ['required', 'string', 'in:email,phone'],
        ], [
            'channel.required' => 'Pilih metode verifikasi terlebih dahulu.',
            'channel.in' => 'Metode verifikasi tidak valid.',
        ]);

        $channel = $validated['channel'];
        $result = $this->verificationService->sendCode($user, $channel, enforceCooldown: false);

        if (! $result['ok']) {
            if ($result['reason'] === 'cooldown') {
                return redirect()
                    ->route('verification.otp.show')
                    ->withErrors(['resend' => $result['message']]);
            }

            return redirect()
                ->route('verification.notice')
                ->withInput()
                ->withErrors(['channel' => $result['message']]);
        }

        $request->session()->put(self::SESSION_CHANNEL_KEY, $channel);

        if ($channel === AccountVerificationCode::CHANNEL_PHONE
            && $this->verificationService->isPhoneDemoEnabled()
            && $result['plain_code'] !== null
            && $result['record'] !== null) {
            $request->session()->put(self::SESSION_DEMO_KEY, [
                'user_id' => $user->id,
                'code_id' => $result['record']->id,
                'code' => $result['plain_code'],
            ]);
        } else {
            $request->session()->forget(self::SESSION_DEMO_KEY);
        }

        return redirect()
            ->route('verification.otp.show')
            ->with('status', $channel === AccountVerificationCode::CHANNEL_PHONE ? 'otp-demo-sent' : 'otp-email-sent');
    }

    private function showForUser(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if ($user->hasVerifiedAccount()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $latest = $this->verificationService->latestCodeFor($user);
        if (! $latest) {
            return redirect()->route('verification.notice');
        }

        $channel = $latest->channel;

        if ($channel === AccountVerificationCode::CHANNEL_PHONE && ! $this->verificationService->isPhoneDemoEnabled()) {
            $request->session()->forget(self::SESSION_DEMO_KEY);

            return redirect()
                ->route('verification.notice')
                ->withErrors(['channel' => 'Mode demo nomor HP tidak tersedia di lingkungan ini. Silakan gunakan verifikasi Email.']);
        }

        $maskedTarget = $channel === AccountVerificationCode::CHANNEL_PHONE
            ? ($this->verificationService->maskPhone($user->verificationPhone()) ?? '-')
            : $this->verificationService->maskEmail($user->email);

        $remainingResendSeconds = $this->verificationService->remainingResendSeconds($user);
        $maxAttempts = $this->verificationService->maxAttempts();
        $isActive = $latest->isActive();
        $isExpired = ! $latest->isConsumed() && $latest->isExpired();
        $isInvalidated = $latest->isConsumed();
        $remainingAttempts = $isActive ? max(0, $maxAttempts - $latest->attempts) : 0;

        $demoCode = null;
        if ($channel === AccountVerificationCode::CHANNEL_PHONE
            && $this->verificationService->isPhoneDemoEnabled()
            && $isActive) {
            $demoData = $request->session()->get(self::SESSION_DEMO_KEY);
            if (is_array($demoData)
                && ($demoData['user_id'] ?? null) === $user->id
                && ($demoData['code_id'] ?? null) === $latest->id
                && is_string($demoData['code'] ?? null)) {
                $demoCode = $demoData['code'];
            }
        } elseif ($channel !== AccountVerificationCode::CHANNEL_PHONE) {
            $request->session()->forget(self::SESSION_DEMO_KEY);
        }

        return view('auth.verify-otp', [
            'isRegistrationFlow' => false,
            'channel' => $channel,
            'maskedTarget' => $maskedTarget,
            'codeLength' => $this->verificationService->codeLength(),
            'expiresMinutes' => $this->verificationService->expiresMinutes(),
            'remainingResendSeconds' => $remainingResendSeconds,
            'remainingAttempts' => $remainingAttempts,
            'isActive' => $isActive,
            'isExpired' => $isExpired,
            'isInvalidated' => $isInvalidated,
            'demoCode' => $demoCode,
            'isLogMailer' => config('mail.default') === 'log',
        ]);
    }

    private function verifyForUser(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedAccount()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $length = $this->verificationService->codeLength();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
        ], [
            'code.required' => "Masukkan kode verifikasi {$length} digit.",
        ]);

        $result = $this->verificationService->verifyCode($user, $validated['code']);

        if (! $result['ok']) {
            if (in_array($result['reason'], ['expired', 'max_attempts', 'missing', 'already_used'], true)) {
                $request->session()->forget(self::SESSION_DEMO_KEY);
            }

            return redirect()
                ->route('verification.otp.show')
                ->withErrors(['code' => $result['message']]);
        }

        $request->session()->forget([self::SESSION_DEMO_KEY, self::SESSION_CHANNEL_KEY]);

        return redirect()
            ->intended(route('dashboard', absolute: false))
            ->with('status', 'Akun berhasil diverifikasi.')
            ->with('success', 'Akun berhasil diverifikasi.');
    }

    private function resendForUser(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedAccount()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $latest = $this->verificationService->latestCodeFor($user);
        $channel = $latest?->channel ?? $request->session()->get(self::SESSION_CHANNEL_KEY);

        if (! in_array($channel, [AccountVerificationCode::CHANNEL_EMAIL, AccountVerificationCode::CHANNEL_PHONE], true)) {
            return redirect()->route('verification.notice');
        }

        $result = $this->verificationService->sendCode($user, $channel, enforceCooldown: true);

        if (! $result['ok']) {
            if (in_array($result['reason'], ['phone_demo_disabled', 'phone_missing'], true)) {
                $request->session()->forget(self::SESSION_DEMO_KEY);

                return redirect()
                    ->route('verification.notice')
                    ->withErrors(['channel' => $result['message']]);
            }

            return redirect()
                ->route('verification.otp.show')
                ->withErrors(['resend' => $result['message']]);
        }

        if ($channel === AccountVerificationCode::CHANNEL_PHONE
            && $this->verificationService->isPhoneDemoEnabled()
            && $result['plain_code'] !== null
            && $result['record'] !== null) {
            $request->session()->put(self::SESSION_DEMO_KEY, [
                'user_id' => $user->id,
                'code_id' => $result['record']->id,
                'code' => $result['plain_code'],
            ]);
        } else {
            $request->session()->forget(self::SESSION_DEMO_KEY);
        }

        return redirect()
            ->route('verification.otp.show')
            ->with('status', $channel === AccountVerificationCode::CHANNEL_PHONE ? 'otp-demo-resent' : 'otp-email-resent');
    }
}
