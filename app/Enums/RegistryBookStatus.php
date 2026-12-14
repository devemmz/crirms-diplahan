<?php

namespace App\Enums;

enum RegistryBookStatus: string
{
    case Open = 'OPEN';
    case Closed = 'CLOSED';
    case Archived = 'ARCHIVED';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
            self::Archived => 'Archived',
        };
    }
}
