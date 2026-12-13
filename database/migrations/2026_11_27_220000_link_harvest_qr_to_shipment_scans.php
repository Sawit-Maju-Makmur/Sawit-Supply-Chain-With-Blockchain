<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // harvest_id and blockchain fields are now defined in create_pengiriman_tbs_table.
        // Only ensure scan_events table exists and backfill data.

        if (! Schema::hasTable('pengiriman_tbs_scan_events')) {
            Schema::create('pengiriman_tbs_scan_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pengiriman_tbs_id')->constrained('pengiriman_tbs')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('accuracy_m', 8, 2)->nullable();
                $table->timestamp('scanned_at');
                $table->timestamps();
                $table->index(['pengiriman_tbs_id', 'scanned_at']);
            });
        }

        // Idempotent data backfill: link existing harvests to shipments
        if (Schema::hasTable('harvests') && Schema::hasTable('pengiriman_tbs')) {
            $harvests = DB::table('harvests')
                ->where('jenis_komoditas', 'Tandan Buah Segar (TBS)')
                ->orderBy('id')
                ->get();

            foreach ($harvests as $harvest) {
                $shipment = DB::table('pengiriman_tbs')
                    ->whereNull('harvest_id')
                    ->where('lahan_id', $harvest->lahan_id)
                    ->where('supplier_id', $harvest->supplier_id)
                    ->whereDate('tanggal_panen', $harvest->tanggal_panen)
                    ->where('berat_tbs_kg', $harvest->jumlah_kg)
                    ->first();

                if ($shipment) {
                    DB::table('pengiriman_tbs')
                        ->where('id', $shipment->id)
                        ->update(['harvest_id' => $harvest->id]);

                    continue;
                }

                DB::table('pengiriman_tbs')->insert([
                    'kode_batch' => 'TBS-'.$harvest->kode_panen,
                    'harvest_id' => $harvest->id,
                    'lahan_id' => $harvest->lahan_id,
                    'supplier_id' => $harvest->supplier_id,
                    'tanggal_panen' => $harvest->tanggal_panen,
                    'berat_tbs_kg' => $harvest->jumlah_kg,
                    'status_pengiriman' => 'dipanen',
                    'nama_mill' => 'Mill Sawit Maju Makmur',
                    'created_at' => $harvest->created_at ?? now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_tbs_scan_events');
    }
};
