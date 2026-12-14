<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'child_person_id',
    'sex_at_birth',
    'birth_date',
    'birth_time',
    'birth_place',
    'birth_type',
    'birth_order',
    'weight_grams',
    'attendant_type',
    'parents_marriage_date',
    'parents_marriage_place',
    'original_remarks',
])]
class BirthRecord extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'parents_marriage_date' => 'date',
            'weight_grams' => 'integer',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function childPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'child_person_id');
    }
}
