<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengiriman_tbs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_batch')->unique();
            $table->foreignId('lahan_id')->constrained('lahans')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->date('tanggal_panen');
            $table->decimal('berat_tbs_kg', 10, 2);
            $table->string('status_pengiriman', 30)->default('dipanen');
            $table->timestamp('waktu_berangkat')->nullable();
            $table->timestamp('waktu_tiba_mill')->nullable();
            $table->string('nama_mill')->default('Mill Sawit Maju Makmur');
            $table->text('catatan_officer')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_tbs');
    }
};
