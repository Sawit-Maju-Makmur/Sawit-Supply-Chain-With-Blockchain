<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('harvests', 'previous_hash')) {
            Schema::table('harvests', function (Blueprint $table) {
                $table->string('previous_hash', 100)->nullable()->after('tx_hash');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('harvests', 'previous_hash')) {
            Schema::table('harvests', function (Blueprint $table) {
                $table->dropColumn('previous_hash');
            });
        }
    }
};
