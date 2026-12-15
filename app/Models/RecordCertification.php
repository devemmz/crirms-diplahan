<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'registry_record_id',
    'form_code',
    'issued_to',
    'issuance_date',
    'amount_paid',
    'or_number',
    'date_paid',
    'signatory_name',
    'signatory_title',
    'verified_by_name',
    'verified_by_title',
    'issued_by',
])]
class RecordCertification extends Model
{
    protected function casts(): array
    {
        return [
            'issuance_date' => 'date',
        ];
    }

    public function registryRecord(): BelongsTo
    {
        return $this->belongsTo(RegistryRecord::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
