<?php

namespace Tests\Feature\Officer;

use App\Models\AssessmentCriterion;
use App\Models\AssessmentVersion;
use App\Models\User;
use Database\Seeders\AssessmentCriteriaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentCriteriaVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_can_publish_a_version_and_keep_active_criteria_in_sync(): void
    {
        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->post(route('officer.criteria.versions.store'), [
                'notes' => 'Versi awal',
                'criteria' => $this->criteriaPayload('Awal'),
            ])
            ->assertRedirect(route('officer.criteria.versions.index'))
            ->assertSessionHas('success');

        $version = AssessmentVersion::query()->where('is_active', true)->firstOrFail();
        $this->assertSame(1, $version->version_number);
        $this->assertDatabaseCount('assessment_version_criteria', 4);
        $this->assertDatabaseHas('assessment_criteria', [
            'category' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
            'name' => 'Awal Sustainability A',
            'description' => 'Pertanyaan Awal Sustainability A',
            'weight' => 60,
            'is_active' => true,
            'updated_by' => $officer->id,
        ]);

        $activeCriteria = AssessmentCriterion::query()
            ->where('category', AssessmentCriterion::CATEGORY_SUSTAINABILITY)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $this->actingAs($officer)
            ->put(route('officer.criteria.update', AssessmentCriterion::CATEGORY_SUSTAINABILITY), [
                'category' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
                'criteria' => $activeCriteria->map(fn (AssessmentCriterion $criterion, int $index): array => [
                    'id' => $criterion->id,
                    'name' => $index === 0 ? 'Kriteria yang diperbarui' : $criterion->name,
                    'description' => $index === 0 ? 'Pertanyaan diperbarui' : $criterion->description,
                    'regulatory_reference' => $criterion->regulatory_reference,
                    'weight' => $index === 0 ? 70 : 30,
                    'active' => '1',
                ])->all(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assessment_version_criteria', [
            'version_id' => $version->id,
            'category' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
            'name' => 'Kriteria yang diperbarui',
            'question_text' => 'Pertanyaan diperbarui',
            'weight_percentage' => 70,
        ]);
    }

    public function test_each_category_must_have_a_total_weight_of_exactly_one_hundred_percent(): void
    {
        $officer = User::factory()->create(['role' => 'sustainability_officer']);
        $criteria = $this->criteriaPayload('Invalid');
        $criteria[1]['weight_percentage'] = 39.99;

        $this->actingAs($officer)
            ->from(route('officer.criteria.versions.index'))
            ->post(route('officer.criteria.versions.store'), ['criteria' => $criteria])
            ->assertRedirect(route('officer.criteria.versions.index'))
            ->assertSessionHasErrors('criteria');

        $this->assertDatabaseCount('assessment_versions', 0);
        $this->assertDatabaseCount('assessment_criteria', 0);
    }

    public function test_archived_versions_are_read_only_and_only_officers_can_publish(): void
    {
        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->post(route('officer.criteria.versions.store'), ['criteria' => $this->criteriaPayload('Pertama')])
            ->assertRedirect(route('officer.criteria.versions.index'));
        $previousVersion = AssessmentVersion::query()->firstOrFail();

        $this->actingAs($officer)
            ->post(route('officer.criteria.versions.store'), ['criteria' => $this->criteriaPayload('Kedua')])
            ->assertRedirect(route('officer.criteria.versions.index'));

        $this->actingAs($officer)
            ->get(route('officer.criteria.versions.index', ['version' => $previousVersion->id]))
            ->assertOk()
            ->assertSee('Versi arsip hanya dapat dilihat')
            ->assertSee('readonly');

        $management = User::factory()->create(['role' => 'management']);
        $this->actingAs($management)
            ->post(route('officer.criteria.versions.store'), ['criteria' => $this->criteriaPayload('Ditolak')])
            ->assertForbidden();

        $this->assertDatabaseCount('assessment_versions', 2);
        $this->assertDatabaseHas('assessment_versions', [
            'id' => $previousVersion->id,
            'is_active' => false,
        ]);
    }

    public function test_seeder_creates_initial_criteria_and_is_idempotent(): void
    {
        $seeder = new AssessmentCriteriaSeeder;
        $seeder->run();
        $seeder->run();

        $version = AssessmentVersion::query()->where('is_active', true)->firstOrFail();

        $this->assertSame(1, $version->version_number);
        $this->assertDatabaseCount('assessment_versions', 1);
        $this->assertDatabaseCount('assessment_version_criteria', 5);
        $this->assertDatabaseCount('assessment_criteria', 5);
        $this->assertEquals(100, $version->criteria()
            ->where('category', AssessmentCriterion::CATEGORY_SUSTAINABILITY)
            ->sum('weight_percentage'));
        $this->assertEquals(100, $version->criteria()
            ->where('category', AssessmentCriterion::CATEGORY_TRACEABILITY)
            ->sum('weight_percentage'));
    }

    private function criteriaPayload(string $prefix): array
    {
        $criteria = [];

        foreach (AssessmentCriterion::CATEGORIES as $category => $label) {
            $criteria[] = [
                'category' => $category,
                'name' => "{$prefix} {$label} A",
                'question_text' => "Pertanyaan {$prefix} {$label} A",
                'weight_percentage' => 60,
            ];
            $criteria[] = [
                'category' => $category,
                'name' => "{$prefix} {$label} B",
                'question_text' => "Pertanyaan {$prefix} {$label} B",
                'weight_percentage' => 40,
            ];
        }

        return $criteria;
    }
}
