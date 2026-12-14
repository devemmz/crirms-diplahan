<?php

namespace App\Models;

use App\Models\Concerns\IsActiveLookup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'number_prefix', 'is_active'])]
class RecordType extends Model
{
    use IsActiveLookup;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function registryBooks(): HasMany
    {
        return $this->hasMany(RegistryBook::class);
    }

    public function registryRecords(): HasMany
    {
        return $this->hasMany(RegistryRecord::class);
    }

    public function documentTypes(): HasMany
    {
        return $this->hasMany(DocumentType::class);
    }
}
