<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'license_key',
    'license_type',
    'licensed_to',
    'activation_date',
    'expiration_date',
    'activation_status',
    'notes',
])]
class SystemLicense extends Model
{
    protected function casts(): array
    {
        return [
            'activation_date' => 'date',
            'expiration_date' => 'date',
        ];
    }
}
