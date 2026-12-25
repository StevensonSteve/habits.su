<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\Dashboard\DashboardActivityGoalRowDto;
use App\Entity\Activity;
use App\Entity\Category;
use App\Entity\User;
use App\Enum\ActivityUnit;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */
class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activity::class);
    }

    public function getAllUserActivities(User $user): array
    { 
        return $this->createQueryBuilder('a')
            ->addSelect('c')
            ->innerJoin('a.category', 'c')
            ->andWhere('c.user = :user')
            ->setParameter('user', $user)
            ->orderBy('c.id', 'ASC')
            ->addOrderBy('a.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getActivityById(int $id): Activity
    {
        return $this->getEntityManager()->getRepository(Activity::class)->find($id); 
    }

    public function getActivityGoalsByCategoryId(int $categoryId, int $goalPeriod): array
    {
        $sql = 'SELECT a.id, g.value
            FROM activities AS a
            INNER JOIN goals AS g ON g.id = (
                SELECT g2.id
                FROM goals AS g2
                WHERE g2.activity_id = a.id
                    AND g2.period = :goalPeriod
                ORDER BY g2.value DESC, g2.id DESC
                LIMIT 1
            )
            WHERE a.category_id = :categoryId';

        return $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'categoryId' => $categoryId,
            'goalPeriod' => $goalPeriod,
        ])->fetchAllAssociative();
    }

    /**
     * @return list<DashboardActivityGoalRowDto>
     */
    public function getUserActivitiesWithGoalForPeriod(int $userId, int $goalPeriod): array
    {
        // One row per activity: live goal = max value for the period (duplicates may exist in DB).
        $sql = 'SELECT a.id, a.name, a.unit, c.id AS category_id, c.name AS category_name, g.value AS goal
            FROM activities AS a
            INNER JOIN categories AS c ON c.id = a.category_id
            INNER JOIN goals AS g ON g.id = (
                SELECT g2.id
                FROM goals AS g2
                WHERE g2.activity_id = a.id
                    AND g2.period = :goalPeriod
                    AND g2.value > 0
                ORDER BY g2.value DESC, g2.id DESC
                LIMIT 1
            )
            LEFT JOIN (
                SELECT activity_id, MAX(created_at) AS last_at
                FROM records
                GROUP BY activity_id
            ) AS lr ON lr.activity_id = a.id
            WHERE c.user_id = :userId
            ORDER BY lr.last_at DESC NULLS LAST, c.id ASC, a.id ASC';

        $rows = $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'userId' => $userId,
            'goalPeriod' => $goalPeriod,
        ])->fetchAllAssociative();

        return array_map(
            static fn (array $row): DashboardActivityGoalRowDto => new DashboardActivityGoalRowDto(
                id: (int) $row['id'],
                name: (string) $row['name'],
                unit: ActivityUnit::tryFrom((int) $row['unit']) ?? ActivityUnit::COUNT,
                categoryId: (int) $row['category_id'],
                categoryName: (string) $row['category_name'],
                goal: (float) $row['goal'],
            ),
            $rows,
        );
    }

    public function getLatestReportedActivitiesByCategoryId(int $categoryId): array
    {
        $sql = 'SELECT a.* 
                FROM activities AS a
                LEFT JOIN records AS r ON a.id = r.activity_id
                WHERE a.category_id = :categoryId
                GROUP BY a.id, a.name, a.unit
                ORDER BY MAX(r.created_at) DESC NULLS LAST';

        return $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'categoryId' => $categoryId,
        ])->fetchAllAssociative();
    }

    public function getAmountSums(int $userId, DateTimeImmutable $dateFrom, DateTimeImmutable $dateTo): array|false
    {
        $sql = 'SELECT a.name, a.unit, a.id, a.category_id, SUM(r.amount) AS sum 
                FROM activities AS a
                INNER JOIN records AS r ON a.id = r.activity_id
                INNER JOIN categories AS c ON c.id = a.category_id
                WHERE c.user_id = :userId AND r.created_at >= :dateFrom AND r.created_at <= :dateTo
                GROUP BY a.name, a.unit, a.id, a.category_id
                ORDER BY SUM(r.amount) DESC';

        return $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'userId' => $userId,
            'dateFrom' => $dateFrom->format('Y-m-d 00:00:00'),
            'dateTo' => $dateTo->format('Y-m-d 23:59:59'),
        ])->fetchAllAssociative();
    }

    public function getActivitiesByUserId(int $userId)
    {
        $sql = 'SELECT *
            FROM activities AS a
            INNER JOIN categories AS c ON c.id = a.category_id
            WHERE c.user_id = :userId
            ORDER BY a.name ASC';

        return $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'userId' => $userId,
        ])->fetchAllAssociative();
    }

    public function getActivitiesByCategoryId(int $categoryId)
    {
        $sql = 'SELECT *
            FROM activities AS a
            WHERE a.category_id = :categoryId
            ORDER BY a.name ASC';

        return $this->getEntityManager()->getConnection()->executeQuery($sql, [
            'categoryId' => $categoryId,
        ])->fetchAllAssociative();
    }
}
