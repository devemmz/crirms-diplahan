<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'annotation_type',
    'annotation_text',
    'supporting_reference',
    'annotation_date',
    'created_by',
    'approved_by',
    'approved_at',
])]
class RecordAnnotation extends Model
{
    protected function casts(): array
    {
        return [
            'annotation_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
