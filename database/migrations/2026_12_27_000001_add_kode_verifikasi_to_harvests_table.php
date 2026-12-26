<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('harvests', 'kode_verifikasi')) {
            Schema::table('harvests', function (Blueprint $table) {
                $table->string('kode_verifikasi', 8)->nullable()->unique()->after('qr_token');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('harvests', 'kode_verifikasi')) {
            Schema::table('harvests', function (Blueprint $table) {
                $table->dropUnique(['kode_verifikasi']);
                $table->dropColumn('kode_verifikasi');
            });
        }
    }
};
