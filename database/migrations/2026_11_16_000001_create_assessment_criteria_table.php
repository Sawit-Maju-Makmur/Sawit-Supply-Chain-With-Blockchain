<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assessment_criteria')) {
            return;
        }

        Schema::create('assessment_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30)->index();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->string('regulatory_reference')->nullable();
            $table->decimal('weight', 5, 2);
            $table->boolean('is_active')->default(true)->index();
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
