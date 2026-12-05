<?php

namespace Database\Factories;

use App\Models\Lahan;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lahan> */
class LahanFactory extends Factory
{
    protected $model = Lahan::class;

    public function definition(): array
    {
        return [
            'supplier_id'   => Supplier::factory(),
            'nama_pemasok'  => fake()->company(),
            'nama_kebun'    => 'Kebun ' . fake()->word(),
            'lokasi'        => fake()->city(),
            'latitude'      => fake()->latitude(-6, 1),
            'longitude'     => fake()->longitude(100, 118),
            'luas_ha'       => fake()->randomFloat(2, 1, 100),
            'status_lahan'  => fake()->randomElement(array_keys(Lahan::STATUS)),
            'no_dokumen'    => fake()->numerify('DOK-####'),
            'keterangan'    => fake()->sentence(),
        ];
    }
}
