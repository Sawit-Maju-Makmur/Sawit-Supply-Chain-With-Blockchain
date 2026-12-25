<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Models\PendingRegistration;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('pemasok', 'web');
        config([
            'otp.driver' => 'demo',
            'otp.demo_code' => '123456',
            'otp.demo_hint' => true,
            'otp.ttl_minutes' => 5,
            'otp.max_attempts' => 5,
            'otp.resend_cooldown_seconds' => 60,
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'email' => 'budi@sawit.test',
            'phone' => '081234567890',
            'address' => 'Jl. Sawit Makmur No. 8',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_valid_form_creates_pending_registration_without_creating_user_and_hashes_password(): void
    {
        $response = $this->post(route('register'), $this->validPayload());

        $response->assertRedirect(route('register.otp.show'));
        $this->assertGuest();

        // Belum membuat akun di tabel users atau suppliers
        $this->assertDatabaseMissing('users', ['email' => 'budi@sawit.test']);
        $this->assertDatabaseMissing('suppliers', ['email' => 'budi@sawit.test']);

        // Tersimpan di pending_registrations dengan nomor E.164 dan password ter-hash
        $pending = PendingRegistration::where('email', 'budi@sawit.test')->firstOrFail();
        $this->assertSame('+6281234567890', $pending->phone);
        $this->assertNotSame('password123', $pending->password);
        $this->assertTrue(Hash::check('password123', $pending->password));

        // Halaman OTP tampil dengan email & nomor tersamar + petunjuk demo
        $otpPage = $this->get(route('register.otp.show'));
        $otpPage->assertOk()
            ->assertSee('Verifikasi kode')
            ->assertSee('bu***@sawit.test')
            ->assertSee('+62 812****7890')
            ->assertSee('Mode demo: gunakan kode');
    }

    public function test_demo_hint_can_be_disabled_via_config(): void
    {
        config(['otp.demo_hint' => false]);

        $this->post(route('register'), $this->validPayload())
            ->assertRedirect(route('register.otp.show'));

        $this->get(route('register.otp.show'))
            ->assertOk()
            ->assertDontSee('Mode demo: gunakan kode');
    }

    public function test_correct_demo_code_creates_verified_user_deletes_pending_and_logs_in(): void
    {
        $this->post(route('register'), $this->validPayload())
            ->assertRedirect(route('register.otp.show'));

        $verifyResponse = $this->post(route('register.otp.verify'), [
            'code' => '123456',
        ]);

        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();

        $user = User::where('email', 'budi@sawit.test')->firstOrFail();
        $this->assertSame('pemasok', $user->role);
        $this->assertTrue($user->hasRole('pemasok'));
        $this->assertSame('+6281234567890', $user->phone);
        $this->assertSame('Jl. Sawit Makmur No. 8', $user->address);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertTrue(Hash::check('password123', $user->password));

        // Profil supplier otomatis dibuat dan data tertunda dihapus
        $this->assertSame(1, Supplier::where('user_id', $user->id)->count());
        $this->assertDatabaseMissing('pending_registrations', ['email' => 'budi@sawit.test']);
    }

    public function test_wrong_code_is_rejected_and_increments_attempts(): void
    {
        $this->post(route('register'), $this->validPayload());

        $response = $this->from(route('register.otp.show'))
            ->post(route('register.otp.verify'), ['code' => '000000']);

        $response->assertRedirect(route('register.otp.show'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi@sawit.test']);

        $pending = PendingRegistration::where('email', 'budi@sawit.test')->firstOrFail();
        $this->assertSame(1, $pending->attempts);
    }

    public function test_exceeding_five_wrong_attempts_blocks_even_valid_code_until_resend(): void
    {
        $this->post(route('register'), $this->validPayload());

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.otp.verify'), ['code' => '999999'])
                ->assertSessionHasErrors('code');
        }

        $pending = PendingRegistration::where('email', 'budi@sawit.test')->firstOrFail();
        $this->assertSame(5, $pending->attempts);

        // Percobaan ke-6 dengan kode benar tetap ditolak sampai kirim ulang
        $this->post(route('register.otp.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'budi@sawit.test']);

        // Kirim ulang setelah 60 detik mereset percobaan & memperbolehkan verifikasi
        $this->travel(61)->seconds();
        $this->post(route('register.otp.resend'))
            ->assertRedirect(route('register.otp.show'))
            ->assertSessionHas('status', 'Kode verifikasi baru telah dikirim (mode demo).');

        $this->assertSame(0, $pending->fresh()->attempts);

        $this->post(route('register.otp.verify'), ['code' => '123456'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'budi@sawit.test']);
    }

    public function test_expired_code_is_rejected_even_when_code_is_correct(): void
    {
        $this->post(route('register'), $this->validPayload());

        $this->travel(6)->minutes();

        $this->post(route('register.otp.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'budi@sawit.test']);
    }

    public function test_resend_before_60_seconds_is_rejected(): void
    {
        $this->post(route('register'), $this->validPayload());

        $this->travel(30)->seconds();

        $this->from(route('register.otp.show'))
            ->post(route('register.otp.resend'))
            ->assertRedirect(route('register.otp.show'))
            ->assertSessionHasErrors('code');
    }

    public function test_rate_limiter_blocks_excessive_registration_requests(): void
    {
        $email = 'spam@sawit.test';
        $phone = '+6281299998888';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register'), $this->validPayload([
                'email' => $email,
                'phone' => $phone,
            ]))->assertRedirect(route('register.otp.show'));
        }

        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'email' => $email,
                'phone' => $phone,
            ]))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('register');

        RateLimiter::clear('otp-send:email:'.sha1($email));
        RateLimiter::clear('otp-send:phone:'.sha1($phone));
    }

    public function test_indonesian_phone_variants_are_normalized_to_e164_and_invalid_rejected(): void
    {
        $this->assertSame('+6281234567890', OtpService::normalizeIndonesianPhone('0812-3456-7890'));
        $this->assertSame('+6281234567890', OtpService::normalizeIndonesianPhone('6281234567890'));
        $this->assertSame('+6281234567890', OtpService::normalizeIndonesianPhone('+62 812 3456 7890'));

        // Nomor tidak valid ditolak
        $this->from(route('register'))
            ->post(route('register'), $this->validPayload(['phone' => '12345']))
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors('phone');
    }

    public function test_duplicate_email_and_duplicate_phone_are_rejected(): void
    {
        User::factory()->create([
            'email' => 'ada@sawit.test',
            'phone' => '+6281211112222',
        ]);

        // Email duplikat
        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'email' => 'ada@sawit.test',
                'phone' => '081233334444',
            ]))
            ->assertSessionHasErrors('email');

        // Nomor duplikat dalam format lokal 08...
        $this->from(route('register'))
            ->post(route('register'), $this->validPayload([
                'email' => 'baru@sawit.test',
                'phone' => '081211112222',
            ]))
            ->assertSessionHasErrors('phone');
    }

    public function test_verify_page_without_session_redirects_to_register(): void
    {
        $this->get(route('register.otp.show'))
            ->assertRedirect(route('register'));

        $this->post(route('register.otp.verify'), ['code' => '123456'])
            ->assertRedirect(route('register'));
    }

    public function test_edit_pending_returns_to_register_with_old_data_excluding_password(): void
    {
        $this->post(route('register'), $this->validPayload());

        $response = $this->get(route('register.otp.edit'));
        $response->assertRedirect(route('register'));

        $oldInput = session()->getOldInput();
        $this->assertSame('Budi Santoso', $oldInput['name'] ?? null);
        $this->assertSame('budi@sawit.test', $oldInput['email'] ?? null);
        $this->assertSame('+6281234567890', $oldInput['phone'] ?? null);
        $this->assertArrayNotHasKey('password', $oldInput);
    }

    public function test_demo_driver_is_rejected_when_app_env_is_production(): void
    {
        Log::spy();

        // Buat pending sebelum pindah env untuk uji guard pada tahap verify
        $this->post(route('register'), $this->validPayload())
            ->assertRedirect(route('register.otp.show'));

        // Ambil sesi & CSRF token sebelum mengaktifkan env production agar CSRF tetap valid
        $this->get(route('register.otp.show'))->assertOk();
        $csrf = csrf_token();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $verifyResponse = $this->from(route('register.otp.show'))
                ->post(route('register.otp.verify'), [
                    '_token' => $csrf,
                    'code' => '123456',
                ]);

            $verifyResponse->assertRedirect(route('register.otp.show'))
                ->assertSessionHasErrors('code');

            $this->assertGuest();
            $this->assertDatabaseMissing('users', ['email' => 'budi@sawit.test']);

            // Pendaftaran baru di production dengan driver demo juga ditolak
            $storeResponse = $this->from(route('register'))
                ->post(route('register'), $this->validPayload([
                    '_token' => $csrf,
                    'email' => 'prod@sawit.test',
                    'phone' => '081277776666',
                ]));

            $storeResponse->assertRedirect(route('register'))
                ->assertSessionHasErrors('register');
            $this->assertDatabaseMissing('pending_registrations', ['email' => 'prod@sawit.test']);
        } finally {
            $this->app['env'] = $originalEnv;
        }

        Log::shouldHaveReceived('warning')->atLeast()->twice();
    }

    public function test_demo_code_is_read_dynamically_from_config(): void
    {
        config(['otp.demo_code' => '654321']);

        $this->post(route('register'), $this->validPayload())
            ->assertRedirect(route('register.otp.show'));

        // Kode lama 123456 ditolak
        $this->post(route('register.otp.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'budi@sawit.test']);

        // Kode dari konfigurasi 654321 diterima
        $this->post(route('register.otp.verify'), ['code' => '654321'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'budi@sawit.test']);
    }

    public function test_register_view_uses_vite_and_has_no_tailwind_cdn_or_dead_links(): void
    {
        $html = $this->get(route('register'))->assertOk()->getContent();

        $this->assertStringNotContainsString('cdn.tailwindcss.com', $html);
        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertStringContainsString('bg-inverse-surface', $html);
        $this->assertStringContainsString('dusk="register-phone"', $html);
    }
}
