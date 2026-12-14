<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['first_name', 'middle_name', 'last_name', 'extension_name', 'sex', 'birth_date'])]
class Person extends Model
{
    protected $table = 'persons';

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function participantAppearances(): HasMany
    {
        return $this->hasMany(RecordParticipant::class);
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
            $this->extension_name,
        ])));
    }
}
