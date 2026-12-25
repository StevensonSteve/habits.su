<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Record\RecordNotifyDto;
use App\Enum\ActivityUnit;
use App\Enum\GoalPeriod;
use App\Repository\ActivityRepository;
use App\Repository\RecordRepository;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use Symfony\Component\Notifier\Bridge\Telegram\TelegramOptions;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Throwable;

final class RecordCreatedNotifyService
{
    public function __construct(
        private readonly ChatterInterface $chatter,
        private readonly LoggerInterface $logger,
        private readonly ActivityRepository $activityRepository,
        private readonly RecordRepository $recordRepository,
        private readonly GoalService $goalService,
    ) {}

    public function notify(RecordNotifyDto $dto): void
    {
        $this->send(
            $dto->userName,
            $dto->activityName,
            $dto->amount,
            $dto->unit,
            $dto->description,
            deleted: false,
        );
    }

    public function notifyDeleted(RecordNotifyDto $dto): void
    {
        $this->send(
            $dto->userName,
            $dto->activityName,
            $dto->amount,
            $dto->unit,
            $dto->description,
            deleted: true,
        );
    }

    public function notifyCategoryDayComplete(RecordNotifyDto $dto): void
    {
        try {
            if ($dto->activityId <= 0 || $dto->createdAt === '') {
                return;
            }

            $recordDay = (new DateTimeImmutable($dto->createdAt))->format('Y-m-d');
            if ($recordDay !== (new DateTimeImmutable('today'))->format('Y-m-d')) {
                return;
            }

            $activity = $this->activityRepository->getActivityById($dto->activityId);
            $category = $activity->getCategory();
            $progress = $this->categoryDayProgress(
                (int) $category->getId(),
                (int) $category->getUser()->getId(),
            );

            if ($progress['goals'] <= 0 || $progress['completed'] < $progress['goals']) {
                return;
            }

            $before = $this->categoryDayProgress(
                (int) $category->getId(),
                (int) $category->getUser()->getId(),
                $dto->activityId,
                $dto->amount,
            );

            if ($before['completed'] >= $before['goals']) {
                return;
            }

            $categoryName = $dto->categoryName !== '' ? $dto->categoryName : $category->getName();
            $message = sprintf(
                "🎉 <b>%s выполнил(а) все цели на день в категории %s!</b>",
                htmlspecialchars($dto->userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars($categoryName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            );

            $this->sendChat($message);
        } catch (Throwable $exception) {
            $this->logger->warning('Record telegram notify failed', [
                'exception' => $exception,
            ]);
        }
    }

    /**
     * @return array{goals: int, completed: int}
     */
    private function categoryDayProgress(
        int $categoryId,
        int $userId,
        int $excludeActivityId = 0,
        float $excludeAmount = 0.0,
    ): array {
        $activities = $this->activityRepository->getLatestReportedActivitiesByCategoryId($categoryId);
        $goals = $this->goalService->getGoalsByCategoryId($categoryId);
        $counts = $this->recordRepository->getRecordSumFromToday($userId);

        $goalsByActivity = [];
        foreach ($goals as $goal) {
            $goalsByActivity[(int) $goal['activity_id']][(int) $goal['period']] = (float) $goal['value'];
        }

        $total = 0;
        $completed = 0;

        foreach ($activities as $activity) {
            $activityId = (int) $activity['id'];
            $dayGoal = $goalsByActivity[$activityId][GoalPeriod::DAY->value] ?? 0.0;
            if ($dayGoal <= 0) {
                continue;
            }

            ++$total;
            $count = (float) ($counts[$activityId] ?? 0);
            if ($activityId === $excludeActivityId) {
                $count -= $excludeAmount;
            }

            if ($count >= $dayGoal) {
                ++$completed;
            }
        }

        return [
            'goals' => $total,
            'completed' => $completed,
        ];
    }

    private function send(
        string $userName,
        string $activityName,
        float $amount,
        ActivityUnit $unit,
        string $description,
        bool $deleted,
    ): void {
        try {
            $message = sprintf(
                '<b>%s</b>%s · %s · <b>%s</b> %s',
                htmlspecialchars($userName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                $deleted ? ' удалил' : '',
                htmlspecialchars($activityName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars($unit->format($amount), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                htmlspecialchars($unit->label(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            );

            $description = trim($description);
            if ($description !== '') {
                $message .= "\n\n" . htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            $this->sendChat($message);
        } catch (Throwable $exception) {
            $this->logger->warning('Record telegram notify failed', [
                'exception' => $exception,
            ]);
        }
    }

    private function sendChat(string $message): void
    {
        $chatMessage = (new ChatMessage($message))
            ->transport('telegram')
            ->options((new TelegramOptions())->parseMode(TelegramOptions::PARSE_MODE_HTML));

        $this->chatter->send($chatMessage);
    }
}
