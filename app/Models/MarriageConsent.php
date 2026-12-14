<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'marriage_record_id',
    'party',
    'consent_type',
    'provider_name',
    'relationship',
    'consent_date',
    'remarks',
])]
class MarriageConsent extends Model
{
    protected function casts(): array
    {
        return [
            'consent_date' => 'date',
        ];
    }

    public function marriageRecord(): BelongsTo
    {
        return $this->belongsTo(MarriageRecord::class);
    }
}
