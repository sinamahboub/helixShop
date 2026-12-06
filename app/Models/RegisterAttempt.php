<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegisterAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'email',
        'ip',
        'attempts',
        'last_attempt_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'last_attempt_at' => 'datetime',
        ];
    }
}
