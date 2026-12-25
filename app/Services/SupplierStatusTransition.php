<?php

namespace App\Services;

final readonly class SupplierStatusTransition
{
    public function __construct(
        public int $actorId,
        public ?string $reason = null,
    ) {}
}
