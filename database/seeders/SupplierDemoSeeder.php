<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data contoh untuk demo/uji: php artisan db:seed --class=SupplierDemoSeeder */
class SupplierDemoSeeder extends Seeder
{
    public function run(): void
    {
        $pemasokUser = User::where('email', 'pemasok@sawit.test')->first();

        $suppliers = collect([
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
        ])->map(fn ($r) => Supplier::factory()->create($r));

        $suppliers->push(Supplier::factory()->inactive()->create([
            'name' => 'CV Kebun Harapan',
            'type' => 'perusahaan',
            'regency' => 'Pelalawan',
            'email' => 'harapan@kebun.test',
        ]));

        $suppliers = $suppliers->concat(Supplier::factory()->count(8)->create());

        $docTypes = ['SHM', 'STDB', 'HGU', 'ISPO'];
        $docStatuses = ['approved', 'pending', 'rejected'];

        foreach ($suppliers as $index => $s) {
            $numLahans = random_int(1, 3);
            for ($i = 1; $i <= $numLahans; $i++) {
                $statusList = array_keys(Lahan::STATUS);
                $lahan = Lahan::create([
                    'supplier_id' => $s->id,
                    'nama_pemasok' => $s->name,
                    'nama_kebun' => 'Blok '.chr(64 + $i).' '.$s->name,
                    'lokasi' => $s->regency ?: 'Kampar, Riau',
                    'luas_ha' => random_int(20, 100) / 10,
                    'status_lahan' => $statusList[array_rand($statusList)],
                    'no_dokumen' => 'DOK-'.random_int(1000, 9999),
                    'keterangan' => 'Kebun sawit produktif',
                    'polygon_coordinates' => [
                        [0.123456, 101.123456],
                        [0.124456, 101.124456],
                        [0.125456, 101.123456],
                    ],
                ]);

                // Variasi status dokumen: approved, pending, rejected, expired
                $status = $docStatuses[($index + $i) % count($docStatuses)];
                $isExpired = ($index % 4 === 0 && $i === 1);

                Document::create([
                    'lahan_id' => $lahan->id,
                    'type' => $docTypes[($index + $i) % count($docTypes)],
                    'status' => $status,
                    'file_path' => 'legal-documents/demo-'.$lahan->id.'.pdf',
                    'original_filename' => 'sertifikat-'.$lahan->id.'.pdf',
                    'expires_at' => $isExpired ? now()->subMonths(random_int(1, 6)) : now()->addMonths(random_int(6, 48)),
                ]);
            }

            // Seed Self-Assessment untuk variasi skor sustainability
            // Sebagian pemasok dibuat skor Tinggi (Layak), Sedang (Perlu Perbaikan), Rendah (Belum Memenuhi), dan sebagian Belum Dinilai
            if ($index % 4 === 0) {
                // Skor Tinggi (≥ 80%)
                SelfAssessment::create([
                    'supplier_id' => $s->id,
                    'user_id' => $s->user_id,
                    'nama_petani' => $s->name,
                    'nama_kebun' => 'Kebun Utama '.$s->name,
                    'lokasi' => $s->regency ?: 'Riau',
                    'luas_lahan' => 12.5,
                    'tahun_tanam' => 2018,
                    'answers' => ['tanpa_bakar' => 'ya', 'tanpa_deforestasi' => 'ya', 'legalitas_lahan' => 'ya'],
                    'total_score' => 28,
                    'max_score' => 30,
                    'percentage' => 93.33,
                    'level' => 'Tinggi',
                    'catatan' => 'Praktik berkelanjutan sangat baik dan siap sertifikasi ISPO.',
                ]);
            } elseif ($index % 4 === 1) {
                // Skor Sedang (60% - 79%)
                SelfAssessment::create([
                    'supplier_id' => $s->id,
                    'user_id' => $s->user_id,
                    'nama_petani' => $s->name,
                    'nama_kebun' => 'Kebun Sentosa '.$s->name,
                    'lokasi' => $s->regency ?: 'Riau',
                    'luas_lahan' => 8.0,
                    'tahun_tanam' => 2019,
                    'answers' => ['tanpa_bakar' => 'ya', 'tanpa_deforestasi' => 'sebagian', 'legalitas_lahan' => 'ya'],
                    'total_score' => 20,
                    'max_score' => 30,
                    'percentage' => 66.67,
                    'level' => 'Sedang',
                    'catatan' => 'Perlu perbaikan pemupukan berimbang dan pengelolaan limbah.',
                ]);
            } elseif ($index % 4 === 2) {
                // Skor Rendah (< 60%)
                SelfAssessment::create([
                    'supplier_id' => $s->id,
                    'user_id' => $s->user_id,
                    'nama_petani' => $s->name,
                    'nama_kebun' => 'Kebun Plasma '.$s->name,
                    'lokasi' => $s->regency ?: 'Riau',
                    'luas_lahan' => 5.5,
                    'tahun_tanam' => 2020,
                    'answers' => ['tanpa_bakar' => 'tidak', 'tanpa_deforestasi' => 'tidak', 'legalitas_lahan' => 'sebagian'],
                    'total_score' => 12,
                    'max_score' => 30,
                    'percentage' => 40.00,
                    'level' => 'Rendah',
                    'catatan' => 'Memerlukan pendampingan teknis intensif dari dinas dan koperasi.',
                ]);
            }
            // index % 4 === 3 dibiarkan belum dinilai (Belum Dinilai)
        }
    }
}
