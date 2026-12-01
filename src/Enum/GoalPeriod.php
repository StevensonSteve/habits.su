<?php

declare(strict_types=1);

namespace App\Enum;

use App\Entity\Goal;

enum GoalPeriod: int
{
    case DAY = 1;
    case WEEK = 2;
    case MONTH = 3;
    case YEAR = 4;

    public function label(): string
    {
        return match ($this) {
            self::DAY => 'день',
            self::WEEK => 'неделя',
            self::MONTH => 'месяц',
            self::YEAR => 'год',
        };
    }
}
