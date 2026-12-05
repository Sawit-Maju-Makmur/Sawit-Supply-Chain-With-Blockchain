<?php

namespace Tests\Feature\Officer;

use App\Models\AssessmentCriterion;
use App\Models\AssessmentVersion;
use App\Models\User;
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

        $criteria = AssessmentCriterion::query()
            ->where('category', AssessmentCriterion::CATEGORY_SUSTAINABILITY)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $criteria[0]->name = 'Diperbarui lewat pengaturan tim';
        $criteria[0]->description = 'Pertanyaan diperbarui';
        $criteria[0]->weight = 70;
        $criteria[1]->weight = 30;

        $this->actingAs($officer)
            ->put(route('officer.criteria.update', AssessmentCriterion::CATEGORY_SUSTAINABILITY), [
                'category' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
                'criteria' => $criteria->map(fn (AssessmentCriterion $criterion): array => [
                    'id' => $criterion->id,
                    'name' => $criterion->name,
                    'description' => $criterion->description,
                    'regulatory_reference' => $criterion->regulatory_reference,
                    'weight' => $criterion->weight,
                    'active' => '1',
                ])->all(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('assessment_version_criteria', [
            'version_id' => $version->id,
            'category' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
            'name' => 'Diperbarui lewat pengaturan tim',
            'question_text' => 'Pertanyaan diperbarui',
            'weight_percentage' => 70,
        ]);
    }

    public function test_previous_versions_are_read_only_and_only_officers_can_publish(): void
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
