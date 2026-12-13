<?php

namespace Tests\Feature;

use App\Models\AssessmentQuestion;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SelfAssessmentAnswerMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_json_answers_are_migrated_without_overwriting_existing_answer_rows(): void
    {
        $supplier = Supplier::factory()->create();
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Migrasi',
            'lokasi' => 'Kampar',
            'luas_ha' => 3,
            'status_lahan' => 'SHM',
        ]);
        $assessment = SelfAssessment::create([
            'supplier_id' => $supplier->id,
            'user_id' => User::factory()->create()->id,
            'lahan_id' => $lahan->id,
            'total_score' => 2,
            'max_score' => 4,
            'percentage' => 50,
            'level' => 'Rendah',
        ]);

        Schema::table('self_assessments', function ($table): void {
            $table->json('answers')->nullable();
        });

        $existingQuestion = AssessmentQuestion::query()
            ->where('question_key', 'tanpa_bakar')
            ->firstOrFail();
        $legacyQuestion = AssessmentQuestion::query()
            ->where('question_key', 'legalitas_lahan')
            ->firstOrFail();
        $assessment->answerRows()->create([
            'assessment_question_id' => $existingQuestion->id,
            'answer' => 'tidak',
            'score' => 0,
        ]);
        DB::table('self_assessments')
            ->where('id', $assessment->id)
            ->update(['answers' => json_encode([
                'tanpa_bakar' => 'ya',
                'legalitas_lahan' => 'ya',
            ])]);

        $migration = require database_path('migrations/2026_12_13_000001_consolidate_self_assessment_answers.php');
        $migration->up();

        $this->assertFalse(Schema::hasColumn('self_assessments', 'answers'));
        $this->assertDatabaseCount('self_assessment_answers', 2);
        $this->assertDatabaseHas('self_assessment_answers', [
            'self_assessment_id' => $assessment->id,
            'assessment_question_id' => $existingQuestion->id,
            'answer' => 'tidak',
            'score' => 0,
        ]);
        $this->assertDatabaseHas('self_assessment_answers', [
            'self_assessment_id' => $assessment->id,
            'assessment_question_id' => $legacyQuestion->id,
            'answer' => 'ya',
            'score' => 2,
        ]);
    }
}
