<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'person_id',
    'participant_role_id',
    'role_sequence',
    'related_role_id',
    'recorded_first_name',
    'recorded_middle_name',
    'recorded_last_name',
    'recorded_extension_name',
    'recorded_full_name',
    'recorded_prn',
    'recorded_age',
    'recorded_sex',
    'recorded_nationality',
    'recorded_religion',
    'recorded_civil_status',
    'recorded_residence',
    'recorded_occupation',
    'recorded_title',
])]
class RecordParticipant extends Model
{
    protected function casts(): array
    {
        return [
            'role_sequence' => 'integer',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function participantRole(): BelongsTo
    {
        return $this->belongsTo(ParticipantRole::class);
    }

    public function relatedRole(): BelongsTo
    {
        return $this->belongsTo(ParticipantRole::class, 'related_role_id');
    }
}
