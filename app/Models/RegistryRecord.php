<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'record_type_id',
    'registry_book_id',
    'registry_number',
    'official_registry_number',
    'registration_date',
    'page_number',
    'line_number',
    'original_entry_text',
    'remarks',
    'status',
    'void_reason',
    'voided_by',
    'voided_at',
    'created_by',
    'verified_by',
    'verified_at',
])]
class RegistryRecord extends Model
{
    protected function casts(): array
    {
        return [
            'registration_date' => 'date',
            'status' => RecordStatus::class,
            'voided_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function recordType(): BelongsTo
    {
        return $this->belongsTo(RecordType::class);
    }

    public function registryBook(): BelongsTo
    {
        return $this->belongsTo(RegistryBook::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(RecordParticipant::class)->orderBy('role_sequence');
    }

    public function birthRecord(): HasOne
    {
        return $this->hasOne(BirthRecord::class);
    }

    public function marriageRecord(): HasOne
    {
        return $this->hasOne(MarriageRecord::class);
    }

    public function deathRecord(): HasOne
    {
        return $this->hasOne(DeathRecord::class);
    }

    public function fetalDeathRecord(): HasOne
    {
        return $this->hasOne(FetalDeathRecord::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(RecordDocument::class)->latest('uploaded_at');
    }

    public function annotations(): HasMany
    {
        return $this->hasMany(RecordAnnotation::class)->latest('annotation_date');
    }

    public function auditTrails(): HasMany
    {
        return $this->hasMany(AuditTrail::class)->latest('created_at');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(RecordCertification::class)->latest('id');
    }

    public function isEditableDraft(): bool
    {
        return $this->status === RecordStatus::Draft;
    }

    public function isVerified(): bool
    {
        return $this->status === RecordStatus::Verified;
    }

    public function isVoid(): bool
    {
        return $this->status === RecordStatus::Void;
    }

    public function participantByRole(string $roleCode, int $sequence = 1, ?string $relatedRoleCode = null): ?RecordParticipant
    {
        return $this->participants
            ->first(function (RecordParticipant $participant) use ($roleCode, $sequence, $relatedRoleCode): bool {
                $matchesRole = $participant->participantRole?->code === $roleCode
                    && $participant->role_sequence === $sequence;

                if (! $matchesRole) {
                    return false;
                }

                if ($relatedRoleCode !== null) {
                    return $participant->relatedRole?->code === $relatedRoleCode;
                }

                return $participant->related_role_id === null;
            });
    }

    public function primarySubjectLabel(): string
    {
        $roleCode = match ($this->recordType?->code) {
            'BIRTH' => 'CHILD',
            'MARRIAGE' => 'GROOM',
            'DEATH' => 'DECEASED',
            'FETAL_DEATH' => 'MOTHER',
            default => null,
        };

        if ($roleCode === null) {
            return $this->registry_number;
        }

        $primary = $this->participantByRole($roleCode);

        if ($this->recordType?->code === 'MARRIAGE') {
            $bride = $this->participantByRole('BRIDE');
            if ($primary && $bride) {
                return "{$primary->recorded_full_name} & {$bride->recorded_full_name}";
            }
        }

        return $primary?->recorded_full_name ?? $this->registry_number;
    }
}
