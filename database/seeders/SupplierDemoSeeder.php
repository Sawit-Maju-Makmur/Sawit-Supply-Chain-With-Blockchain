<?php

namespace Database\Seeders;

use App\Models\AssessmentQuestion;
use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data contoh untuk demo/uji: php artisan db:seed --class=SupplierDemoSeeder */
class SupplierDemoSeeder extends Seeder
{
    /**
     * Buat supplier, lahan, dokumen, dan self-assessment demo.
     *
     * Idempotent: semua record dicocokkan lewat key unik, dan nilai yang
     * dulu acak dibuat deterministik (berdasarkan index), sehingga menjalankan
     * seeder berkali-kali tidak menambah baris baru.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Supplier demo data may only be seeded in local/testing environments.');
        }

        $pemasokUser = User::where('email', 'pemasok@sawit.test')->first();

        $supplierData = [
            [
                'name' => 'Koperasi Tani Makmur',
                'type' => 'mandiri',
                'regency' => 'Kampar',
                'user_id' => $pemasokUser?->id,
                'email' => 'pemasok@sawit.test',
                'nib' => '1234567890123',
                'nik' => '1401020304050001',
            ],
            [
                'name' => 'PT Sawit Lestari',
                'type' => 'perusahaan',
                'regency' => 'Siak',
                'email' => 'contact@sawitlestari.test',
                'nib' => '9876543210123',
            ],
            [
                'name' => 'Pak Darman',
                'type' => 'plasma',
                'regency' => 'Rokan Hulu',
                'email' => 'darman@sawit.test',
            ],
            [
                'name' => 'CV Kebun Harapan',
                'type' => 'perusahaan',
                'regency' => 'Pelalawan',
                'email' => 'harapan@kebun.test',
                'status' => Supplier::STATUS_INACTIVE,
            ],
        ];

        $suppliers = collect();

        foreach ($supplierData as $data) {
            // Default fake hanya mengisi yang belum ada; data eksplisit menang.
            $defaults = [
                'nik' => fake()->numerify('################'),        // 16 digit
                'npwp' => fake()->numerify('##.###.###.#-###.###'),    // 15 digit
            ];

            $suppliers->push(
                Supplier::firstOrCreate(['name' => $data['name']], array_merge($defaults, $data))
            );
        }

        // 8 supplier tambahan dengan nama deterministik agar tidak menumpuk.
        for ($n = 1; $n <= 8; $n++) {
            $name = 'Pemasok Demo '.$n;

            $existing = Supplier::where('name', $name)->first();

            $suppliers->push(
                $existing ?? Supplier::factory()->create(['name' => $name])
            );
        }

        $docTypes = ['SHM', 'STDB', 'HGU', 'ISPO'];
        $docStatuses = ['approved', 'pending', 'rejected'];
        $statusList = array_keys(Lahan::STATUS);
        $questionIds = AssessmentQuestion::query()->pluck('id', 'question_key')->all();
        $answerOptions = config('assessment.options');

        foreach ($suppliers->values() as $index => $s) {
            $numLahans = 1 + ($index % 3); // 1-3 lahan, deterministik

            for ($i = 1; $i <= $numLahans; $i++) {
                $namaKebun = 'Blok '.chr(64 + $i).' '.$s->name;

                // Offset kecil agar polygon tiap lahan berbeda.
                $offset = ($index * 0.01) + ($i * 0.002);

                $lahan = Lahan::updateOrCreate(
                    ['supplier_id' => $s->id, 'nama_kebun' => $namaKebun],
                    [
                        'nama_pemasok' => $s->name,
                        'lokasi' => $s->regency ?: 'Kampar, Riau',
                        'luas_ha' => 2 + (($index * 7 + $i * 13) % 80) / 10,
                        'status_lahan' => $statusList[($index + $i) % count($statusList)],
                        'no_dokumen' => 'DOK-'.(1000 + $s->id * 10 + $i),
                        'keterangan' => 'Kebun sawit produktif',
                        'polygon_coordinates' => [
                            [0.123456 + $offset, 101.123456 + $offset],
                            [0.124456 + $offset, 101.124456 + $offset],
                            [0.125456 + $offset, 101.123456 + $offset],
                        ],
                    ]
                );

                // Variasi status dokumen: approved, pending, rejected, expired
                $type = $docTypes[($index + $i) % count($docTypes)];
                $isExpired = ($index % 4 === 0 && $i === 1);

                Document::updateOrCreate(
                    ['lahan_id' => $lahan->id, 'type' => $type],
                    [
                        'status' => $docStatuses[($index + $i) % count($docStatuses)],
                        'file_path' => 'legal-documents/demo-'.$lahan->id.'.pdf',
                        'original_filename' => 'sertifikat-'.$lahan->id.'.pdf',
                        'expires_at' => $isExpired
                            ? now()->subMonths(1 + ($index % 6))
                            : now()->addMonths(6 + (($index * 5) % 43)),
                    ]
                );
            }

            // Self-assessment: variasi skor sustainability.
            // index % 4: 0 = Tinggi, 1 = Sedang, 2 = Rendah, 3 = belum dinilai.
            $lahan = $s->lahans()->orderBy('id')->first();

            if (! $lahan) {
                continue;
            }

            $assessment = match ($index % 4) {
                0 => [
                    'tahun_tanam' => 2018,
                    'answers' => ['tanpa_bakar' => 'ya', 'tanpa_deforestasi' => 'ya', 'legalitas_lahan' => 'ya'],
                    'total_score' => 28,
                    'max_score' => 30,
                    'percentage' => 93.33,
                    'level' => 'Tinggi',
                    'catatan' => 'Praktik berkelanjutan sangat baik dan siap sertifikasi ISPO.',
                ],
                1 => [
                    'tahun_tanam' => 2019,
                    'answers' => ['tanpa_bakar' => 'ya', 'tanpa_deforestasi' => 'sebagian', 'legalitas_lahan' => 'ya'],
                    'total_score' => 20,
                    'max_score' => 30,
                    'percentage' => 66.67,
                    'level' => 'Sedang',
                    'catatan' => 'Perlu perbaikan pemupukan berimbang dan pengelolaan limbah.',
                ],
                2 => [
                    'tahun_tanam' => 2020,
                    'answers' => ['tanpa_bakar' => 'tidak', 'tanpa_deforestasi' => 'tidak', 'legalitas_lahan' => 'sebagian'],
                    'total_score' => 12,
                    'max_score' => 30,
                    'percentage' => 40.00,
                    'level' => 'Rendah',
                    'catatan' => 'Memerlukan pendampingan teknis intensif dari dinas dan koperasi.',
                ],
                default => null, // belum dinilai
            };

            if ($assessment) {
                $answers = $assessment['answers'];
                unset($assessment['answers']);
                $assessmentRecord = SelfAssessment::updateOrCreate(
                    ['supplier_id' => $s->id, 'lahan_id' => $lahan->id],
                    array_merge($assessment, ['user_id' => $s->user_id])
                );

                $answerRows = [];
                foreach ($answers as $questionKey => $answer) {
                    if (! isset($questionIds[$questionKey], $answerOptions[$answer]['score'])) {
                        throw new \RuntimeException("Demo assessment answer '{$questionKey}' cannot be mapped.");
                    }

                    $answerRows[] = [
                        'assessment_question_id' => $questionIds[$questionKey],
                        'answer' => $answer,
                        'score' => $answerOptions[$answer]['score'],
                    ];
                }

                $assessmentRecord->answerRows()->delete();
                $assessmentRecord->answerRows()->createMany($answerRows);
            }
        }
    }
}
