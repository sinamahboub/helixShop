<?php

declare(strict_types=1);

namespace App\Enums;

enum ActorType: string
{
    case System = 'system';
    case Admin = 'admin';
    case User = 'user';
}
