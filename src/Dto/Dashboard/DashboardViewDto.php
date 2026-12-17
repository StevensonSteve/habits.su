<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

use App\Enum\GoalPeriod;

final readonly class DashboardViewDto
{
    /**
     * @param list<DashboardCategoryDto> $categories
     */
    public function __construct(
        public GoalPeriod $period,
        public string $dateLabel,
        public string $summaryLabel,
        public DashboardSummaryDto $summary,
        public array $categories,
    ) {}

    public function isDay(): bool
    {
        return $this->period === GoalPeriod::DAY;
    }
}
