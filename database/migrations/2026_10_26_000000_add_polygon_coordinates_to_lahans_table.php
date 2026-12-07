<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('lahans')) {
            return;
        }

        Schema::table('lahans', function (Blueprint $table) {
            if (! Schema::hasColumn('lahans', 'polygon_coordinates')) {
                $table->json('polygon_coordinates')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('lahans')) {
            return;
        }

        Schema::table('lahans', function (Blueprint $table) {
            if (Schema::hasColumn('lahans', 'polygon_coordinates')) {
                $table->dropColumn('polygon_coordinates');
            }
        });
    }
};
