<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedAccount()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (TransportExceptionInterface|\ErrorException $exception) {
            if ($exception instanceof \ErrorException && ! $this->isSmtpStreamFailure($exception)) {
                throw $exception;
            }

            Log::warning('Gagal mengirim ulang email verifikasi.', [
                'user_id' => $request->user()->id,
                'exception_class' => $exception::class,
            ]);

            return back()->withErrors([
                'email' => 'Email verifikasi belum dapat dikirim. Periksa konfigurasi SMTP, lalu coba lagi.',
            ]);
        }

        return back()->with('status', 'verification-link-sent');
    }

    private function isSmtpStreamFailure(\ErrorException $exception): bool
    {
        $file = str_replace('\\', '/', $exception->getFile());

        return $exception->getMessage() === 'Trying to access array offset on value of type null'
            && str_ends_with($file, '/vendor/symfony/mailer/Transport/Smtp/Stream/AbstractStream.php');
    }
}
