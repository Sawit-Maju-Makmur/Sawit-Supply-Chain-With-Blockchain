<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Data contoh untuk demo/uji: php artisan db:seed --class=SupplierDemoSeeder */
class SupplierDemoSeeder extends Seeder
{
    /**
     * Create demo suppliers, lahans, and documents.
     *
     * Idempotent: suppliers are matched by name; existing suppliers are not duplicated.
     * Lahans and documents use updateOrCreate keyed by unique fields.
     */
    public function run(): void
    {
        $pemasokUser = User::where('email', 'pemasok@sawit.test')->first();

        $supplierData = [
            [
                'name'     => 'Koperasi Tani Makmur',
                'type'     => 'mandiri',
                'regency'  => 'Kampar',
                'user_id'  => $pemasokUser?->id,
                'email'    => 'pemasok@sawit.test',
                'status'   => Supplier::STATUS_ACTIVE,
            ],
            [
                'name'     => 'PT Sawit Lestari',
                'type'     => 'perusahaan',
                'regency'  => 'Siak',
                'status'   => Supplier::STATUS_ACTIVE,
            ],
            [
                'name'     => 'Pak Darman',
                'type'     => 'plasma',
                'regency'  => 'Rokan Hulu',
                'status'   => Supplier::STATUS_ACTIVE,
            ],
            [
                'name'     => 'CV Kebun Harapan',
                'type'     => 'perusahaan',
                'regency'  => 'Pelalawan',
                'status'   => Supplier::STATUS_INACTIVE,
            ],
        ];

        $suppliers = collect();

        foreach ($supplierData as $data) {
            $supplier = Supplier::firstOrCreate(
                ['name' => $data['name']],
                array_merge($data, ['nik' => fake()->numerify('##############'), 'npwp' => fake()->numerify('##.###.###.##-###.###')])
            );
            $suppliers->push($supplier);
        }

        // Add 8 random suppliers with unique names
        $existingNames = $suppliers->pluck('name')->toArray();
        $randomSuppliers = Supplier::factory()->count(8)->create()->each(fn ($s) => $existingNames[] = $s->name);
        $suppliers = $suppliers->concat($randomSuppliers);

        foreach ($suppliers as $supplier) {
            $lahanCount = random_int(1, 4);

            for ($i = 0; $i < $lahanCount; $i++) {
                $block = chr(65 + ($i % 26));
                $noDokumen = 'DOK-'.$supplier->id.'-'.str_pad($i + 1, 3, '0', STR_PAD_LEFT);

                $lahan = Lahan::updateOrCreate(
                    ['no_dokumen' => $noDokumen],
                    [
                        'supplier_id'    => $supplier->id,
                        'nama_pemasok'   => $supplier->name,
                        'nama_kebun'     => 'Blok '.$block,
                        'lokasi'         => $supplier->regency ?: 'Riau',
                        'latitude'       => fake()->latitude(),
                        'longitude'      => fake()->longitude(),
                        'luas_ha'        => random_int(15, 90) / 10,
                        'status_lahan'   => array_keys(Lahan::STATUS)[array_rand(array_keys(Lahan::STATUS))],
                        'keterangan'     => 'Kebun sawit produktif',
                        'polygon_coordinates' => null,
                    ]
                );

                Document::updateOrCreate(
                    ['lahan_id' => $lahan->id, 'type' => 'SHM'],
                    [
                        'status'      => array_keys(Document::STATUSES)[array_rand(array_keys(Document::STATUSES))],
                        'expires_at'  => now()->addMonths(random_int(1, 48)),
                        'file_path'   => null,
                        'original_filename' => null,
                    ]
                );

                // Add a second document type for variety
                Document::updateOrCreate(
                    ['lahan_id' => $lahan->id, 'type' => 'STDB'],
                    [
                        'status'      => array_keys(Document::STATUSES)[array_rand(array_keys(Document::STATUSES))],
                        'expires_at'  => now()->addMonths(random_int(1, 48)),
                        'file_path'   => null,
                        'original_filename' => null,
                    ]
                );
            }

            $this->command?->info("Supplier '{$supplier->name}' prepared with {$lahanCount} lahan(s).");
        }
    }
}

