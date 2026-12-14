<?php

namespace App\Models;

use App\Models\Concerns\IsActiveLookup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'is_active'])]
class Nationality extends Model
{
    use IsActiveLookup;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
