<?php

declare(strict_types=1);

namespace App\Enum;

enum DashboardProgressStatus: string
{
    case Ok = 'ok';
    case Progress = 'progress';
    case Empty = 'empty';
}
