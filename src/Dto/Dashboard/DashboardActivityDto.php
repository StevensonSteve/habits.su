<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

use App\Enum\DashboardProgressStatus;

final readonly class DashboardActivityDto
{
    public function __construct(
        public int $id,
        public string $name,
        public string $unitLabel,
        public string $countLabel,
        public string $goalLabel,
        public int $percent,
        public DashboardProgressStatus $status,
        public int $strike,
        public ?string $remainingLabel,
        public ?string $paceLabel,
    ) {}

    public function isComplete(): bool
    {
        return $this->status === DashboardProgressStatus::Ok;
    }
}
