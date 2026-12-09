<?php

namespace Tests\Feature\Supplier;

use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfAssessmentLahanTest extends TestCase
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

    private function completeSupplierFor(User $user, string $name = 'PT Sawit Jaya'): Supplier
    {
        return Supplier::factory()->create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => 'mandiri',
            'address' => 'Jl. Sawit Raya No. 1',
            'regency' => 'Kampar',
        ]);
    }

    public function test_pemasok_without_lahan_is_redirected_to_lahan_create_and_blocked_on_store(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $this->completeSupplierFor($user);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertRedirect(route('lahan.create'))
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->post(route('assessments.store'), [
                'lahan_id' => 999,
                'answers' => $this->sampleAnswers(),
            ])
            ->assertRedirect(route('lahan.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('self_assessments', 0);
    }

    public function test_create_form_shows_only_own_lahans_dropdown_and_read_only_area_and_location(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $this->completeSupplierFor($user);

        Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Milik Sendiri',
            'lokasi' => 'Desa Tapung, Kampar',
            'luas_ha' => 8.25,
            'status_lahan' => 'SHM',
        ]);

        $otherSupplier = Supplier::factory()->create(['name' => 'Pemasok Lain']);
        Lahan::create([
            'supplier_id' => $otherSupplier->id,
            'nama_pemasok' => $otherSupplier->name,
            'nama_kebun' => 'Kebun Rahasia Pemasok Lain',
            'lokasi' => 'Rokan Hulu',
            'luas_ha' => 50.00,
            'status_lahan' => 'HGU',
        ]);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Kebun Milik Sendiri')
            ->assertSee('Desa Tapung, Kampar')
            ->assertSee('8.25')
            ->assertDontSee('Kebun Rahasia Pemasok Lain')
            ->assertDontSee('name="nama_kebun"', false)
            ->assertDontSee('name="luas_lahan"', false)
            ->assertDontSee('name="lokasi"', false);
    }

    public function test_pemasok_cannot_use_another_suppliers_lahan_when_submitting_assessment(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $this->completeSupplierFor($user);
        Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Sendiri',
            'lokasi' => 'Kampar',
            'luas_ha' => 3.0,
            'status_lahan' => 'SHM',
        ]);

        $otherSupplier = Supplier::factory()->create();
        $otherLahan = Lahan::create([
            'supplier_id' => $otherSupplier->id,
            'nama_pemasok' => $otherSupplier->name,
            'nama_kebun' => 'Kebun Orang Lain',
            'lokasi' => 'Siak',
            'luas_ha' => 25.0,
            'status_lahan' => 'SHM',
        ]);

        $this->actingAs($user)
            ->post(route('assessments.store'), [
                'lahan_id' => $otherLahan->id,
                'tahun_tanam' => 2020,
                'answers' => $this->sampleAnswers(),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('self_assessments', 0);
    }

    public function test_store_uses_selected_lahan_relation_and_ignores_tampered_snapshot_inputs(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $this->completeSupplierFor($user, 'Koperasi Sawit Amanah');

        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Inti Blok A',
            'lokasi' => 'Kec. Minas, Siak',
            'luas_ha' => 14.75,
            'status_lahan' => 'SHM',
        ]);

        $response = $this->actingAs($user)
            ->post(route('assessments.store'), [
                'lahan_id' => $lahan->id,
                'nama_petani' => 'Petani Palsu',
                'nama_kebun' => 'Kebun Palsu',
                'luas_lahan' => 999.99,
                'lokasi' => 'Lokasi Palsu',
                'tahun_tanam' => 2017,
                'answers' => $this->sampleAnswers(),
            ]);

        $assessment = SelfAssessment::query()->firstOrFail();

        $response->assertRedirect(route('assessments.show', $assessment));
        $this->assertSame($lahan->id, $assessment->lahan_id);
        $this->assertSame($lahan->id, $assessment->lahan->id);
        $this->assertSame('Koperasi Sawit Amanah', $assessment->supplier->name);
        $this->assertSame('Kebun Inti Blok A', $assessment->lahan->nama_kebun);
        $this->assertEquals(14.75, (float) $assessment->lahan->luas_ha);
        $this->assertSame('Kec. Minas, Siak', $assessment->lahan->lokasi);
        $this->assertSame(2017, (int) $assessment->tahun_tanam);
    }

    public function test_tahun_tanam_remains_optional_manual_input_and_empty_lahan_view_hides_form(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $this->completeSupplierFor($user);

        // View guard saat $lahans kosong tidak menampilkan form dan mengarahkan ke lahan.create
        $this->actingAs($user);
        $rendered = view('assessments.create', [
            'supplier' => $supplier,
            'lahans' => collect(),
            'questions' => collect(),
            'supplierOperable' => true,
            'categories' => config('assessment.categories'),
            'options' => config('assessment.options'),
        ])->render();

        $this->assertStringContainsString(route('lahan.create'), $rendered);
        $this->assertStringNotContainsString('action="'.route('assessments.store').'"', $rendered);

        // Submit tanpa tahun_tanam tetap valid
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Tanpa Tahun',
            'lokasi' => 'Kampar',
            'luas_ha' => 4.0,
            'status_lahan' => 'SKT',
        ]);

        $this->actingAs($user)
            ->post(route('assessments.store'), [
                'lahan_id' => $lahan->id,
                'answers' => $this->sampleAnswers(),
            ])
            ->assertRedirect();

        $assessment = SelfAssessment::query()->firstOrFail();
        $this->assertNull($assessment->tahun_tanam);
    }
}
