<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'document_type_id',
    'original_filename',
    'stored_filename',
    'storage_path',
    'mime_type',
    'file_size',
    'file_hash',
    'uploaded_by',
    'uploaded_at',
    'status',
    'detached_by',
    'detached_at',
    'detach_reason',
])]
class RecordDocument extends Model
{
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'uploaded_at' => 'datetime',
            'detached_at' => 'datetime',
            'status' => DocumentStatus::class,
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function detacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'detached_by');
    }

    public function formattedSize(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2).' MB';
        }

        return number_format(max(1, (int) ceil($this->file_size / 1024))).' KB';
    }
}
