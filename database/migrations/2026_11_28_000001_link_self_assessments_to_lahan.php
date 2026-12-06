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

        if (! Schema::hasColumn('self_assessments', 'lahan_id')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->foreignId('lahan_id')->nullable()->after('supplier_id')
                    ->constrained('lahans')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('self_assessments', 'nama_kebun')) {
            foreach (DB::table('self_assessments')->get() as $row) {
                $lahan = DB::table('lahans')
                    ->where('supplier_id', $row->supplier_id)
                    ->where('nama_kebun', $row->nama_kebun)
                    ->first();

                if ($lahan) {
                    DB::table('self_assessments')->where('id', $row->id)->update(['lahan_id' => $lahan->id]);
                }
            }
        }

        $columnsToDrop = array_values(array_filter(
            ['nama_petani', 'nama_kebun', 'lokasi', 'luas_lahan'],
            fn (string $column): bool => Schema::hasColumn('self_assessments', $column)
        ));

        if ($columnsToDrop !== []) {
            Schema::table('self_assessments', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }

    public function down(): void
    {
        Schema::table('self_assessments', function (Blueprint $table) {
            $table->string('nama_petani', 100)->default('');
            $table->string('nama_kebun', 100)->default('');
            $table->string('lokasi', 255)->default('');
            $table->decimal('luas_lahan', 10, 2)->default(0);
        });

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
};
