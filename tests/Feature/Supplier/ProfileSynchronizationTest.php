<?php

namespace Tests\Feature\Supplier;

use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileSynchronizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_profile_form_displays_email_as_read_only_with_account_link_and_ignores_submitted_email(): void
    {
        $user = User::factory()->create([
            'role' => 'pemasok',
            'email' => 'akun@sawit.test',
        ]);
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'email' => 'akun@sawit.test',
            'phone' => '081111111111',
            'address' => 'Alamat Usaha Lama',
            'regency' => 'Siak',
        ]);

        $this->actingAs($user)
            ->get(route('pemasok.profile.edit'))
            ->assertOk()
            ->assertSee('akun@sawit.test')
            ->assertSee('Ubah di profil akun')
            ->assertSee(route('profile.edit'));

        $this->actingAs($user)
            ->put(route('pemasok.profile.update'), [
                'type' => 'plasma',
                'name' => 'Koperasi Sawit Jaya',
                'address' => 'Jl. Usaha Baru No. 8',
                'regency' => 'Kampar',
                'phone' => '082222222222',
                'email' => 'palsu@evil.test',
            ])
            ->assertRedirect(route('pemasok.profile.edit'))
            ->assertSessionHas('success');

        $supplier->refresh();
        $this->assertSame('akun@sawit.test', $supplier->email);
        $this->assertSame('082222222222', $supplier->phone);
        $this->assertSame('Jl. Usaha Baru No. 8', $supplier->address);
        $this->assertSame('Kampar', $supplier->regency);
    }

    public function test_updating_account_email_syncs_supplier_email_without_overwriting_business_phone_or_address_and_resends_verification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'role' => 'pemasok',
            'email' => 'lama@sawit.test',
            'phone' => '081000000001',
            'address' => 'Alamat Pribadi Akun',
        ]);
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'email' => 'lama@sawit.test',
            'phone' => '089999999999',
            'address' => 'Alamat Usaha Tetap',
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'baru@sawit.test',
                'phone' => '081000000002',
                'address' => 'Alamat Pribadi Baru',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $supplier->refresh();

        $this->assertSame('baru@sawit.test', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('baru@sawit.test', $supplier->email);
        $this->assertSame('089999999999', $supplier->phone);
        $this->assertSame('Alamat Usaha Tetap', $supplier->address);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_updating_supplier_name_syncs_nama_pemasok_on_all_owned_lahans(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'name' => 'Nama Usaha Awal',
            'type' => 'mandiri',
        ]);

        $lahan1 = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => 'Nama Usaha Awal',
            'nama_kebun' => 'Kebun 1',
            'lokasi' => 'Kampar',
            'luas_ha' => 5,
            'status_lahan' => 'SHM',
        ]);
        $lahan2 = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => 'Nama Usaha Awal',
            'nama_kebun' => 'Kebun 2',
            'lokasi' => 'Siak',
            'luas_ha' => 7,
            'status_lahan' => 'SHM',
        ]);

        $otherSupplier = Supplier::factory()->create(['name' => 'Usaha Lain']);
        $otherLahan = Lahan::create([
            'supplier_id' => $otherSupplier->id,
            'nama_pemasok' => 'Usaha Lain',
            'nama_kebun' => 'Kebun Lain',
            'lokasi' => 'Pelalawan',
            'luas_ha' => 4,
            'status_lahan' => 'SHM',
        ]);

        $this->actingAs($user)
            ->put(route('pemasok.profile.update'), [
                'type' => 'mandiri',
                'name' => 'Nama Usaha Baru',
            ])
            ->assertRedirect(route('pemasok.profile.edit'));

        $this->assertSame('Nama Usaha Baru', $lahan1->fresh()->nama_pemasok);
        $this->assertSame('Nama Usaha Baru', $lahan2->fresh()->nama_pemasok);
        $this->assertSame('Usaha Lain', $otherLahan->fresh()->nama_pemasok);
    }

    public function test_phone_nik_and_npwp_validation_matches_database_limits_and_phone_input_is_not_required(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        Supplier::factory()->create(['user_id' => $user->id]);

        // Form profil akun tidak memiliki atribut required pada input phone
        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertDontSee('name="phone" type="text" class="mt-1 block w-full" value="" required', false);

        // Phone nullable & max:20 di profil akun
        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => null,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => str_repeat('1', 21),
            ])
            ->assertSessionHasErrors('phone');

        // Phone max:20, NIK max:16, NPWP max:25 di profil usaha
        $this->actingAs($user)
            ->put(route('pemasok.profile.update'), [
                'type' => 'mandiri',
                'name' => 'Usaha Validasi',
                'phone' => str_repeat('1', 21),
                'nik' => str_repeat('1', 17),
                'npwp' => str_repeat('1', 26),
            ])
            ->assertSessionHasErrors(['phone', 'nik', 'npwp']);
    }
}
