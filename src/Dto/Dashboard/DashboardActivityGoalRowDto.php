<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

use App\Enum\ActivityUnit;

final readonly class DashboardActivityGoalRowDto
{
    public function __construct(
        public int $id,
        public string $name,
        public ActivityUnit $unit,
        public int $categoryId,
        public string $categoryName,
        public float $goal,
    ) {}
}
