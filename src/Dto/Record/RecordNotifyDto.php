<?php

declare(strict_types=1);

namespace App\Dto\Record;

use App\Enum\ActivityUnit;

final readonly class RecordNotifyDto
{
    public function __construct(
        public string $userName,
        public string $activityName,
        public float $amount,
        public ActivityUnit $unit,
        public string $description,
        public int $activityId = 0,
        public string $createdAt = '',
        public bool $deleted = false,
        public string $categoryName = '',
    ) {}
}
