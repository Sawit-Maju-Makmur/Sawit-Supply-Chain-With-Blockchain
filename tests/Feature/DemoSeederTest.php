<?php

namespace Tests\Feature;

use App\Models\AssessmentQuestion;
use App\Models\SelfAssessment;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SupplierDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_does_not_create_demo_data_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('suppliers', 0);
        $this->assertDatabaseCount('pengiriman_tbs', 0);
    }

    public function test_demo_assessment_answers_use_the_relational_source_of_truth(): void
    {
        $this->seed([RoleSeeder::class, SupplierDemoSeeder::class]);

        $assessment = SelfAssessment::query()
            ->where('level', 'Tinggi')
            ->firstOrFail();

        $this->assertFalse(Schema::hasColumn('self_assessments', 'answers'));
        $this->assertCount(3, $assessment->answerRows);

        $burningQuestion = AssessmentQuestion::query()
            ->where('question_key', 'tanpa_bakar')
            ->firstOrFail();

        $this->assertDatabaseHas('self_assessment_answers', [
            'self_assessment_id' => $assessment->id,
            'assessment_question_id' => $burningQuestion->id,
            'answer' => 'ya',
            'score' => 2,
        ]);

        $this->seed(SupplierDemoSeeder::class);
        $this->assertCount(3, $assessment->fresh()->answerRows);
    }
}
