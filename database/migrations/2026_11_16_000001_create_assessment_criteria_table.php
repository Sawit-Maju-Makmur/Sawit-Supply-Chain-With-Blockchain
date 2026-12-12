<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assessment_criteria')) {
            $hasVersionedCriteria = Schema::hasColumn('assessment_criteria', 'version_id')
                && Schema::hasColumn('assessment_criteria', 'question_text')
                && Schema::hasColumn('assessment_criteria', 'weight_percentage');

            if ($hasVersionedCriteria) {
                if (Schema::hasTable('assessment_version_criteria')) {
                    throw new RuntimeException('Both legacy and versioned assessment criteria tables exist; refusing to overwrite either table.');
                }

                Schema::rename('assessment_criteria', 'assessment_version_criteria');
            } elseif (
                Schema::hasColumn('assessment_criteria', 'weight')
                && Schema::hasColumn('assessment_criteria', 'description')
                && Schema::hasColumn('assessment_criteria', 'is_active')
            ) {
                return;
            } else {
                throw new RuntimeException('The existing assessment_criteria table has an unsupported schema.');
            }
        }

        Schema::create('assessment_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('regulatory_reference')->nullable();
            $table->decimal('weight', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_criteria');
    }
};
