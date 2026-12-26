<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Models\RegistrationRequest;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\AccountVerificationOtpNotification;
use App\Services\AccountVerificationService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PendingRegistrationOtpTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Koperasi Sawit Maju',
            'email' => 'koperasi.maju@sawit.test',
            'phone' => '081234567890',
            'address' => 'Kampar, Riau',
            'password' => 'rahasia12345',
            'password_confirmation' => 'rahasia12345',
        ], $overrides);
    }

    public function test_post_register_does_not_create_user_hashes_password_and_redirects_to_method_choice(): void
    {
        Notification::fake();

        $response = $this->post('/register', $this->registerPayload());

        $response->assertRedirect(route('verification.notice', absolute: false));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'koperasi.maju@sawit.test']);
        $this->assertDatabaseCount('registration_requests', 1);

        $req = RegistrationRequest::firstOrFail();
        $this->assertSame('Koperasi Sawit Maju', $req->name);
        $this->assertSame('081234567890', $req->phone);
        $this->assertNotSame('rahasia12345', $req->password_hash);
        $this->assertTrue(Hash::check('rahasia12345', $req->password_hash));

        // Token di session tersimpan dalam bentuk hash di database
        $plainToken = session(RegisteredUserController::SESSION_TOKEN_KEY);
        $this->assertIsString($plainToken);
        $this->assertGreaterThanOrEqual(40, strlen($plainToken));
        $this->assertNotSame($plainToken, $req->token_hash);
        $this->assertSame(RegistrationRequest::hashToken($plainToken), $req->token_hash);
    }

    public function test_email_otp_verification_creates_user_role_supplier_logs_in_and_deletes_request(): void
    {
        Notification::fake();
        Role::findOrCreate('pemasok', 'web');

        $this->post('/register', $this->registerPayload(['email' => 'email.baru@sawit.test']))
            ->assertRedirect(route('verification.notice', absolute: false));

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Batalkan pendaftaran')
            ->assertSee('Ubah data pendaftaran')
            ->assertDontSee('Keluar');

        $this->post(route('verification.otp.send'), ['channel' => 'email'])
            ->assertRedirect(route('verification.otp.show'));

        $sentCode = null;
        Notification::assertSentOnDemand(
            AccountVerificationOtpNotification::class,
            function (AccountVerificationOtpNotification $notification) use (&$sentCode): bool {
                $sentCode = $notification->code;

                return strlen($sentCode) === 6 && ctype_digit($sentCode);
            }
        );

        // Tidak pernah menampilkan kode demo di kanal email
        $this->get(route('verification.otp.show'))
            ->assertOk()
            ->assertDontSee('Lihat kode OTP demo')
            ->assertDontSee((string) $sentCode);

        $this->post(route('verification.otp.verify'), ['code' => $sentCode])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('status', 'Akun berhasil dibuat dan diverifikasi.');

        $this->assertAuthenticated();
        $user = User::where('email', 'email.baru@sawit.test')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->phone_verified_at);
        $this->assertTrue($user->hasRole('pemasok'));
        $this->assertSame(1, Supplier::where('user_id', $user->id)->count());
        $this->assertDatabaseMissing('registration_requests', ['email' => 'email.baru@sawit.test']);
        Notification::assertNotSentTo($user, VerifyEmail::class);

        // Pastikan password tidak ter-hash ganda: login ulang dengan password asli berhasil
        $this->assertTrue(Hash::check('rahasia12345', $user->password));
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'email.baru@sawit.test',
            'password' => 'rahasia12345',
        ])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_phone_demo_otp_verification_creates_user_with_phone_verified_at(): void
    {
        Notification::fake();
        Mail::fake();
        Role::findOrCreate('pemasok', 'web');

        $this->post('/register', $this->registerPayload(['email' => 'hp.baru@sawit.test']))
            ->assertRedirect(route('verification.notice', absolute: false));

        $this->post(route('verification.otp.send'), ['channel' => 'phone'])
            ->assertRedirect(route('verification.otp.show'));

        Notification::assertNothingSent();
        Mail::assertNothingSent();

        $demoCode = session(RegisteredUserController::SESSION_DEMO_KEY.'.code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $demoCode);

        $this->get(route('verification.otp.show'))
            ->assertOk()
            ->assertSee('Lihat kode OTP demo')
            ->assertSee($demoCode);

        $this->post(route('verification.otp.verify'), ['code' => $demoCode])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('status', 'Akun berhasil dibuat dan diverifikasi.');

        $user = User::where('email', 'hp.baru@sawit.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertTrue($user->hasVerifiedAccount());
        $this->assertDatabaseMissing('registration_requests', ['email' => 'hp.baru@sawit.test']);

        $this->actingAs($user)->get(route('pemasok.dashboard'))->assertOk();
    }

    public function test_registration_otp_enforces_wrong_code_max_attempts_expiry_cooldown_and_hourly_limit(): void
    {
        config(['otp.max_attempts' => 5, 'otp.resend_seconds' => 60, 'otp.max_sends_per_hour' => 5]);

        $this->post('/register', $this->registerPayload(['email' => 'aturan@sawit.test']));
        $this->post(route('verification.otp.send'), ['channel' => 'phone']);

        $realCode = session(RegisteredUserController::SESSION_DEMO_KEY.'.code');
        $wrongCode = $realCode === '000000' ? '999999' : '000000';

        // 5 kali salah membatalkan kode dan tetap tidak membuat user
        for ($i = 1; $i <= 5; $i++) {
            $this->post(route('verification.otp.verify'), ['code' => $wrongCode])
                ->assertRedirect(route('verification.otp.show'))
                ->assertSessionHasErrors('code');
        }
        $this->assertDatabaseMissing('users', ['email' => 'aturan@sawit.test']);
        $this->assertNull(RegistrationRequest::firstOrFail()->code_hash);

        // Cooldown 60 detik menolak kirim ulang sebelum 60 detik
        $this->travel(30)->seconds();
        $this->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('resend');

        // Setelah 60 detik kirim ulang berhasil -> uji kode kedaluwarsa (> 10 menit)
        $this->travel(31)->seconds();
        $this->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHas('status', 'otp-demo-resent');
        $secondCode = session(RegisteredUserController::SESSION_DEMO_KEY.'.code');

        $this->travel(11)->minutes();
        $this->post(route('verification.otp.verify'), ['code' => $secondCode])
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'aturan@sawit.test']);

        // Uji batas kirim per jam (sudah 2x, kirim ke-3,4,5 lalu ke-6 ditolak)
        for ($send = 3; $send <= 5; $send++) {
            $this->travel(61)->seconds();
            $this->post(route('verification.otp.resend'))
                ->assertRedirect(route('verification.otp.show'))
                ->assertSessionHasNoErrors();
        }

        $this->travel(61)->seconds();
        $this->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('resend');
    }

    public function test_expired_registration_request_cannot_be_used_and_creates_no_user(): void
    {
        $this->post('/register', $this->registerPayload(['email' => 'expired@sawit.test']));
        $this->post(route('verification.otp.send'), ['channel' => 'phone']);
        $code = session(RegisteredUserController::SESSION_DEMO_KEY.'.code');

        $this->travel(35)->minutes();

        $this->post(route('verification.otp.verify'), ['code' => $code])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('register');

        $this->assertDatabaseMissing('users', ['email' => 'expired@sawit.test']);
        $this->assertDatabaseMissing('registration_requests', ['email' => 'expired@sawit.test']);
    }

    public function test_another_session_cannot_access_or_verify_another_sessions_registration_request(): void
    {
        $this->post('/register', $this->registerPayload(['email' => 'sessiona@sawit.test']));
        $this->post(route('verification.otp.send'), ['channel' => 'phone']);
        $codeA = session(RegisteredUserController::SESSION_DEMO_KEY.'.code');

        // Simulasikan tamu dari session lain tanpa token milik session A
        $this->flushSession();

        $this->get(route('verification.notice'))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('register');

        $this->get(route('verification.otp.show'))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('register');

        $this->post(route('verification.otp.verify'), ['code' => $codeA])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('register');

        $this->assertDatabaseMissing('users', ['email' => 'sessiona@sawit.test']);
    }

    public function test_duplicate_email_rejected_on_register_and_checked_again_on_finalization(): void
    {
        User::factory()->create(['email' => 'sudahada@sawit.test']);

        $this->post('/register', $this->registerPayload(['email' => 'sudahada@sawit.test']))
            ->assertSessionHasErrors('email');

        // Simulasi race condition: email belum ada saat daftar, lalu dibuat sebelum finalisasi OTP
        $this->post('/register', $this->registerPayload(['email' => 'race@sawit.test']))
            ->assertRedirect(route('verification.notice', absolute: false));
        $this->post(route('verification.otp.send'), ['channel' => 'phone']);
        $code = session(RegisteredUserController::SESSION_DEMO_KEY.'.code');

        User::factory()->create(['email' => 'race@sawit.test']);

        $this->post(route('verification.otp.verify'), ['code' => $code])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'race@sawit.test')->count());
        $this->assertDatabaseMissing('registration_requests', ['email' => 'race@sawit.test']);
    }

    public function test_edit_and_cancel_registration_flows_work_properly(): void
    {
        $this->post('/register', $this->registerPayload(['email' => 'editbatal@sawit.test']))
            ->assertRedirect(route('verification.notice', absolute: false));

        // Ubah data pendaftaran: form terisi ulang tanpa kata sandi
        $this->get(route('verification.registration.edit'))
            ->assertRedirect(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Koperasi Sawit Maju')
            ->assertSee('editbatal@sawit.test')
            ->assertDontSee('rahasia12345');

        // Batalkan pendaftaran: menghapus baris registration_requests dan mengosongkan session
        $this->post(route('verification.registration.cancel'))
            ->assertRedirect(route('register'))
            ->assertSessionHas('status', 'Pendaftaran dibatalkan.');

        $this->assertDatabaseMissing('registration_requests', ['email' => 'editbatal@sawit.test']);
        $this->assertNull(session(RegisteredUserController::SESSION_TOKEN_KEY));
    }

    public function test_smtp_failure_on_registration_preserves_request_and_shows_clear_error(): void
    {
        $this->post('/register', $this->registerPayload(['email' => 'smtp.reg@sawit.test']))
            ->assertRedirect(route('verification.notice', absolute: false));

        $this->app->bind(\Illuminate\Contracts\Notifications\Dispatcher::class, function () {
            return new class
            {
                public function send($notifiables, $notification): void
                {
                    if ($notification instanceof AccountVerificationOtpNotification) {
                        throw new \ErrorException(
                            'Trying to access array offset on value of type null',
                            0,
                            E_WARNING,
                            base_path('vendor/symfony/mailer/Transport/Smtp/Stream/AbstractStream.php'),
                            91,
                        );
                    }
                }

                public function sendNow($notifiables, $notification, ?array $channels = null): void
                {
                    $this->send($notifiables, $notification);
                }
            };
        });

        $this->post(route('verification.otp.send'), ['channel' => 'email'])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('channel');

        $this->assertDatabaseHas('registration_requests', ['email' => 'smtp.reg@sawit.test']);
        $this->assertDatabaseMissing('users', ['email' => 'smtp.reg@sawit.test']);
    }

    public function test_registrations_prune_deletes_only_expired_requests_and_never_touches_users(): void
    {
        $unverifiedUser = User::factory()->unverified()->create(['email' => 'lama@sawit.test']);

        RegistrationRequest::create([
            'token_hash' => RegistrationRequest::hashToken(str_repeat('a', 48)),
            'name' => 'Expired Req',
            'email' => 'expired.req@sawit.test',
            'password_hash' => Hash::make('password123'),
            'expires_at' => now()->subMinutes(5),
        ]);

        RegistrationRequest::create([
            'token_hash' => RegistrationRequest::hashToken(str_repeat('b', 48)),
            'name' => 'Active Req',
            'email' => 'active.req@sawit.test',
            'password_hash' => Hash::make('password123'),
            'expires_at' => now()->addMinutes(20),
        ]);

        $this->artisan('registrations:prune')
            ->expectsOutputToContain('1 permintaan pendaftaran kedaluwarsa')
            ->assertSuccessful();

        $this->assertDatabaseMissing('registration_requests', ['email' => 'expired.req@sawit.test']);
        $this->assertDatabaseHas('registration_requests', ['email' => 'active.req@sawit.test']);
        $this->assertDatabaseHas('users', ['id' => $unverifiedUser->id]);
    }

    public function test_otp_page_renders_six_digit_boxes_hidden_code_input_noscript_and_countdown(): void
    {
        $this->post('/register', $this->registerPayload(['email' => 'ui6kotak@sawit.test']));
        $this->post(route('verification.otp.send'), ['channel' => 'phone']);

        $response = $this->get(route('verification.otp.show'))->assertOk();

        for ($i = 1; $i <= 6; $i++) {
            $response->assertSee('dusk="otp-digit-'.$i.'"', false);
            $response->assertSee('aria-label="Digit '.$i.' dari 6"', false);
        }

        $response->assertSee('type="hidden" name="code"', false)
            ->assertSee('<noscript>', false)
            ->assertSee('Sisa waktu:', false)
            ->assertSee('Belum menerima kode?', false)
            ->assertSee('Kirim ulang', false)
            ->assertSee('Kode berlaku 10 menit.', false);
    }
}
