<?php

namespace Tests\Feature\Supplier;

use App\Models\AssessmentQuestion;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfAssessmentFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeSupplierAndLahan(User $user): array
    {
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'name' => 'Koperasi Sawit Maju',
            'type' => 'mandiri',
            'address' => 'Jl. Sawit Raya',
            'regency' => 'Kampar',
        ]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Maju',
            'lokasi' => 'Desa Tapung, Kampar',
            'luas_ha' => 8.25,
            'status_lahan' => 'SHM',
        ]);

        return [$supplier, $lahan];
    }

    private function answers(string $value = 'ya'): array
    {
        return array_fill_keys(AssessmentQuestion::active()->pluck('question_key')->all(), $value);
    }

    public function test_create_renders_each_active_question_as_a_radio_group_and_has_submit_button(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        [$supplier] = $this->makeSupplierAndLahan($user);
        $questions = AssessmentQuestion::active()->ordered()->get();

        $response = $this->actingAs($user)->get(route('assessments.create'))->assertOk();
        $html = $response->getContent();
        preg_match_all('/name="answers\[([^\]]+)\]"/', $html, $matches);

        $this->assertCount($questions->count() * count(config('assessment.options')), $matches[0]);
        $this->assertEqualsCanonicalizing(
            $questions->pluck('question_key')->all(),
            array_values(array_unique($matches[1]))
        );
        $response->assertSee($supplier->name)
            ->assertSee('Kebun Maju')
            ->assertSee('Simpan &amp; Evaluasi', false);
    }

    public function test_complete_submission_stores_answers_once_and_calculates_score_and_level(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        [$supplier, $lahan] = $this->makeSupplierAndLahan($user);
        $answers = $this->answers();
        $firstQuestionKey = array_key_first($answers);
        $answers[$firstQuestionKey] = 'sebagian';

        $response = $this->actingAs($user)->post(route('assessments.store'), [
            'lahan_id' => $lahan->id,
            'tahun_tanam' => 2019,
            'answers' => $answers,
        ])->assertSessionHasNoErrors();

        $assessment = SelfAssessment::query()->firstOrFail();
        $answerCount = AssessmentQuestion::active()->count();

        $this->assertDatabaseCount('self_assessments', 1);
        $this->assertDatabaseCount('self_assessment_answers', $answerCount);
        $this->assertSame($supplier->id, $assessment->supplier_id);
        $this->assertSame($lahan->id, $assessment->lahan_id);
        $this->assertSame(2 * $answerCount - 1, $assessment->total_score);
        $this->assertSame(2 * $answerCount, $assessment->max_score);
        $this->assertSame('Tinggi', $assessment->level);
        $response->assertRedirect(route('assessments.show', $assessment));
    }

    public function test_submission_reports_only_the_missing_active_answer(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        [, $lahan] = $this->makeSupplierAndLahan($user);
        $answers = $this->answers();
        $missingKey = array_key_first($answers);
        unset($answers[$missingKey]);

        $response = $this->actingAs($user)->post(route('assessments.store'), [
            'lahan_id' => $lahan->id,
            'answers' => $answers,
        ])->assertSessionHasErrors(["answers.$missingKey"]);

        $errors = session('errors')->getBag('default')->getMessages();
        $this->assertSame(["answers.$missingKey"], array_keys($errors));
        $this->assertDatabaseCount('self_assessments', 0);
    }

    public function test_supplier_index_and_show_use_supplier_and_lahan_relations(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        [$supplier, $lahan] = $this->makeSupplierAndLahan($user);
        $assessment = SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'lahan_id' => $lahan->id,
        ], $this->answers());

        $this->actingAs($user)
            ->get(route('assessments.index'))
            ->assertOk()
            ->assertSee('Koperasi Sawit Maju')
            ->assertSee('Kebun Maju');

        $this->actingAs($user)
            ->get(route('assessments.show', $assessment))
            ->assertOk()
            ->assertSee('Koperasi Sawit Maju')
            ->assertSee('Kebun Maju')
            ->assertSee('Desa Tapung, Kampar');
    }
}
