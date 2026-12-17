<?php

declare(strict_types=1);

namespace App\Dto\Activity;

use App\Enum\ActivityUnit;

final readonly class AtivityUpsertDto
{
    public function __construct(
        public string $name, 
        public int $categoryId, 
        public ActivityUnit $unit, 
        public array $goals, 
        public bool $isDescriptionEnabled
    ) {}
}
