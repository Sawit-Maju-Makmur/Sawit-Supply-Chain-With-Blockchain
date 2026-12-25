<?php

namespace Tests\Feature\Auth;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationSecurityAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_pemasok_user_and_one_supplier(): void
    {
        Role::findOrCreate('pemasok', 'web');

        $response = $this->post('/register', [
            'name' => 'Koperasi Baru',
            'email' => 'koperasibaru@sawit.test',
            'phone' => '081234567890',
            'address' => 'Jl. Sawit Indah No. 5',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('register.otp.show'));

        $verifyResponse = $this->post(route('register.otp.verify'), [
            'code' => config('otp.demo_code'),
        ]);

        $verifyResponse->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'koperasibaru@sawit.test')->firstOrFail();
        $this->assertSame('pemasok', $user->role);
        $this->assertTrue($user->hasRole('pemasok'));
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertSame(1, Supplier::where('user_id', $user->id)->count());
    }

    public function test_new_user_with_same_email_as_another_supplier_is_not_linked_to_that_supplier(): void
    {
        $owner = User::factory()->create(['role' => 'pemasok', 'email' => 'owner@sawit.test']);
        $existingSupplier = Supplier::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Supplier Milik Owner',
            'email' => 'shared@sawit.test',
        ]);

        $newUser = User::factory()->create([
            'role' => 'pemasok',
            'name' => 'Pengguna Baru',
            'email' => 'shared@sawit.test',
        ]);

        $newSupplier = $newUser->ensureSupplier();

        $this->assertNotSame($existingSupplier->id, $newSupplier->id);
        $this->assertSame($newUser->id, $newSupplier->user_id);
        $this->assertSame($owner->id, $existingSupplier->fresh()->user_id);
    }

    public function test_registration_rolls_back_and_logs_error_when_supplier_creation_fails(): void
    {
        Log::spy();

        Supplier::creating(function (): void {
            throw new \RuntimeException('Simulasi gagal membuat supplier');
        });

        $this->post('/register', [
            'name' => 'Pemasok Gagal',
            'email' => 'gagal@sawit.test',
            'phone' => '081234567891',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('register.otp.show'));

        try {
            $response = $this->from(route('register.otp.show'))->post(route('register.otp.verify'), [
                'code' => config('otp.demo_code'),
            ]);
        } finally {
            Supplier::flushEventListeners();
        }

        $response->assertRedirect(route('register.otp.show'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'gagal@sawit.test']);
        $this->assertDatabaseMissing('suppliers', ['email' => 'gagal@sawit.test']);
        Log::shouldHaveReceived('error')->once();
    }

    public function test_unverified_pemasok_is_redirected_to_verification_notice_for_pemasok_routes_and_allowed_after_verify(): void
    {
        $unverified = User::factory()->unverified()->create(['role' => 'pemasok']);
        Supplier::factory()->create(['user_id' => $unverified->id]);

        $this->actingAs($unverified)
            ->get(route('lahan.index'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($unverified)
            ->get(route('pemasok.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($unverified)
            ->get(route('pemasok.profile.edit'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($unverified)
            ->get(route('pemasok.documents.index'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($unverified)
            ->get(route('assessments.index'))
            ->assertRedirect(route('verification.notice'));

        // Profile, verification notice, dan logout tetap dapat diakses user belum terverifikasi
        $this->actingAs($unverified)->get('/profile')->assertOk();
        $this->actingAs($unverified)->get(route('verification.notice'))->assertOk();
        $this->actingAs($unverified)->post(route('logout'))->assertRedirect('/');

        $unverified->markEmailAsVerified();

        $this->actingAs($unverified)
            ->get(route('lahan.index'))
            ->assertOk();
    }

    public function test_non_pemasok_dashboards_remain_accessible_without_verified_middleware(): void
    {
        foreach ([
            'sustainability_officer' => 'officer.dashboard',
            'management' => 'management.dashboard',
            'eksportir_importir' => 'eksportir.dashboard',
        ] as $role => $routeName) {
            Role::findOrCreate($role, 'web');
            $user = User::factory()->unverified()->create(['role' => $role]);
            $user->assignRole($role);

            $this->actingAs($user)
                ->get(route($routeName))
                ->assertOk();
        }
    }
}
