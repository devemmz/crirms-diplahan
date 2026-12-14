<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['registry_book_id', 'last_number'])]
class RegistryNumberCounter extends Model
{
    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }

    public function registryBook(): BelongsTo
    {
        return $this->belongsTo(RegistryBook::class);
    }
}
