<?php

namespace Tests\Feature\Officer;

use App\Models\AssessmentCriterion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentVersion;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\AssessmentCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SustainabilityWeightedScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_changing_sustainability_weights_changes_new_score_while_old_score_stays_unchanged(): void
    {
        $this->seed(AssessmentCriteriaSeeder::class);

        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Bobot',
            'lokasi' => 'Kampar',
            'luas_ha' => 5,
            'status_lahan' => 'SHM',
        ]);

        // Jawab 'ya' hanya untuk pertanyaan yang dipetakan ke 'Bebas deforestasi' (bobot awal 40%)
        $deforestKeys = ['tanpa_bakar', 'tanpa_deforestasi', 'legalitas_lahan', 'koordinat_kebun', 'sempadan_air'];
        $answers = [];
        foreach (AssessmentQuestion::active()->pluck('question_key') as $key) {
            $answers[$key] = in_array($key, $deforestKeys, true) ? 'ya' : 'tidak';
        }

        $first = SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'lahan_id' => $lahan->id,
        ], $answers);

        $activeVersion = AssessmentVersion::query()->where('is_active', true)->firstOrFail();
        $this->assertSame($activeVersion->id, $first->assessment_version_id);
        $this->assertEquals(40.0, (float) $first->percentage);

        // Ubah bobot: Bebas deforestasi 70%, Pengelolaan limbah 20%, Pelatihan praktik baik 10%
        AssessmentCriterion::where('name', 'Bebas deforestasi')->update(['weight' => 70]);
        AssessmentCriterion::where('name', 'Pengelolaan limbah')->update(['weight' => 20]);
        AssessmentCriterion::where('name', 'Pelatihan praktik baik')->update(['weight' => 10]);

        $second = SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'lahan_id' => $lahan->id,
        ], $answers);

        $this->assertEquals(70.0, (float) $second->percentage);
        $this->assertEquals(40.0, (float) $first->fresh()->percentage);
    }

    public function test_unmapped_questions_fall_back_to_legacy_equal_scoring(): void
    {
        // Tanpa seeder kriteria, assessment_criterion_id null dan tidak ada bobot aktif
        $keys = AssessmentQuestion::active()->pluck('question_key')->all();
        $answers = [];
        foreach ($keys as $index => $key) {
            $answers[$key] = $index < 5 ? 'ya' : 'tidak';
        }

        $result = SelfAssessment::calculate($answers);
        $expectedPct = round((5 * 2) / (count($keys) * 2) * 100, 2);

        $this->assertSame($expectedPct, $result['percentage']);
    }
}
