<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait IsActiveLookup
{
    /**
     * Scope query to only active records.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
