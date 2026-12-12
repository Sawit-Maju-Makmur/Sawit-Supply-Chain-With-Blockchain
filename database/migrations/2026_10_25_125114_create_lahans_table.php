<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lahans')) {
            return;
        }

        Schema::create('lahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id')->nullable();
            // FK constraint to suppliers is added by link_lahans_and_documents_to_supplier migration
            // (suppliers table is created later by prepare_tables_for_supplier_management)
            $table->string('nama_pemasok')->index();
            $table->string('nama_kebun')->index();
            $table->string('lokasi')->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('luas_ha', 10, 2);
            $table->string('status_lahan')->index();
            $table->string('no_dokumen')->nullable()->unique();
            $table->text('keterangan')->nullable();
            $table->json('polygon_coordinates')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('lahans', function (Blueprint $table) {
            $table->index(['supplier_id', 'status_lahan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lahans');
    }
};
