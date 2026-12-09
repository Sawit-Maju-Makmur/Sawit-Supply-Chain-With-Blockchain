<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('self_assessments') && ! Schema::hasColumn('self_assessments', 'lahan_id')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->foreignId('lahan_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('lahans')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('self_assessments') && Schema::hasColumn('self_assessments', 'lahan_id')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('lahan_id');
            });
        }
    }
};
