<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const SCORES = ['ya' => 2, 'sebagian' => 1, 'tidak' => 0];

    public function up(): void
    {
        if (! Schema::hasColumn('self_assessments', 'answers')) {
            return;
        }

        $questionIds = DB::table('assessment_questions')->pluck('id', 'question_key')->all();
        $timestamp = now();

        DB::table('self_assessments')
            ->whereNotNull('answers')
            ->orderBy('id')
            ->chunkById(500, function ($assessments) use ($questionIds, $timestamp): void {
                $rows = [];

                foreach ($assessments as $assessment) {
                    try {
                        $answers = json_decode($assessment->answers, true, 512, JSON_THROW_ON_ERROR);
                    } catch (JsonException $exception) {
                        throw new RuntimeException(
                            "Self-assessment {$assessment->id} contains invalid legacy answers JSON.",
                            previous: $exception,
                        );
                    }

                    if (! is_array($answers)) {
                        throw new RuntimeException("Self-assessment {$assessment->id} answers must be a JSON object.");
                    }

                    foreach ($answers as $questionKey => $answer) {
                        if (
                            ! is_string($questionKey)
                            || ! isset($questionIds[$questionKey])
                            || ! is_string($answer)
                            || ! isset(self::SCORES[$answer])
                        ) {
                            throw new RuntimeException(
                                "Self-assessment {$assessment->id} has an answer that cannot be mapped to an active question."
                            );
                        }

                        $rows[] = [
                            'self_assessment_id' => $assessment->id,
                            'assessment_question_id' => $questionIds[$questionKey],
                            'answer' => $answer,
                            'score' => self::SCORES[$answer],
                            'created_at' => $assessment->created_at ?? $timestamp,
                            'updated_at' => $assessment->updated_at ?? $timestamp,
                        ];
                    }
                }

                foreach (array_chunk($rows, 500) as $rowChunk) {
                    DB::table('self_assessment_answers')->insertOrIgnore($rowChunk);
                }
            });

        Schema::table('self_assessments', function (Blueprint $table): void {
            $table->dropColumn('answers');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('self_assessments', 'answers')) {
            return;
        }

        Schema::table('self_assessments', function (Blueprint $table): void {
            $table->json('answers')->nullable();
        });

        $answersByAssessment = [];
        DB::table('self_assessment_answers')
            ->join('assessment_questions', 'assessment_questions.id', '=', 'self_assessment_answers.assessment_question_id')
            ->orderBy('self_assessment_answers.self_assessment_id')
            ->orderBy('self_assessment_answers.id')
            ->get([
                'self_assessment_answers.self_assessment_id',
                'assessment_questions.question_key',
                'self_assessment_answers.answer',
            ])
            ->each(function ($row) use (&$answersByAssessment): void {
                $answersByAssessment[$row->self_assessment_id][$row->question_key] = $row->answer;
            });

        foreach ($answersByAssessment as $assessmentId => $answers) {
            DB::table('self_assessments')
                ->where('id', $assessmentId)
                ->update(['answers' => json_encode($answers, JSON_THROW_ON_ERROR)]);
        }
    }
};
