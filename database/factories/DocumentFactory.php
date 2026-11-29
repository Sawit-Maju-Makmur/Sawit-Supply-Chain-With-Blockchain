<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\Lahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'lahan_id'          => Lahan::factory(),
            'type'              => fake()->randomElement(['ISPO', 'RSPO', 'ISCC', 'SKT']),
            'file_path'         => 'legal-documents/test/dummy.pdf',
            'original_filename' => 'dummy.pdf',
            'status'            => 'pending',
            'expires_at'        => null,
            'reviewed_by'       => null,
            'reviewed_at'       => null,
            'review_notes'      => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status'      => 'approved',
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(?string $notes = null): static
    {
        return $this->state(fn () => [
            'status'       => 'rejected',
            'reviewed_at'  => now(),
            'review_notes' => $notes ?? 'Dokumen tidak valid.',
        ]);
    }

    public function expiringSoon(int $daysLeft = 5): static
    {
        return $this->state(fn () => [
            'status'     => 'approved',
            'expires_at' => now()->addDays($daysLeft),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status'     => 'approved',
            'expires_at' => now()->subDays(1),
        ]);
    }
}
