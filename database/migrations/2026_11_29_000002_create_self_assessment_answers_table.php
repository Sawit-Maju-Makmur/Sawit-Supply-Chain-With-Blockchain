<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jawaban per pertanyaan disimpan sebagai baris relasi:
 *   self_assessments (1) ---- (N) self_assessment_answers (N) ---- (1) assessment_questions
 * Menggantikan kolom JSON `self_assessments.answers`.
 */
return new class extends Migration
{
    private const SCORES = ['ya' => 2, 'sebagian' => 1, 'tidak' => 0];

    public function up(): void
    {
        Schema::create('self_assessment_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('self_assessment_id')->constrained('self_assessments')->cascadeOnDelete();
            $table->foreignId('assessment_question_id')->constrained('assessment_questions')->restrictOnDelete();
            $table->string('answer', 10);                       // ya | sebagian | tidak
            $table->unsignedTinyInteger('score')->default(0);   // skor saat jawaban diisi
            $table->timestamps();

            $table->unique(['self_assessment_id', 'assessment_question_id'], 'sa_answers_unique');
        });

        // Pindahkan data lama dari kolom JSON ke tabel baru.
        $questionIds = DB::table('assessment_questions')->pluck('id', 'question_key')->all();

        foreach (DB::table('self_assessments')->get() as $row) {
            $answers = json_decode($row->answers ?? '[]', true) ?: [];

            foreach ($answers as $key => $answer) {
                if (! isset($questionIds[$key]) || ! isset(self::SCORES[$answer])) {
                    continue;
                }

                DB::table('self_assessment_answers')->insert([
                    'self_assessment_id'     => $row->id,
                    'assessment_question_id' => $questionIds[$key],
                    'answer'                 => $answer,
                    'score'                  => self::SCORES[$answer],
                    'created_at'             => $row->created_at,
                    'updated_at'             => $row->created_at,
                ]);
            }
        }

        Schema::table('self_assessments', function (Blueprint $table) {
            $table->dropColumn('answers');
        });
    }

    public function down(): void
    {
        Schema::table('self_assessments', function (Blueprint $table) {
            $table->json('answers')->nullable();
        });

        $rows = DB::table('self_assessment_answers')
            ->join('assessment_questions', 'assessment_questions.id', '=', 'self_assessment_answers.assessment_question_id')
            ->select('self_assessment_answers.self_assessment_id', 'assessment_questions.question_key', 'self_assessment_answers.answer')
            ->get()
            ->groupBy('self_assessment_id');

        foreach ($rows as $assessmentId => $items) {
            DB::table('self_assessments')
                ->where('id', $assessmentId)
                ->update(['answers' => json_encode($items->pluck('answer', 'question_key')->all())]);
        }

        Schema::dropIfExists('self_assessment_answers');
    }
};
