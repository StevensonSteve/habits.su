<?php

declare(strict_types=1);

namespace App\Enum;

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

    public function shortKey(): string
    {
        return match ($this) {
            self::DAY => 'day',
            self::WEEK => 'week',
            self::MONTH => 'month',
            self::YEAR => 'year',
        };
    }

    public function chipLabel(): string
    {
        return match ($this) {
            self::DAY => 'день',
            self::WEEK => 'нед',
            self::MONTH => 'мес',
            self::YEAR => 'год',
        };
    }

    public static function tryFromShortKey(?string $key): ?self
    {
        if ($key === null || $key === '') {
            return self::DAY;
        }

        return match ($key) {
            'day' => self::DAY,
            'week' => self::WEEK,
            'month' => self::MONTH,
            'year' => self::YEAR,
            default => null,
        };
    }
}
