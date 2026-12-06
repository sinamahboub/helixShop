<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryStatus: string
{
    case Reserved = 'reserved';
    case Committed = 'committed';
    case Released = 'released';
}
