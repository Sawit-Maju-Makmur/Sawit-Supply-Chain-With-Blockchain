<?php

namespace Tests\Feature\Officer;

use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfAssessmentReviewTest extends TestCase
{
    use RefreshDatabase;

    private function makeAssessment(string $supplierName, string $kebun, string $jawaban): SelfAssessment
    {
        $supplier = Supplier::factory()->create(['name' => $supplierName]);
        $lahan = Lahan::create([
            'supplier_id'  => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun'   => $kebun,
            'lokasi'       => 'Riau',
            'luas_ha'      => 2.5,
            'status_lahan' => 'SHM',
        ]);

        $answers = [];
        foreach (\App\Models\AssessmentQuestion::pluck('question_key') as $key) {
            $answers[$key] = $jawaban;
        }

        return SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'lahan_id'    => $lahan->id,
            'catatan'     => 'Catatan dari ' . $supplierName,
        ], $answers);
    }

    public function test_officer_melihat_self_assessment_dari_semua_pemasok(): void
    {
        $this->makeAssessment('UD Alpha Sawit', 'Kebun Alpha', 'ya');
        $this->makeAssessment('UD Beta Sawit', 'Kebun Beta', 'tidak');

        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->get(route('officer.self-assessments.index'))
            ->assertOk()
            ->assertSee('UD Alpha Sawit')
            ->assertSee('UD Beta Sawit')
            ->assertSee('Kebun Alpha')
            ->assertSee('Kebun Beta');
    }

    public function test_officer_bisa_filter_berdasarkan_level_dan_nama_pemasok(): void
    {
        $this->makeAssessment('UD Alpha Sawit', 'Kebun Alpha', 'ya');     // Tinggi
        $this->makeAssessment('UD Beta Sawit', 'Kebun Beta', 'tidak');     // Rendah

        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->get(route('officer.self-assessments.index', ['level' => 'Tinggi']))
            ->assertOk()
            ->assertSee('UD Alpha Sawit')
            ->assertDontSee('UD Beta Sawit');

        $this->actingAs($officer)
            ->get(route('officer.self-assessments.index', ['q' => 'Beta']))
            ->assertOk()
            ->assertSee('UD Beta Sawit')
            ->assertDontSee('UD Alpha Sawit');
    }

    public function test_officer_melihat_jawaban_per_pertanyaan_di_halaman_detail(): void
    {
        $assessment = $this->makeAssessment('UD Alpha Sawit', 'Kebun Alpha', 'ya');
        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->get(route('officer.self-assessments.show', $assessment))
            ->assertOk()
            ->assertSee('UD Alpha Sawit')
            ->assertSee('Kebun Alpha')
            ->assertSee('Pembukaan/pembersihan lahan dilakukan tanpa pembakaran.')
            ->assertSee('Catatan dari UD Alpha Sawit');
    }

    public function test_role_lain_tidak_bisa_membuka_halaman_self_assessment_officer(): void
    {
        $assessment = $this->makeAssessment('UD Alpha Sawit', 'Kebun Alpha', 'ya');

        foreach (['pemasok', 'management', 'eksportir_importir'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('officer.self-assessments.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('officer.self-assessments.show', $assessment))
                ->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('officer.self-assessments.index'))->assertRedirect(route('login'));
    }
}
