<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Bundle\SecurityBundle\Security;

final class CategoryService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
    ) {}

    public function create(string $name): void
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new LogicException('Authenticated user must be an App\Entity\User instance.');
        }

        $category = new Category();
        $category->setName($name);
        $category->setUser($user);

        $this->entityManager->persist($category);
        $this->entityManager->flush();
    }

    public function update(int $id, string $name): void
    {
        $sql = "UPDATE categories SET name = :name, updated_at = :updatedAt WHERE id = :id";

        $this->entityManager->getConnection()->executeQuery($sql, [
            'name' => $name,
            'id' => $id,
            'updatedAt' => new DateTimeImmutable()->format("Y-m-d H:i:s"),
        ]);
    }

    public function delete(int $id): void
    {
        $sql = 'DELETE FROM categories WHERE id = :id';

        $this->entityManager->getConnection()->executeQuery($sql, [
            'id' => $id,
        ]);
    }
}
