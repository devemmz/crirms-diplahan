<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'fetus_sex',
    'delivery_date',
    'delivery_time',
    'delivery_place',
    'type_of_delivery',
    'birth_order',
    'gestational_age_weeks',
    'fetus_weight_grams',
    'length_of_fetus_cm',
    'when_fetus_died',
    'delivery_method',
    'attendant_name',
    'attendant_title',
    'mother_age_at_delivery',
    'total_children_born_alive',
    'children_still_living',
    'children_born_dead',
    'immediate_cause',
    'maternal_condition',
    'underlying_cause',
    'certifying_officer_name',
    'certifying_officer_title',
    'original_remarks',
])]
class FetalDeathRecord extends Model
{
    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'gestational_age_weeks' => 'integer',
            'fetus_weight_grams' => 'integer',
            'length_of_fetus_cm' => 'decimal:2',
            'mother_age_at_delivery' => 'integer',
            'total_children_born_alive' => 'integer',
            'children_still_living' => 'integer',
            'children_born_dead' => 'integer',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }
}
