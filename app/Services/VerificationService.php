<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\RecordAnnotation;
use App\Models\RegistryRecord;
use App\Models\Role;
use App\Models\User;
use App\Notifications\RecordSubmittedForReviewNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    public function __construct(public AuditTrailService $auditTrail) {}

    /**
     * Transition a DRAFT record to FOR_REVIEW and notify reviewers.
     */
    public function submitForReview(RegistryRecord $record, User $actor): RegistryRecord
    {
        if ($record->status !== RecordStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Only draft records can be submitted for review.',
            ]);
        }

        $this->assertReadyForVerification($record);

        DB::transaction(function () use ($record, $actor): void {
            $oldStatus = $record->status->value;
            $record->update(['status' => RecordStatus::ForReview]);

            $this->auditTrail->log(
                module: 'verification',
                action: 'SUBMITTED_FOR_REVIEW',
                record: $record,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => RecordStatus::ForReview->value],
                user: $actor,
            );
        });

        $reviewerRoleIds = Role::query()
            ->whereIn('name', ['Administrator', 'Registrar', 'Verifier'])
            ->pluck('id');

        $reviewers = User::query()
            ->whereIn('role_id', $reviewerRoleIds)
            ->where('is_active', true)
            ->where('id', '!=', $actor->id)
            ->get();

        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new RecordSubmittedForReviewNotification($record, $actor));
        }

        return $record->refresh();
    }

    /**
     * Verify a DRAFT or FOR_REVIEW record.
     */
    public function verify(RegistryRecord $record, User $actor): RegistryRecord
    {
        if (! $actor->hasPermission('records.verify')) {
            throw new AuthorizationException('You are not authorized to verify civil registration records.');
        }

        if (! in_array($record->status, [RecordStatus::Draft, RecordStatus::ForReview], true)) {
            throw ValidationException::withMessages([
                'status' => 'Only draft or for-review records can be verified.',
            ]);
        }

        $this->assertReadyForVerification($record);

        DB::transaction(function () use ($record, $actor): void {
            $oldStatus = $record->status->value;

            $record->update([
                'status' => RecordStatus::Verified,
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->auditTrail->log(
                module: 'verification',
                action: 'RECORD_VERIFIED',
                record: $record,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => RecordStatus::Verified->value,
                    'verified_by' => $actor->id,
                ],
                user: $actor,
            );
        });

        return $record->refresh();
    }

    /**
     * Void a record with a mandatory reason.
     */
    public function void(RegistryRecord $record, User $actor, string $reason): RegistryRecord
    {
        if (! $actor->hasPermission('records.void')) {
            throw new AuthorizationException('You are not authorized to void civil registration records.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'void_reason' => 'A reason is required to void a registry record.',
            ]);
        }

        if ($record->status === RecordStatus::Void) {
            throw ValidationException::withMessages([
                'status' => 'This record is already voided.',
            ]);
        }

        DB::transaction(function () use ($record, $actor, $trimmedReason): void {
            $oldStatus = $record->status->value;

            $record->update([
                'status' => RecordStatus::Void,
                'void_reason' => $trimmedReason,
                'voided_by' => $actor->id,
                'voided_at' => now(),
            ]);

            $this->auditTrail->log(
                module: 'verification',
                action: 'RECORD_VOIDED',
                record: $record,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => RecordStatus::Void->value],
                reason: $trimmedReason,
                user: $actor,
            );
        });

        return $record->refresh();
    }

    /**
     * Add a formal annotation/correction note without altering original snapshot data.
     *
     * @param  array<string, mixed>  $data
     */
    public function addAnnotation(RegistryRecord $record, User $actor, array $data): RecordAnnotation
    {
        if (! $actor->hasPermission('records.annotate')) {
            throw new AuthorizationException('You are not authorized to annotate civil registration records.');
        }

        if ($record->status !== RecordStatus::Verified) {
            throw ValidationException::withMessages([
                'annotation' => 'Annotations can only be added to verified records.',
            ]);
        }

        return DB::transaction(function () use ($record, $actor, $data): RecordAnnotation {
            $annotation = RecordAnnotation::query()->create([
                'registry_record_id' => $record->id,
                'annotation_type' => $data['annotation_type'],
                'annotation_text' => $data['annotation_text'],
                'supporting_reference' => $data['supporting_reference'] ?? null,
                'annotation_date' => $data['annotation_date'],
                'created_by' => $actor->id,
                'approved_by' => $actor->hasPermission('records.verify') ? $actor->id : null,
                'approved_at' => $actor->hasPermission('records.verify') ? now() : null,
            ]);

            $this->auditTrail->log(
                module: 'annotations',
                action: 'ANNOTATION_ADDED',
                record: $record,
                newValues: [
                    'annotation_type' => $annotation->annotation_type,
                    'annotation_date' => $annotation->annotation_date->toDateString(),
                    'supporting_reference' => $annotation->supporting_reference,
                ],
                reason: $annotation->annotation_text,
                user: $actor,
            );

            return $annotation;
        });
    }

    /**
     * Validate that a record has required core details before review/verification.
     */
    protected function assertReadyForVerification(RegistryRecord $record): void
    {
        $record->loadMissing(['recordType', 'birthRecord', 'marriageRecord', 'deathRecord', 'fetalDeathRecord', 'participants.participantRole']);

        $typeCode = $record->recordType?->code;
        $errors = [];

        if ($typeCode === 'BIRTH') {
            $birth = $record->birthRecord;
            $child = $record->participantByRole('CHILD');
            $mother = $record->participantByRole('MOTHER');
            if ($birth === null || ! $birth->birth_date || ! $birth->birth_place || ! $birth->sex_at_birth) {
                $errors['birth'] = 'Birth date, sex at birth, and place of birth are required before verification.';
            }
            if (! $child?->recorded_full_name || ! $mother?->recorded_full_name) {
                $errors['participants'] = 'Child and mother information are required before verification.';
            }
        } elseif ($typeCode === 'MARRIAGE') {
            $marriage = $record->marriageRecord;
            $groom = $record->participantByRole('GROOM');
            $bride = $record->participantByRole('BRIDE');
            if ($marriage === null || ! $marriage->marriage_date || ! $marriage->marriage_place) {
                $errors['marriage'] = 'Marriage date and place are required before verification.';
            }
            if (! $groom?->recorded_full_name || ! $bride?->recorded_full_name) {
                $errors['participants'] = 'Both groom and bride information are required before verification.';
            }
        } elseif ($typeCode === 'DEATH') {
            $death = $record->deathRecord;
            $deceased = $record->participantByRole('DECEASED');
            if ($death === null || ! $death->death_date || ! $death->death_place) {
                $errors['death'] = 'Date and place of death are required before verification.';
            }
            if (! $deceased?->recorded_full_name) {
                $errors['participants'] = 'Deceased person information is required before verification.';
            }
        } elseif ($typeCode === 'FETAL_DEATH') {
            $fetal = $record->fetalDeathRecord;
            $mother = $record->participantByRole('MOTHER');
            if ($fetal === null || ! $fetal->delivery_date || ! $fetal->delivery_place) {
                $errors['fetal_death'] = 'Delivery date and place are required before verification.';
            }
            if (! $mother?->recorded_full_name) {
                $errors['participants'] = 'Mother information is required before verification.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
