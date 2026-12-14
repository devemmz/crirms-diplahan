<?php

namespace App\Models;

use App\Enums\RegistryBookStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['record_type_id', 'registry_office_id', 'book_number', 'registry_year', 'description', 'status'])]
class RegistryBook extends Model
{
    protected function casts(): array
    {
        return [
            'registry_year' => 'integer',
            'status' => RegistryBookStatus::class,
        ];
    }

    public function recordType(): BelongsTo
    {
        return $this->belongsTo(RecordType::class);
    }

    public function registryOffice(): BelongsTo
    {
        return $this->belongsTo(RegistryOffice::class);
    }

    public function registryRecords(): HasMany
    {
        return $this->hasMany(RegistryRecord::class);
    }

    public function counter(): HasOne
    {
        return $this->hasOne(RegistryNumberCounter::class);
    }

    public function displayLabel(): string
    {
        return "Book {$this->book_number} ({$this->registry_year})";
    }
}
