<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

final readonly class DashboardSummaryDto
{
    public function __construct(
        public int $goals,
        public int $goalsCompleted,
        public int $percent,
        public ?int $daysLeft,
    ) {}
}
