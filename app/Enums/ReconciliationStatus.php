<?php

declare(strict_types=1);

namespace App\Enums;

enum ReconciliationStatus: string
{
    case None = 'none';
    case Required = 'required';
    case Resolved = 'resolved';
}
