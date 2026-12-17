<?php

declare(strict_types=1);

namespace App\Service\Dashboard;

use App\Dto\Dashboard\DashboardActivityDto;
use App\Dto\Dashboard\DashboardCategoryDto;

final class DashboardCategoryBuilder
{
    /** @var list<DashboardActivityDto> */
    private array $activities = [];

    private int $goals = 0;

    private int $goalsCompleted = 0;

    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {}

    public function add(DashboardActivityDto $activity): void
    {
        $this->activities[] = $activity;
        ++$this->goals;
        if ($activity->isComplete()) {
            ++$this->goalsCompleted;
        }
    }

    public function toDto(): DashboardCategoryDto
    {
        return new DashboardCategoryDto(
            $this->id,
            $this->name,
            $this->goals,
            $this->goalsCompleted,
            $this->activities,
        );
    }
}
