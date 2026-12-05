<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('assessment_version_criteria')) {
            Schema::create('assessment_version_criteria', function (Blueprint $table) {
                $table->id();
                $table->foreignId('version_id')->constrained('assessment_versions')->cascadeOnDelete();
                $table->string('category');
                $table->string('name');
                $table->string('question_text');
                $table->decimal('weight_percentage', 5, 2);
                $table->timestamps();

                $table->index(['version_id', 'category']);
            });
        }

        foreach (['sustainability', 'traceability'] as $category) {
            DB::table('assessment_version_criteria')
                ->whereRaw('LOWER(category) = ?', [$category])
                ->update(['category' => $category]);
        }

        if (DB::table('assessment_criteria')->exists()) {
            return;
        }

        $activeVersionId = DB::table('assessment_versions')
            ->where('is_active', true)
            ->orderByDesc('version_number')
            ->value('id');

        if (! $activeVersionId) {
            return;
        }

        $currentCriteria = DB::table('assessment_version_criteria')
            ->where('version_id', $activeVersionId)
            ->get()
            ->map(fn (object $criterion): array => [
                'category' => $criterion->category,
                'name' => $criterion->name,
                'description' => $criterion->question_text,
                'regulatory_reference' => null,
                'weight' => $criterion->weight_percentage,
                'is_active' => true,
                'updated_by' => null,
                'created_at' => $criterion->created_at,
                'updated_at' => $criterion->updated_at,
            ])
            ->all();

        if ($currentCriteria !== []) {
            DB::table('assessment_criteria')->insert($currentCriteria);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_version_criteria');
    }
};
