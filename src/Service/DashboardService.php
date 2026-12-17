<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\DashboardActivityDto;
use App\Dto\DashboardActivityGoalRowDto;
use App\Dto\DashboardCategoryBuilder;
use App\Dto\DashboardCategoryDto;
use App\Dto\DashboardSummaryDto;
use App\Dto\DashboardViewDto;
use App\Dto\PeriodRange;
use App\Dto\Progress;
use App\Entity\User;
use App\Enum\GoalPeriod;
use App\Repository\ActivityRepository;
use App\Repository\RecordRepository;

final class DashboardService
{
    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly RecordRepository $recordRepository,
        private readonly StrikeService $strikeService,
        private readonly PeriodRangeFactory $periodRangeFactory,
    ) {}

    public function getDashboard(User $user, GoalPeriod $period): DashboardViewDto
    {
        $range = $this->periodRangeFactory->create($period);
        $rows = $this->activityRepository->getUserActivitiesWithGoalForPeriod(
            (int) $user->getId(),
            $period->value,
        );
        $sums = $this->recordRepository->getRecordSumByRange(
            (int) $user->getId(),
            $range->from,
            $range->toExclusive,
        );
        $strikesByCategory = $period === GoalPeriod::DAY
            ? $this->loadStrikes($rows)
            : [];

        /** @var array<int, DashboardCategoryBuilder> $categories */
        $categories = [];
        $goals = 0;
        $completed = 0;

        foreach ($rows as $row) {
            $categories[$row->categoryId] ??= new DashboardCategoryBuilder(
                $row->categoryId,
                $row->categoryName,
            );

            $activity = $this->buildActivity(
                $row,
                (float) ($sums[$row->id] ?? 0),
                (int) ($strikesByCategory[$row->categoryId][$row->id] ?? 0),
                $period,
                $range,
            );
            $categories[$row->categoryId]->add($activity);
            ++$goals;
            if ($activity->isComplete()) {
                ++$completed;
            }
        }

        return new DashboardViewDto(
            period: $period,
            dateLabel: $range->dateLabel,
            summaryLabel: $period === GoalPeriod::DAY
                ? sprintf('%d из %d дневных', $completed, $goals)
                : sprintf('%d из %d', $completed, $goals),
            summary: new DashboardSummaryDto(
                goals: $goals,
                goalsCompleted: $completed,
                percent: $goals > 0 ? (int) round(($completed / $goals) * 100) : 0,
                daysLeft: $period === GoalPeriod::DAY ? null : $range->daysLeft,
            ),
            categories: array_map(
                static fn (DashboardCategoryBuilder $builder): DashboardCategoryDto => $builder->toDto(),
                array_values($categories),
            ),
        );
    }

    /**
     * @param list<DashboardActivityGoalRowDto> $rows
     * @return array<int, array<int|string, int>>
     */
    private function loadStrikes(array $rows): array
    {
        $byCategory = [];
        foreach ($rows as $row) {
            $byCategory[$row->categoryId] ??= $this->strikeService->getStrikes($row->categoryId);
        }

        return $byCategory;
    }

    private function buildActivity(
        DashboardActivityGoalRowDto $row,
        float $count,
        int $strike,
        GoalPeriod $period,
        PeriodRange $range,
    ): DashboardActivityDto {
        $progress = new Progress($count, $row->goal);
        $showPace = $period !== GoalPeriod::DAY;
        $pace = $showPace && $range->daysLeft !== null
            ? $progress->pacePerDay($range->daysLeft)
            : null;

        return new DashboardActivityDto(
            id: $row->id,
            name: $row->name,
            unitLabel: $row->unit->label(),
            countLabel: $row->unit->format($progress->count),
            goalLabel: $row->unit->format($progress->goal),
            percent: $progress->percent(),
            status: $progress->status(),
            strike: $period === GoalPeriod::DAY ? $strike : 0,
            remainingLabel: $pace !== null ? $row->unit->format($progress->remaining()) : null,
            paceLabel: $pace !== null ? $row->unit->format($pace) : null,
        );
    }
}
