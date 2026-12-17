<?php

declare(strict_types=1);

namespace App\Service\Dashboard;

use App\Dto\Dashboard\DashboardActivityDto;
use App\Dto\Dashboard\DashboardActivityGoalRowDto;
use App\Dto\Dashboard\DashboardCategoryDto;
use App\Dto\Dashboard\DashboardSummaryDto;
use App\Dto\Dashboard\DashboardViewDto;
use App\Dto\Dashboard\PeriodRange;
use App\Dto\Dashboard\Progress;
use App\Entity\User;
use App\Enum\GoalPeriod;
use App\Repository\ActivityRepository;
use App\Repository\CategoryRepository;
use App\Repository\RecordRepository;
use App\Service\StrikeService;

final class DashboardService
{
    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly RecordRepository $recordRepository,
        private readonly StrikeService $strikeService,
        private readonly PeriodRangeFactory $periodRangeFactory,
    ) {}

    public function getDashboard(User $user, GoalPeriod $period): DashboardViewDto
    {
        $userId = (int) $user->getId();
        $range = $this->periodRangeFactory->create($period);
        $rows = $this->activityRepository->getUserActivitiesWithGoalForPeriod(
            $userId,
            $period->value,
        );
        $sums = $this->recordRepository->getRecordSumByRange(
            $userId,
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

        foreach ($this->categoryRepository->getUserCategoriesSortedByLastRecord($userId) as $categoryRow) {
            $categoryId = (int) $categoryRow['id'];
            if (isset($categories[$categoryId])) {
                continue;
            }

            $categories[$categoryId] = new DashboardCategoryBuilder(
                $categoryId,
                (string) $categoryRow['name'],
            );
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
