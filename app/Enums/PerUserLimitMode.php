<?php

declare(strict_types=1);

namespace App\Enums;

enum PerUserLimitMode: string
{
    case None = 'none';
    case Once = 'once';
    case Limit = 'limit';
}
