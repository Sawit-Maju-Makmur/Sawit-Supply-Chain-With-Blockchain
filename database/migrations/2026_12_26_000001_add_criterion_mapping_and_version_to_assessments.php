<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('assessment_questions') && ! Schema::hasColumn('assessment_questions', 'assessment_criterion_id')) {
            Schema::table('assessment_questions', function (Blueprint $table) {
                $table->foreignId('assessment_criterion_id')
                    ->nullable()
                    ->after('category')
                    ->constrained('assessment_criteria')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('self_assessments') && ! Schema::hasColumn('self_assessments', 'assessment_version_id')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->foreignId('assessment_version_id')
                    ->nullable()
                    ->after('lahan_id')
                    ->constrained('assessment_versions')
                    ->nullOnDelete();
            });
        }

        // Pemetaan aman untuk database yang sudah memiliki kriteria awal sustainability.
        if (
            Schema::hasTable('assessment_questions')
            && Schema::hasTable('assessment_criteria')
            && Schema::hasColumn('assessment_questions', 'assessment_criterion_id')
        ) {
            $criteriaByName = DB::table('assessment_criteria')
                ->where('category', 'sustainability')
                ->where('is_active', true)
                ->pluck('id', 'name');

            $mapping = [
                'Bebas deforestasi' => ['tanpa_bakar', 'tanpa_deforestasi', 'legalitas_lahan', 'koordinat_kebun', 'sempadan_air'],
                'Pengelolaan limbah' => ['pengelolaan_limbah', 'pestisida_aman', 'pupuk_berimbang', 'catatan_panen', 'nota_pengiriman'],
                'Pelatihan praktik baik' => ['apd_pekerja', 'tanpa_pekerja_anak', 'anggota_kelompok', 'sertifikasi', 'asal_bibit'],
            ];

            foreach ($mapping as $criterionName => $questionKeys) {
                if (isset($criteriaByName[$criterionName])) {
                    DB::table('assessment_questions')
                        ->whereIn('question_key', $questionKeys)
                        ->whereNull('assessment_criterion_id')
                        ->update(['assessment_criterion_id' => $criteriaByName[$criterionName]]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('self_assessments') && Schema::hasColumn('self_assessments', 'assessment_version_id')) {
            Schema::table('self_assessments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('assessment_version_id');
            });
        }

        if (Schema::hasTable('assessment_questions') && Schema::hasColumn('assessment_questions', 'assessment_criterion_id')) {
            Schema::table('assessment_questions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('assessment_criterion_id');
            });
        }
    }
};
