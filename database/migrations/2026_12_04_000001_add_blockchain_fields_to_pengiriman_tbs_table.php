<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengiriman_tbs')) {
            return;
        }

        Schema::table('pengiriman_tbs', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengiriman_tbs', 'blockchain_tx')) {
                $table->string('blockchain_tx')->nullable()->after('verified_by');
            }
            if (! Schema::hasColumn('pengiriman_tbs', 'blockchain_status')) {
                $table->string('blockchain_status')->nullable()->after('blockchain_tx');
            }
            if (! Schema::hasColumn('pengiriman_tbs', 'blockchain_confirmed_at')) {
                $table->timestamp('blockchain_confirmed_at')->nullable()->after('blockchain_status');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pengiriman_tbs')) {
            return;
        }

        Schema::table('pengiriman_tbs', function (Blueprint $table): void {
            $columns = ['blockchain_tx', 'blockchain_status', 'blockchain_confirmed_at'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('pengiriman_tbs', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};