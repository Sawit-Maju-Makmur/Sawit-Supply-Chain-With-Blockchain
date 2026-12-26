<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti alias middleware 'verified'.
 *
 * Akun dianggap terverifikasi jika salah satu dari email_verified_at atau
 * phone_verified_at sudah terisi (User::hasVerifiedAccount()).
 */
class EnsureAccountIsVerified
{
    public function handle(Request $request, Closure $next, ?string $redirectToRoute = null): Response
    {
        $user = $request->user();

        $isUnverified = ! $user
            || ($user instanceof MustVerifyEmail && ! (
                method_exists($user, 'hasVerifiedAccount')
                    ? $user->hasVerifiedAccount()
                    : $user->hasVerifiedEmail()
            ));

        if ($isUnverified) {
            return $request->expectsJson()
                ? abort(403, 'Akun Anda belum diverifikasi.')
                : Redirect::guest(URL::route($redirectToRoute ?: 'verification.notice'));
        }

        return $next($request);
    }
}
