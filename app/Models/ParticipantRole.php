<?php

namespace App\Models;

use App\Models\Concerns\IsActiveLookup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'is_active'])]
class ParticipantRole extends Model
{
    use IsActiveLookup;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function recordParticipants(): HasMany
    {
        return $this->hasMany(RecordParticipant::class);
    }
}
