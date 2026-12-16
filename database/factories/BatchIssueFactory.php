<?php

namespace Database\Factories;

use App\Models\BatchIssue;
use App\Models\PengirimanTbs;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BatchIssue> */
class BatchIssueFactory extends Factory
{
    protected $model = BatchIssue::class;

    public function definition(): array
    {
        return [
            'pengiriman_tbs_id' => PengirimanTbs::factory(),
            'supplier_id' => null,
            'reported_by' => null,
            'category' => fake()->randomElement(array_keys(BatchIssue::CATEGORIES)),
            'severity' => fake()->randomElement(array_keys(BatchIssue::SEVERITIES)),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'status' => 'open',
        ];
    }
}
