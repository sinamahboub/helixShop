<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentRequestStatus: string
{
    case Created = 'created';
    case Requesting = 'requesting';
    case AuthorityReceived = 'authority_received';
    case Rejected = 'rejected';
    case Unknown = 'unknown';
}
