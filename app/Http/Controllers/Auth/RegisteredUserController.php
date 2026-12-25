<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        try {
            $user = DB::transaction(function () use ($request): User {
                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'address' => $request->address,
                    'role' => 'pemasok',
                    'password' => Hash::make($request->password),
                ]);

                Role::findOrCreate('pemasok', 'web');
                $user->assignRole('pemasok');
                $user->ensureSupplier();

                return $user;
            });
        } catch (\Throwable $e) {
            Log::error('Gagal mendaftarkan akun pemasok.', [
                'email' => $request->email,
                'exception' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors(['register' => 'Terjadi kesalahan saat memproses pendaftaran. Silakan coba lagi.']);
        }

        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface|\ErrorException $exception) {
            if ($exception instanceof \ErrorException && ! $this->isSmtpStreamFailure($exception)) {
                throw $exception;
            }

            Log::warning('Akun berhasil dibuat, tetapi email verifikasi gagal dikirim.', [
                'user_id' => $user->id,
                'exception_class' => $exception::class,
            ]);

            Auth::login($user);

            return redirect(route('verification.notice', absolute: false))
                ->with('status', 'verification-email-failed');
        }

        Auth::login($user);

        return redirect(route('verification.notice', absolute: false));
    }

    private function isSmtpStreamFailure(\ErrorException $exception): bool
    {
        $file = str_replace('\\', '/', $exception->getFile());

        return $exception->getMessage() === 'Trying to access array offset on value of type null'
            && str_ends_with($file, '/vendor/symfony/mailer/Transport/Smtp/Stream/AbstractStream.php');
    }
}
