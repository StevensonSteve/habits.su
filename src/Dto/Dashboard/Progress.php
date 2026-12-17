<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

use App\Enum\DashboardProgressStatus;

final readonly class Progress
{
    public function __construct(
        public float $count,
        public float $goal,
    ) {}

    public function status(): DashboardProgressStatus
    {
        if ($this->goal > 0 && $this->count >= $this->goal) {
            return DashboardProgressStatus::Ok;
        }
        if ($this->count <= 0) {
            return DashboardProgressStatus::Empty;
        }

        return DashboardProgressStatus::Progress;
    }

    public function percent(): int
    {
        if ($this->goal <= 0) {
            return 0;
        }

        return min(100, (int) round(($this->count / $this->goal) * 100));
    }

    public function remaining(): float
    {
        return max(0.0, $this->goal - $this->count);
    }

    public function isComplete(): bool
    {
        return $this->status() === DashboardProgressStatus::Ok;
    }

    public function pacePerDay(int $daysLeft): ?float
    {
        $remaining = $this->remaining();
        if ($daysLeft <= 0 || $remaining <= 0) {
            return null;
        }

        return $remaining / $daysLeft;
    }
}
