<?php

declare(strict_types=1);

namespace App\Service\Dashboard;

use App\Dto\Dashboard\PeriodRange;
use App\Enum\GoalPeriod;
use DateTimeImmutable;

final class PeriodRangeFactory
{
    private const MONTHS_SHORT = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр',
        5 => 'май', 6 => 'июн', 7 => 'июл', 8 => 'авг',
        9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];

    private const MONTHS_FULL = [
        1 => 'январь', 2 => 'февраль', 3 => 'март', 4 => 'апрель',
        5 => 'май', 6 => 'июнь', 7 => 'июль', 8 => 'август',
        9 => 'сентябрь', 10 => 'октябрь', 11 => 'ноябрь', 12 => 'декабрь',
    ];

    public function create(GoalPeriod $period, ?DateTimeImmutable $today = null): PeriodRange
    {
        $today ??= new DateTimeImmutable('today');

        return match ($period) {
            GoalPeriod::DAY => new PeriodRange(
                $today,
                $today->modify('+1 day'),
                null,
                'сегодня · ' . $today->format('j') . ' ' . self::MONTHS_SHORT[(int) $today->format('n')],
            ),
            GoalPeriod::WEEK => $this->week($today),
            GoalPeriod::MONTH => $this->month($today),
            GoalPeriod::YEAR => $this->year($today),
        };
    }

    private function week(DateTimeImmutable $today): PeriodRange
    {
        $from = $today->modify('-' . ((int) $today->format('N') - 1) . ' day');
        $toExclusive = $from->modify('+7 day');
        $end = $toExclusive->modify('-1 day');

        return new PeriodRange(
            $from,
            $toExclusive,
            max(1, (int) $today->diff($toExclusive)->days),
            sprintf(
                'неделя · %d–%d %s',
                (int) $from->format('j'),
                (int) $end->format('j'),
                self::MONTHS_SHORT[(int) $from->format('n')],
            ),
        );
    }

    private function month(DateTimeImmutable $today): PeriodRange
    {
        $from = $today->modify('first day of this month');
        $toExclusive = $from->modify('+1 month');
        $daysInMonth = (int) $from->format('t');
        $dayOfMonth = (int) $today->format('j');

        return new PeriodRange(
            $from,
            $toExclusive,
            max(1, $daysInMonth - $dayOfMonth + 1),
            sprintf(
                '%s · %d/%d дн',
                self::MONTHS_FULL[(int) $today->format('n')],
                $dayOfMonth,
                $daysInMonth,
            ),
        );
    }

    private function year(DateTimeImmutable $today): PeriodRange
    {
        $from = new DateTimeImmutable($today->format('Y-01-01'));
        $toExclusive = $from->modify('+1 year');

        return new PeriodRange(
            $from,
            $toExclusive,
            max(1, (int) $today->diff($toExclusive)->days),
            'год · ' . $today->format('Y'),
        );
    }
}
