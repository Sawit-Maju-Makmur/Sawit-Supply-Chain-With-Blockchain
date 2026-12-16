<?php

namespace Database\Factories;

use App\Models\Lahan;
use App\Models\PengirimanTbs;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PengirimanTbs> */
class PengirimanTbsFactory extends Factory
{
    protected $model = PengirimanTbs::class;

    public function definition(): array
    {
        return [
            'kode_batch' => 'TBS-'.Str::upper(Str::random(12)),
            'lahan_id' => Lahan::factory(),
            'tanggal_panen' => today(),
            'berat_tbs_kg' => fake()->randomFloat(2, 1, 100000),
            'status_pengiriman' => 'dipanen',
        ];
    }
}
