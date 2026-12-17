<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\Activity\AtivityUpsertDto;
use App\Enum\ActivityUnit;
use App\Repository\ActivityRepository;
use App\Repository\RecordRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class ActivityService
{
    private const FAST_BUTTON_AMOUNT = 4;

    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly RecordRepository $recordRepository,
        private readonly StrikeService $strikeService,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function create(AtivityUpsertDto $ativityUpsert): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');

            $sql = 'INSERT INTO activities (name, category_id, unit, description_enabled, created_at, updated_at)
                    VALUES (:name, :categoryId, :unit, :isDescriptionEnabled, :createdAt, :updatedAt)
                    RETURNING id';

            $activityId = (int) $connection->fetchOne($sql, [
                'name' => $ativityUpsert->name,
                'categoryId' => $ativityUpsert->categoryId,
                'unit' => $ativityUpsert->unit->value,
                'isDescriptionEnabled' => (int) $ativityUpsert->isDescriptionEnabled,
                'createdAt' => $now,
                'updatedAt' => $now,
            ]);

            $insertGoalSql = 'INSERT INTO goals ("value", period, activity_id, created_at, updated_at) 
                            VALUES (:value, :period, :activityId, :createdAt, :updatedAt)';

            foreach ($ativityUpsert->goals as $period => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $connection->executeStatement($insertGoalSql, [
                    'value' => $value,
                    'period' => (int) $period,
                    'activityId' => $activityId,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }

    public function update(int $id, AtivityUpsertDto $ativityUpsert): void
    {
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            $now = (new DateTimeImmutable())->format('Y-m-d H:i:s');

            $connection->executeStatement(
                'UPDATE activities 
                SET name = :name, unit = :unit, category_id = :categoryId, description_enabled = :isDescriptionEnabled, updated_at = :updatedAt
                WHERE id = :id',
                [
                    'id' => $id,
                    'name' => $ativityUpsert->name,
                    'unit' => $ativityUpsert->unit->value,
                    'categoryId' => $ativityUpsert->categoryId,
                    'isDescriptionEnabled' => (int) $ativityUpsert->isDescriptionEnabled,
                    'updatedAt' => $now,
                ]
            );

            $connection->executeStatement('DELETE FROM goals WHERE activity_id = :activityId', [
                'activityId' => $id,
            ]);

            $insertGoalSql = 'INSERT INTO goals ("value", period, activity_id, created_at, updated_at) 
                            VALUES (:value, :period, :activityId, :createdAt, :updatedAt)';

            foreach ($ativityUpsert->goals as $period => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $connection->executeStatement($insertGoalSql, [
                    'value' => $value,
                    'period' => (int) $period,
                    'activityId' => $id,
                    'createdAt' => $now,
                    'updatedAt' => $now,
                ]);
            }

            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }


    public function delete(int $id): void
    {
        $sql = 'DELETE FROM activities WHERE id = :id';
        $this->entityManager->getConnection()->executeQuery($sql, [
            'id' => $id,
        ]);
    }

    public function getActivitiesWithStats(int $categoryId, UserInterface $user): array
    {
        $activityCount = $this->recordRepository->getRecordSumFromToday($user->getId());
        $activities = $this->activityRepository->getLatestReportedActivitiesByCategoryId($categoryId);
        $strikes = $this->strikeService->getStrikes($categoryId);

        foreach ($activities as $index => $activity) {
            $popularRecords = $this->recordRepository->getPopularRecordsByActivityId($activity['id'], self::FAST_BUTTON_AMOUNT);

            $activities[$index]['strike'] = $strikes[$activity['id']] ?? 0;
            $activities[$index]['count'] = $activityCount[$activity['id']] ?? 0;
            $activities[$index]['popularRecords'] = $popularRecords;
        }

        return $activities;
    }
}
