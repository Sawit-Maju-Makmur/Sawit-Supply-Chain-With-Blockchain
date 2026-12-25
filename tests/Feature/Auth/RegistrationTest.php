<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('register.otp.show'));
        $this->assertGuest();

        $verifyResponse = $this->post(route('register.otp.verify'), [
            'code' => config('otp.demo_code'),
        ]);

        $this->assertAuthenticated();
        $verifyResponse->assertRedirect(route('dashboard', absolute: false));
    }
}
