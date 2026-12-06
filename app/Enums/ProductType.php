<?php

declare(strict_types=1);

namespace App\Enums;

enum ProductType: string
{
    case Course = 'course';
    case Download = 'download';
}
