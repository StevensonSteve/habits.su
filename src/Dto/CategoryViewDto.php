<?php

declare(strict_types=1);

namespace App\Dto;

class CategoryViewDto
{
    public int $id;
    public string $name;
    public int $userId;
    public int $goals;
    public int $goalsCompleted;
}
