<?php

namespace Database\Seeders;

use App\Models\AssessmentCriterion;
use App\Models\AssessmentQuestion;
use App\Models\AssessmentVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AssessmentCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        if (AssessmentVersion::query()->exists() || AssessmentCriterion::query()->exists()) {
            return;
        }

        $criteria = [
            AssessmentCriterion::CATEGORY_SUSTAINABILITY => [
                [
                    'name' => 'Bebas deforestasi',
                    'question_text' => 'Apakah pemasok bebas dari deforestasi?',
                    'weight_percentage' => 40,
                ],
                [
                    'name' => 'Pengelolaan limbah',
                    'question_text' => 'Apakah pemasok mengelola limbah sesuai praktik baik?',
                    'weight_percentage' => 30,
                ],
                [
                    'name' => 'Pelatihan praktik baik',
                    'question_text' => 'Apakah pemasok memberikan pelatihan praktik baik?',
                    'weight_percentage' => 30,
                ],
            ],
            AssessmentCriterion::CATEGORY_TRACEABILITY => [
                [
                    'name' => 'Pencatatan panen per blok',
                    'question_text' => 'Apakah panen dicatat berdasarkan blok?',
                    'weight_percentage' => 50,
                ],
                [
                    'name' => 'Pelaporan TBS ke mill',
                    'question_text' => 'Apakah TBS dilaporkan ke mill?',
                    'weight_percentage' => 50,
                ],
            ],
        ];

        DB::transaction(function () use ($criteria): void {
            $version = AssessmentVersion::query()->create([
                'version_number' => 1,
                'is_active' => true,
                'notes' => 'Versi awal kriteria penilaian.',
            ]);

            foreach ($criteria as $category => $items) {
                foreach ($items as $item) {
                    $version->criteria()->create([
                        ...$item,
                        'category' => $category,
                        'regulatory_reference' => null,
                    ]);

                    AssessmentCriterion::query()->create([
                        'category' => $category,
                        'name' => $item['name'],
                        'description' => $item['question_text'],
                        'weight' => $item['weight_percentage'],
                        'is_active' => true,
                    ]);
                }
            }

            $criteriaByName = AssessmentCriterion::query()
                ->where('category', AssessmentCriterion::CATEGORY_SUSTAINABILITY)
                ->where('is_active', true)
                ->pluck('id', 'name');

            $mapping = [
                'Bebas deforestasi' => ['tanpa_bakar', 'tanpa_deforestasi', 'legalitas_lahan', 'koordinat_kebun', 'sempadan_air'],
                'Pengelolaan limbah' => ['pengelolaan_limbah', 'pestisida_aman', 'pupuk_berimbang', 'catatan_panen', 'nota_pengiriman'],
                'Pelatihan praktik baik' => ['apd_pekerja', 'tanpa_pekerja_anak', 'anggota_kelompok', 'sertifikasi', 'asal_bibit'],
            ];

            foreach ($mapping as $criterionName => $questionKeys) {
                if (isset($criteriaByName[$criterionName])) {
                    AssessmentQuestion::query()
                        ->whereIn('question_key', $questionKeys)
                        ->whereNull('assessment_criterion_id')
                        ->update(['assessment_criterion_id' => $criteriaByName[$criterionName]]);
                }
            }
        });
    }
}
