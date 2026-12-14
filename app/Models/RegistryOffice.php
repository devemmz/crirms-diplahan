<?php

namespace App\Models;

use App\Models\Concerns\IsActiveLookup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['office_name', 'office_code', 'location_id', 'address', 'contact_information', 'is_active'])]
class RegistryOffice extends Model
{
    use IsActiveLookup;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function registryBooks(): HasMany
    {
        return $this->hasMany(RegistryBook::class);
    }
}
