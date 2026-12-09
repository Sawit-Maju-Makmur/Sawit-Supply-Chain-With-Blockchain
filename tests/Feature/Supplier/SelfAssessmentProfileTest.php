<?php

namespace Tests\Feature\Supplier;

use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfAssessmentProfileTest extends TestCase
{
    use RefreshDatabase;

    private function sampleAnswers(): array
    {
        return [
            'legalitas_lahan'    => 'ya',
            'koordinat_kebun'    => 'ya',
            'catatan_panen'      => 'ya',
            'nota_pengiriman'    => 'ya',
            'asal_bibit'         => 'ya',
            'tanpa_bakar'        => 'ya',
            'tanpa_deforestasi'  => 'ya',
            'pestisida_aman'     => 'ya',
            'pupuk_berimbang'    => 'ya',
            'sempadan_air'       => 'ya',
            'pengelolaan_limbah' => 'ya',
            'apd_pekerja'        => 'ya',
            'tanpa_pekerja_anak' => 'ya',
            'anggota_kelompok'   => 'ya',
            'sertifikasi'        => 'ya',
        ];
    }

    public function test_missing_profile_fields_returns_expected_labels(): void
    {
        $incomplete = new Supplier([
            'name' => '',
            'type' => null,
            'address' => '',
            'regency' => null,
        ]);

        $this->assertFalse($incomplete->isProfileComplete());
        $this->assertSame(
            ['Nama usaha', 'Tipe pemasok', 'Alamat', 'Kabupaten'],
            $incomplete->missingProfileFields()
        );

        $partial = new Supplier([
            'name' => 'UD Sawit',
            'type' => 'mandiri',
            'address' => null,
            'regency' => '',
        ]);

        $this->assertFalse($partial->isProfileComplete());
        $this->assertSame(['Alamat', 'Kabupaten'], $partial->missingProfileFields());

        $complete = new Supplier([
            'name' => 'UD Sawit',
            'type' => 'mandiri',
            'address' => 'Jl. Sawit No. 1',
            'regency' => 'Siak',
        ]);

        $this->assertTrue($complete->isProfileComplete());
        $this->assertSame([], $complete->missingProfileFields());
    }

    public function test_incomplete_supplier_profile_is_redirected_from_create_and_blocked_on_store(): void
    {
        $user = User::factory()->create(['role' => 'pemasok', 'address' => null]);
        $supplier = $user->ensureSupplier();

        $this->assertFalse($supplier->isProfileComplete());

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertRedirect(route('pemasok.profile.edit'))
            ->assertSessionHas('error', 'Lengkapi Profil Usaha terlebih dahulu: Alamat, Kabupaten.');

        $this->actingAs($user)
            ->post(route('assessments.store'), [
                'nama_kebun' => 'Kebun Bypass',
                'luas_lahan' => 5.0,
                'answers' => $this->sampleAnswers(),
            ])
            ->assertRedirect(route('pemasok.profile.edit'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('self_assessments', 0);
    }

    public function test_complete_supplier_profile_displays_read_only_business_name_and_location_on_create_form(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'name' => 'Koperasi Sawit Sejahtera',
            'type' => 'plasma',
            'address' => 'Jl. Lintas Timur Km 10',
            'regency' => 'Pelalawan',
        ]);
        Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Sejahtera',
            'lokasi' => 'Jl. Lintas Timur Km 10, Pelalawan',
            'luas_ha' => 6.0,
            'status_lahan' => 'SHM',
        ]);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Koperasi Sawit Sejahtera')
            ->assertSee('Jl. Lintas Timur Km 10, Pelalawan')
            ->assertSee('Diambil dari Profil Usaha')
            ->assertSee(route('pemasok.profile.edit'))
            ->assertDontSee('name="nama_petani"', false)
            ->assertDontSee('name="lokasi"', false);
    }

    public function test_store_uses_supplier_and_lahan_relations_instead_of_snapshots(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'name' => 'PT Sawit Resmi',
            'type' => 'perusahaan',
            'address' => 'Jl. Raya Kebun No. 99',
            'regency' => 'Kabupaten Siak',
        ]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Inti 1',
            'lokasi' => 'Jl. Raya Kebun No. 99, Kabupaten Siak',
            'luas_ha' => 12.5,
            'status_lahan' => 'HGU',
        ]);

        $response = $this->actingAs($user)
            ->post(route('assessments.store'), [
                'lahan_id' => $lahan->id,
                'nama_petani' => 'Nama Palsu Dari Form',
                'lokasi' => 'Lokasi Palsu Dari Form',
                'nama_kebun' => 'Kebun Inti 1',
                'luas_lahan' => 12.5,
                'tahun_tanam' => 2019,
                'catatan' => 'Snapshot profil',
                'answers' => $this->sampleAnswers(),
            ]);

        $assessment = SelfAssessment::query()->firstOrFail();

        $response->assertRedirect(route('assessments.show', $assessment));
        $this->assertSame($supplier->id, $assessment->supplier_id);
        $this->assertSame('PT Sawit Resmi', $assessment->supplier->name);
        $this->assertSame('Kebun Inti 1', $assessment->lahan->nama_kebun);
        $this->assertSame('Jl. Raya Kebun No. 99, Kabupaten Siak', $assessment->lahan->lokasi);
        $this->assertDatabaseCount('self_assessment_answers', 15);
    }
}
