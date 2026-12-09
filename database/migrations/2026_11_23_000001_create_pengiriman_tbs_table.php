<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengiriman_tbs')) {
            return;
        }

        Schema::create('pengiriman_tbs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_batch')->unique()->index();
            $table->foreignId('harvest_id')->nullable()->unique()->constrained('harvests')->nullOnDelete();
            $table->foreignId('lahan_id')->constrained('lahans')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->date('tanggal_panen')->index();
            $table->decimal('berat_tbs_kg', 10, 2);
            $table->string('status_pengiriman', 30)->default('dipanen')->index();
            $table->timestamp('waktu_berangkat')->nullable();
            $table->timestamp('waktu_tiba_mill')->nullable();
            $table->string('nama_mill')->default('Mill Sawit Maju Makmur');
            $table->text('catatan_officer')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            // Blockchain fields (ordered after verified_by for readability)
            $table->string('blockchain_tx')->nullable();
            $table->string('blockchain_status')->nullable();
            $table->timestamp('blockchain_confirmed_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('pengiriman_tbs', function (Blueprint $table) {
            $table->index(['supplier_id', 'status_pengiriman']);
            $table->index(['lahan_id', 'status_pengiriman']);
            $table->index(['kode_batch', 'status_pengiriman']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_tbs');
    }
};
