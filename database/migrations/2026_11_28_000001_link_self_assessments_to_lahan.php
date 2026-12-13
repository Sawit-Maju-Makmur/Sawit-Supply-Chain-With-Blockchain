<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi self-assessment: data petani & kebun tidak lagi diketik manual,
 * tetapi diambil lewat relasi:
 *   self_assessments.supplier_id -> suppliers (petani)
 *   self_assessments.lahan_id    -> lahans    (kebun, termasuk lokasi & luas)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('self_assessments')) {
            return;
        }

        // 1. Tambah kolom relasi ke lahans (hanya jika belum ada)
        if (! Schema::hasColumn('self_assessments', 'lahan_id')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->foreignId('lahan_id')->nullable()->after('supplier_id')
                    ->constrained('lahans')->nullOnDelete();
            });
        }

        // 2. Data lama: cocokkan nama_kebun lama dengan lahan milik pemasok yang sama
        if (Schema::hasColumn('self_assessments', 'nama_kebun') && Schema::hasColumn('self_assessments', 'lahan_id')) {
            foreach (DB::table('self_assessments')->get() as $row) {
                if (! $row->lahan_id) {
                    $lahan = DB::table('lahans')
                        ->where('supplier_id', $row->supplier_id)
                        ->where('nama_kebun', $row->nama_kebun)
                        ->first();

                    if ($lahan) {
                        DB::table('self_assessments')->where('id', $row->id)->update(['lahan_id' => $lahan->id]);
                    }
                }
            }
        }

        // 3. Hapus kolom duplikat (sekarang diambil dari suppliers & lahans)
        $dropColumns = [];
        foreach (['nama_petani', 'nama_kebun', 'lokasi', 'luas_lahan'] as $col) {
            if (Schema::hasColumn('self_assessments', $col)) {
                $dropColumns[] = $col;
            }
        }
        if (! empty($dropColumns)) {
            Schema::table('self_assessments', function (Blueprint $table) use ($dropColumns) {
                $table->dropColumn($dropColumns);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('self_assessments', 'lahan_id')) {
            foreach (DB::table('self_assessments')->get() as $row) {
                $supplier = DB::table('suppliers')->where('id', $row->supplier_id)->first();
                $lahan = $row->lahan_id ? DB::table('lahans')->where('id', $row->lahan_id)->first() : null;

                DB::table('self_assessments')->where('id', $row->id)->update([
                    'nama_petani' => $supplier->name ?? '',
                    'nama_kebun'  => $lahan->nama_kebun ?? '',
                    'lokasi'      => $lahan->lokasi ?? '',
                    'luas_lahan'  => $lahan->luas_ha ?? 0,
                ]);
            }

            Schema::table('self_assessments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('lahan_id');
            });
        }

        foreach (['nama_petani', 'nama_kebun', 'lokasi'] as $col) {
            if (! Schema::hasColumn('self_assessments', $col)) {
                Schema::table('self_assessments', function (Blueprint $table) use ($col) {
                    $table->string($col, $col === 'lokasi' ? 255 : 100)->default('');
                });
            }
        }

        if (! Schema::hasColumn('self_assessments', 'luas_lahan')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->decimal('luas_lahan', 10, 2)->default(0);
            });
        }
    }
};
