<?php

namespace Tests\Feature\Auth;

use App\Models\AccountVerificationCode;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\AccountVerificationOtpNotification;
use App\Services\AccountVerificationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountVerificationOtpTest extends TestCase
{
    use RefreshDatabase;

    private function createUnverifiedPemasok(array $attributes = []): User
    {
        Role::findOrCreate('pemasok', 'web');

        $user = User::factory()->unverified()->create(array_merge([
            'role' => 'pemasok',
            'phone' => '081234567890',
        ], $attributes));

        $user->assignRole('pemasok');
        Supplier::factory()->create(['user_id' => $user->id]);

        RateLimiter::clear((new AccountVerificationService)->hourlyLimitKey($user));

        return $user;
    }

    public function test_registration_redirects_to_verify_email_without_sending_automatic_verification_link(): void
    {
        Role::findOrCreate('pemasok', 'web');
        Notification::fake();
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Petani Sawit Baru',
            'email' => 'petanibaru@sawit.test',
            'phone' => '081299998888',
            'address' => 'Kampar, Riau',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('verification.notice', absolute: false));
        Notification::assertNothingSent();
        Mail::assertNothingSent();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'petanibaru@sawit.test']);
        $this->assertDatabaseHas('registration_requests', [
            'email' => 'petanibaru@sawit.test',
            'phone' => '081299998888',
        ]);
    }

    public function test_email_channel_sends_otp_email_and_verifies_account_to_dashboard(): void
    {
        Notification::fake();
        Event::fake([Verified::class]);

        $user = $this->createUnverifiedPemasok(['email' => 'aris.petani@gmail.com']);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Pilih cara menerima kode verifikasi untuk mengaktifkan akun Anda.')
            ->assertSee('ari***@gmail.com');

        $this->actingAs($user)
            ->post(route('verification.otp.send'), ['channel' => 'email'])
            ->assertRedirect(route('verification.otp.show'));

        $sentCode = null;
        Notification::assertSentTo(
            $user,
            AccountVerificationOtpNotification::class,
            function (AccountVerificationOtpNotification $notification) use (&$sentCode, $user): bool {
                $sentCode = $notification->code;
                $mail = $notification->toMail($user);
                $html = (string) $mail->render();

                return strlen($sentCode) === 6
                    && ctype_digit($sentCode)
                    && $mail->subject === 'Kode Verifikasi Akun SIPS Sawit'
                    && str_contains($html, $sentCode)
                    && str_contains($html, 'Berlaku 10 menit.');
            }
        );

        $record = AccountVerificationCode::where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame($sentCode, $record->code_hash);
        $this->assertTrue(Hash::check($sentCode, $record->code_hash));

        // Halaman OTP untuk email tidak boleh menampilkan dropdown kode demo
        $this->actingAs($user)
            ->get(route('verification.otp.show'))
            ->assertOk()
            ->assertSee('Masukkan Kode Verifikasi')
            ->assertDontSee('Lihat kode OTP demo')
            ->assertDontSee($sentCode);

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $sentCode])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('status', 'Akun berhasil diverifikasi.');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedAccount());
        Event::assertDispatched(Verified::class);

        $this->actingAs($user)
            ->get(route('pemasok.dashboard'))
            ->assertOk();
    }

    public function test_phone_demo_channel_sends_no_notification_shows_demo_code_and_verifies_phone(): void
    {
        Notification::fake();
        Mail::fake();
        config(['otp.phone_demo' => true]);

        $user = $this->createUnverifiedPemasok(['phone' => '08123456789']);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Kirim kode ke Nomor HP (Mode Demo)')
            ->assertSee('0812****789')
            ->assertSee('Demo: kode tidak benar-benar dikirim lewat SMS');

        $this->actingAs($user)
            ->post(route('verification.otp.send'), ['channel' => 'phone'])
            ->assertRedirect(route('verification.otp.show'));

        Notification::assertNothingSent();
        Mail::assertNothingSent();

        $otpPage = $this->actingAs($user)->get(route('verification.otp.show'));
        $otpPage->assertOk()
            ->assertSee('Kode demo dibuat untuk nomor')
            ->assertSee('0812****789')
            ->assertSee('Lihat kode OTP demo')
            ->assertSee('Mode demo: pada sistem sungguhan, kode ini dikirim lewat SMS/WhatsApp.');

        $demoCode = session('account_verification.demo_otp.code');
        $this->assertIsString($demoCode);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $demoCode);
        $otpPage->assertSee($demoCode);

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $demoCode])
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertSessionHas('status', 'Akun berhasil diverifikasi.');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertTrue($user->hasVerifiedAccount());

        // User terverifikasi lewat HP dapat membuka route 'verified' dan tidak dikembalikan ke /verify-email
        $this->actingAs($user)->get(route('pemasok.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('lahan.index'))->assertOk();
        $this->actingAs($user)->get(route('verification.notice'))->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_wrong_code_increments_attempts_and_cancels_code_after_five_failures(): void
    {
        Notification::fake();
        $user = $this->createUnverifiedPemasok();

        $this->actingAs($user)->post(route('verification.otp.send'), ['channel' => 'phone']);
        $realCode = session('account_verification.demo_otp.code');
        $wrongCode = $realCode === '000000' ? '999999' : '000000';

        for ($i = 1; $i <= 4; $i++) {
            $remaining = 5 - $i;
            $this->actingAs($user)
                ->post(route('verification.otp.verify'), ['code' => $wrongCode])
                ->assertRedirect(route('verification.otp.show'))
                ->assertSessionHasErrors('code');

            $record = AccountVerificationCode::where('user_id', $user->id)->latest('id')->firstOrFail();
            $this->assertSame($i, $record->attempts);
            $this->assertNull($record->consumed_at);
            $this->assertStringContainsString("Sisa percobaan: {$remaining}", session('errors')->first('code'));
        }

        // Percobaan salah ke-5 membatalkan kode
        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('code');

        $record = AccountVerificationCode::where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame(5, $record->attempts);
        $this->assertNotNull($record->consumed_at);

        // Kode yang tadinya benar kini tidak bisa lagi dipakai
        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $realCode])
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedAccount());
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = $this->createUnverifiedPemasok();

        $this->actingAs($user)->post(route('verification.otp.send'), ['channel' => 'phone']);
        $code = session('account_verification.demo_otp.code');

        $this->travel(11)->minutes();

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $code])
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('code');

        $this->assertStringContainsString('kedaluwarsa', strtolower(session('errors')->first('code')));
        $this->assertFalse($user->fresh()->hasVerifiedAccount());
    }

    public function test_resend_blocked_before_60_seconds_and_succeeds_after_60_seconds_invalidating_old_code(): void
    {
        $user = $this->createUnverifiedPemasok();

        $this->actingAs($user)->post(route('verification.otp.send'), ['channel' => 'phone']);
        $firstCode = session('account_verification.demo_otp.code');

        // Kirim ulang sebelum 60 detik ditolak server
        $this->travel(30)->seconds();
        $this->actingAs($user)
            ->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('resend');

        // Setelah melewati 60 detik berhasil
        $this->travel(31)->seconds();
        $this->actingAs($user)
            ->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHas('status', 'otp-demo-resent');

        $secondCode = session('account_verification.demo_otp.code');
        $this->assertIsString($secondCode);

        // Jika kebetulan random sama, cek record lama sudah consumed
        $records = AccountVerificationCode::where('user_id', $user->id)->orderBy('id')->get();
        $this->assertCount(2, $records);
        $this->assertNotNull($records[0]->consumed_at);
        $this->assertNull($records[1]->consumed_at);

        if ($firstCode !== $secondCode) {
            $this->actingAs($user)
                ->post(route('verification.otp.verify'), ['code' => $firstCode])
                ->assertSessionHasErrors('code');
        }

        $this->actingAs($user)
            ->post(route('verification.otp.verify'), ['code' => $secondCode])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertTrue($user->fresh()->hasVerifiedAccount());
    }

    public function test_hourly_send_limit_is_enforced(): void
    {
        config(['otp.max_sends_per_hour' => 5, 'otp.resend_seconds' => 60]);
        $user = $this->createUnverifiedPemasok();

        // Kirim 1 via send
        $this->actingAs($user)
            ->post(route('verification.otp.send'), ['channel' => 'phone'])
            ->assertRedirect(route('verification.otp.show'));

        // Kirim 2..5 via resend setelah melewati cooldown masing-masing
        for ($i = 2; $i <= 5; $i++) {
            $this->travel(61)->seconds();
            $this->actingAs($user)
                ->post(route('verification.otp.resend'))
                ->assertRedirect(route('verification.otp.show'))
                ->assertSessionHasNoErrors();
        }

        // Kirim ke-6 dalam jam yang sama ditolak oleh RateLimiter
        $this->travel(61)->seconds();
        $this->actingAs($user)
            ->post(route('verification.otp.resend'))
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('resend');

        $this->assertStringContainsString('per jam', strtolower(session('errors')->first('resend')));
    }

    public function test_phone_demo_is_disabled_in_production_even_when_env_flag_is_true(): void
    {
        config(['otp.phone_demo' => true]);
        $user = $this->createUnverifiedPemasok(['phone' => '081234567890']);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->actingAs($user)
                ->get(route('verification.notice'))
                ->assertOk()
                ->assertDontSee('Kirim kode ke Nomor HP (Mode Demo)')
                ->assertDontSee('Lihat kode OTP demo');

            $this->actingAs($user)
                ->withSession(['_token' => 'prod-csrf-token'])
                ->post(route('verification.otp.send'), [
                    '_token' => 'prod-csrf-token',
                    'channel' => 'phone',
                ])
                ->assertRedirect(route('verification.notice'))
                ->assertSessionHasErrors('channel');
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_phone_option_is_disabled_when_user_has_no_phone(): void
    {
        config(['otp.phone_demo' => true]);
        $user = $this->createUnverifiedPemasok(['phone' => null]);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Nomor HP belum diisi')
            ->assertSee(route('profile.edit'));

        $this->actingAs($user)
            ->post(route('verification.otp.send'), ['channel' => 'phone'])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHasErrors('channel');
    }

    public function test_user_cannot_use_another_users_otp_code(): void
    {
        $userA = $this->createUnverifiedPemasok(['email' => 'usera@sawit.test']);
        $userB = $this->createUnverifiedPemasok(['email' => 'userb@sawit.test']);

        $this->actingAs($userA)->post(route('verification.otp.send'), ['channel' => 'phone']);
        $codeA = session('account_verification.demo_otp.code');

        // User B membuat kode sendiri lalu mencoba memakai kode milik User A
        $this->actingAs($userB)->post(route('verification.otp.send'), ['channel' => 'phone']);
        $codeB = session('account_verification.demo_otp.code');

        if ($codeA === $codeB) {
            AccountVerificationCode::where('user_id', $userB->id)->update([
                'code_hash' => Hash::make($codeA === '123456' ? '654321' : '123456'),
            ]);
        }

        $this->actingAs($userB)
            ->post(route('verification.otp.verify'), ['code' => $codeA])
            ->assertRedirect(route('verification.otp.show'))
            ->assertSessionHasErrors('code');

        $this->assertFalse($userB->fresh()->hasVerifiedAccount());
        $this->assertFalse($userA->fresh()->hasVerifiedAccount());
    }

    public function test_legacy_signed_verification_link_still_verifies_user(): void
    {
        Event::fake([Verified::class]);
        $user = $this->createUnverifiedPemasok();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertTrue($user->fresh()->hasVerifiedAccount());
        Event::assertDispatched(Verified::class);
    }

    public function test_unverified_user_cannot_access_verified_protected_routes(): void
    {
        $user = $this->createUnverifiedPemasok();

        $this->actingAs($user)
            ->get(route('pemasok.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('lahan.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_code_can_only_be_used_once(): void
    {
        $user = $this->createUnverifiedPemasok();
        $service = new AccountVerificationService;

        $sent = $service->sendCode($user, AccountVerificationCode::CHANNEL_PHONE);
        $this->assertTrue($sent['ok']);

        $firstCheck = $service->verifyCode($user, (string) $sent['plain_code']);
        $this->assertTrue($firstCheck['ok']);

        $secondCheck = $service->verifyCode($user, (string) $sent['plain_code']);
        $this->assertFalse($secondCheck['ok']);
    }

    public function test_otp_email_renders_sips_theme_with_plain_text_inline_logo_and_no_laravel_text(): void
    {
        config([
            'mail.default' => 'array',
            'app.locale' => 'id',
            'otp.expires_minutes' => 10,
        ]);
        app()->setLocale('id');

        $user = $this->createUnverifiedPemasok([
            'name' => 'Budi Santoso',
            'email' => 'budi@sawit.test',
        ]);

        $user->notify(new AccountVerificationOtpNotification('482913', 10));

        $sentMessages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sentMessages);

        $email = $sentMessages->first()->getOriginalMessage();
        $html = (string) $email->getHtmlBody();
        $text = (string) $email->getTextBody();

        $this->assertSame('Kode Verifikasi Akun SIPS Sawit', $email->getSubject());

        // HTML checks
        $this->assertStringContainsString('Halo Budi Santoso,', $html);
        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('Berlaku 10 menit.', $html);
        $this->assertStringContainsString('Jangan berikan kode ini kepada siapa pun', $html);
        $this->assertStringContainsString('PT Sawit Maju Makmur', $html);
        $this->assertStringContainsString('cid:', $html);
        $this->assertStringNotContainsStringIgnoringCase('Laravel', $html);
        $this->assertStringNotContainsString('127.0.0.1', $html);

        // Plain-text checks
        $this->assertNotEmpty(trim($text));
        $this->assertStringContainsString('Halo Budi Santoso,', $text);
        $this->assertStringContainsString('482913', $text);
        $this->assertStringContainsString('Berlaku 10 menit.', $text);
        $this->assertStringContainsString('PT Sawit Maju Makmur', $text);
        $this->assertStringNotContainsStringIgnoringCase('Laravel', $text);
        $this->assertStringNotContainsString('127.0.0.1', $text);
    }

    public function test_reset_password_email_uses_sips_theme_and_indonesian_copy_without_laravel(): void
    {
        config([
            'mail.default' => 'array',
            'app.locale' => 'id',
        ]);
        app()->setLocale('id');

        $user = $this->createUnverifiedPemasok([
            'name' => 'Siti Aminah',
            'email' => 'siti@sawit.test',
        ]);

        $user->notify(new ResetPassword('contoh-token-reset-123'));

        $sentMessages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sentMessages);

        $email = $sentMessages->first()->getOriginalMessage();
        $html = (string) $email->getHtmlBody();
        $text = (string) $email->getTextBody();

        $this->assertStringContainsString('SIPS Sawit', (string) $email->getSubject());
        $this->assertStringContainsString('Atur Ulang Kata Sandi', $html);
        $this->assertStringContainsString('PT Sawit Maju Makmur', $html);
        $this->assertStringContainsString('Tim SIPS Sawit', $html);
        $this->assertStringNotContainsStringIgnoringCase('Laravel', $html);
        $this->assertStringNotContainsStringIgnoringCase('Hello!', $html);
        $this->assertStringNotContainsStringIgnoringCase('Regards,', $html);
        $this->assertStringNotContainsStringIgnoringCase('Laravel', $text);
    }
}
