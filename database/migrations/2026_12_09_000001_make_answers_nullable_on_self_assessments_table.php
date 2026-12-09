<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('self_assessments') && Schema::hasColumn('self_assessments', 'answers')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->json('answers')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Biarkan tetap nullable agar tidak mematahkan pengisian relasional Desain B.
    }
};
