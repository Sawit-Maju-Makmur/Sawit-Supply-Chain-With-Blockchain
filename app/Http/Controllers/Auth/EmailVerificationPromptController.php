<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RegistrationRequest;
use App\Services\AccountVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    public function __construct(
        private readonly AccountVerificationService $verificationService,
    ) {}

    /**
     * Tampilkan halaman pilihan metode verifikasi (baik untuk tamu yang mendaftar
     * maupun akun lama yang sudah login tetapi belum terverifikasi).
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if ($user) {
            if ($user->hasVerifiedAccount()) {
                return redirect()->intended(route('dashboard', absolute: false));
            }

            $phone = $user->verificationPhone();

            return view('auth.verify-email', [
                'isRegistrationFlow' => false,
                'maskedEmail' => $this->verificationService->maskEmail($user->email),
                'maskedPhone' => $this->verificationService->maskPhone($phone),
                'hasPhone' => $phone !== null,
                'phoneDemoEnabled' => $this->verificationService->isPhoneDemoEnabled(),
                'isLogMailer' => config('mail.default') === 'log',
            ]);
        }

        $token = $request->session()->get(RegisteredUserController::SESSION_TOKEN_KEY);
        $registration = is_string($token) ? RegistrationRequest::findByPlainToken($token) : null;

        if (! $registration || $registration->isExpired()) {
            $registration?->delete();
            $request->session()->forget([
                RegisteredUserController::SESSION_TOKEN_KEY,
                RegisteredUserController::SESSION_DEMO_KEY,
            ]);

            return redirect()
                ->route('register')
                ->withErrors(['register' => 'Sesi pendaftaran berakhir, silakan daftar ulang.']);
        }

        $phone = $registration->verificationPhone();

        return view('auth.verify-email', [
            'isRegistrationFlow' => true,
            'maskedEmail' => $this->verificationService->maskEmail($registration->email),
            'maskedPhone' => $this->verificationService->maskPhone($phone),
            'hasPhone' => $phone !== null,
            'phoneDemoEnabled' => $this->verificationService->isPhoneDemoEnabled(),
            'isLogMailer' => config('mail.default') === 'log',
        ]);
    }
}
