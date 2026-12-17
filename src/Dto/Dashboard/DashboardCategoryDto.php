<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

final readonly class DashboardCategoryDto
{
    /**
     * @param list<DashboardActivityDto> $activities
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $goals,
        public int $goalsCompleted,
        public array $activities,
    ) {}
}
