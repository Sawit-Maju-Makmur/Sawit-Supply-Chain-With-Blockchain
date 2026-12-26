<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AccountVerificationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // Akun belum dibuat di users sampai OTP terverifikasi
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseHas('registration_requests', ['email' => 'test@example.com']);
        $response->assertRedirect(route('verification.notice', absolute: false));

        $this->post(route('verification.otp.send'), ['channel' => 'email'])
            ->assertRedirect(route('verification.otp.show'));

        $sentCode = null;
        Notification::assertSentOnDemand(
            AccountVerificationOtpNotification::class,
            function (AccountVerificationOtpNotification $notification) use (&$sentCode): bool {
                $sentCode = $notification->code;

                return true;
            }
        );

        $verifyResponse = $this->post(route('verification.otp.verify'), ['code' => $sentCode]);

        $this->assertAuthenticated();
        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertNotNull(User::where('email', 'test@example.com')->firstOrFail()->email_verified_at);
    }
}
