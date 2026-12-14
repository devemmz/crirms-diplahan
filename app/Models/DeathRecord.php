<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'deceased_person_id',
    'death_date',
    'death_time',
    'death_place',
    'age_years',
    'age_months',
    'age_days',
    'age_hours',
    'fetal_death_indicator',
    'civil_status',
    'nationality',
    'usual_residence',
    'usual_occupation',
    'immediate_cause',
    'antecedent_cause',
    'underlying_cause',
    'other_significant_conditions',
    'certifying_officer_name',
    'certifying_officer_title',
    'certified_at',
    'original_remarks',
])]
class DeathRecord extends Model
{
    protected function casts(): array
    {
        return [
            'death_date' => 'date',
            'certified_at' => 'date',
            'age_years' => 'integer',
            'age_months' => 'integer',
            'age_days' => 'integer',
            'age_hours' => 'integer',
            'fetal_death_indicator' => 'boolean',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function deceasedPerson(): BelongsTo
    {
        return $this->belongsTo(Person::class, 'deceased_person_id');
    }
}
