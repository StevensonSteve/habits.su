<?php

declare(strict_types=1);

namespace App\Dto\Dashboard;

use DateTimeImmutable;

final readonly class PeriodRange
{
    public function __construct(
        public DateTimeImmutable $from,
        public DateTimeImmutable $toExclusive,
        public ?int $daysLeft,
        public string $dateLabel,
    ) {}
}
