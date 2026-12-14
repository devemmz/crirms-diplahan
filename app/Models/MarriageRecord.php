<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'registry_record_id',
    'marriage_date',
    'marriage_place',
    'marriage_license_number',
    'marriage_license_date',
    'marriage_license_place',
    'certificate_filed_date',
    'certificate_filed_office',
    'solemnizing_officer_name',
    'solemnizing_officer_title',
    'original_remarks',
])]
class MarriageRecord extends Model
{
    protected function casts(): array
    {
        return [
            'marriage_date' => 'date',
            'marriage_license_date' => 'date',
            'certificate_filed_date' => 'date',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(MarriageConsent::class);
    }
}
