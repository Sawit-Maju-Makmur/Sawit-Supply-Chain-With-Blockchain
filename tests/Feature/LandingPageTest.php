<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_access_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SIPS Sawit');
        $response->assertSee('Evaluasi Kepatuhan &amp; Ketertelusuran Pemasok Kelapa Sawit', false);
        $response->assertSee(route('login'));
        $response->assertSee(route('register'));
        $response->assertSee('#tentang-kami');
        $response->assertSee('#fitur');
        $response->assertSee('#cara-kerja');
        $response->assertSee('#keberlanjutan');
        $response->assertSee('#faq');
        $response->assertSee('#kontak');
    }

    public function test_authenticated_pemasok_redirected_to_pemasok_dashboard(): void
    {
        $pemasok = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($pemasok)->get('/');

        $response->assertRedirect(route('dashboard'));

        $dashboardResponse = $this->actingAs($pemasok)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('pemasok.dashboard'));
    }

    public function test_authenticated_management_redirected_to_management_dashboard(): void
    {
        $management = User::factory()->create([
            'role' => 'management',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($management)->get('/');

        $response->assertRedirect(route('dashboard'));

        $dashboardResponse = $this->actingAs($management)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('management.dashboard'));
    }

    public function test_authenticated_officer_redirected_to_officer_dashboard(): void
    {
        $officer = User::factory()->create([
            'role' => 'sustainability_officer',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($officer)->get('/');

        $response->assertRedirect(route('dashboard'));

        $dashboardResponse = $this->actingAs($officer)->get('/dashboard');
        $dashboardResponse->assertRedirect(route('officer.dashboard'));
    }

    public function test_login_and_register_routes_accessible_from_landing(): void
    {
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertStatus(200);

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertStatus(200);
    }
}
