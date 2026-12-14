<?php

namespace App\Models;

use App\Enums\LocationType;
use App\Models\Concerns\IsActiveLookup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['psgc_code', 'name', 'location_type', 'parent_location_id', 'is_active'])]
class Location extends Model
{
    use IsActiveLookup;

    protected function casts(): array
    {
        return [
            'location_type' => LocationType::class,
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_location_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_location_id');
    }

    public function fullHierarchyLabel(): string
    {
        $parts = [$this->name];
        $current = $this->parent;
        $depth = 0;

        while ($current !== null && $depth < 6) {
            $parts[] = $current->name;
            $current = $current->parent;
            $depth++;
        }

        return implode(', ', $parts);
    }
}
