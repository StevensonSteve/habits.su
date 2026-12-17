<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\DashboardActivityGoalRowDto;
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
            INNER JOIN categories AS c ON a.category_id = c.id
            INNER JOIN goals AS g ON g.activity_id = a.id
            WHERE a.category_id = :categoryId
            AND g.period = :goalPeriod'; 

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
        $sql = 'SELECT a.id, a.name, a.unit, c.id AS category_id, c.name AS category_name, g.value AS goal
            FROM activities AS a
            INNER JOIN categories AS c ON c.id = a.category_id
            INNER JOIN goals AS g ON g.activity_id = a.id
            LEFT JOIN records AS r ON r.activity_id = a.id
            WHERE c.user_id = :userId
                AND g.period = :goalPeriod
                AND g.value > 0
            GROUP BY a.id, a.name, a.unit, c.id, c.name, g.value
            ORDER BY MAX(r.created_at) DESC NULLS LAST, c.id ASC, a.id ASC';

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
        $sql = 'SELECT a.name, a.unit, a.id, SUM(r.amount) AS sum 
                FROM activities AS a
                INNER JOIN records AS r ON a.id = r.activity_id
                INNER JOIN categories AS c ON c.id = a.category_id
                WHERE c.user_id = :userId AND r.created_at >= :dateFrom AND r.created_at <= :dateTo
                GROUP BY a.name, a.unit, a.id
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
