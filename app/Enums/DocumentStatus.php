<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Active = 'ACTIVE';
    case Detached = 'DETACHED';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Detached => 'Detached',
        };
    }
}
