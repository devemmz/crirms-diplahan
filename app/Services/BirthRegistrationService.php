<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\RecordTypeCode;
use App\Models\BirthRecord;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BirthRegistrationService
{
    public function __construct(
        public RegistryNumberService $numberService,
        public ParticipantSyncService $participantSync,
        public AuditTrailService $auditTrail,
        public VerificationService $verificationService,
    ) {}

    /**
     * Create a new Live Birth registration (draft or save & verify).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        $record = DB::transaction(function () use ($data, $actor): RegistryRecord {
            $recordType = RecordType::query()->where('code', RecordTypeCode::Birth->value)->firstOrFail();
            $book = RegistryBook::query()->findOrFail($data['registry_book_id']);

            $requestedNumber = $data['registry_number'] ?? null;
            $registryNumber = $this->numberService->resolveNumber($book, $actor, $requestedNumber, $data['override_reason'] ?? null);

            $record = RegistryRecord::query()->create([
                'record_type_id' => $recordType->id,
                'registry_book_id' => $book->id,
                'registry_number' => $registryNumber,
                'official_registry_number' => $data['official_registry_number'] ?? null,
                'registration_date' => $data['registration_date'],
                'page_number' => $data['page_number'] ?? null,
                'line_number' => $data['line_number'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'status' => RecordStatus::Draft,
                'created_by' => $actor->id,
            ]);

            if ($requestedNumber !== null && trim((string) $requestedNumber) !== '') {
                $this->numberService->logManualOverride($record, $actor, null, $registryNumber, $data['override_reason'] ?? null);
            }

            $childParticipant = $this->participantSync->createParticipant(
                $record,
                'CHILD',
                [
                    'person_id' => $data['child_person_id'] ?? null,
                    'first_name' => $data['child_first_name'] ?? null,
                    'middle_name' => $data['child_middle_name'] ?? null,
                    'last_name' => $data['child_last_name'] ?? null,
                    'extension_name' => $data['child_extension_name'] ?? null,
                    'prn' => $data['child_prn'] ?? null,
                    'sex' => $data['sex_at_birth'] ?? null,
                ],
                1,
                true,
                $data['birth_date'] ?? null,
            );

            $this->participantSync->createParticipant($record, 'MOTHER', [
                'person_id' => $data['mother_person_id'] ?? null,
                'first_name' => $data['mother_first_name'] ?? null,
                'middle_name' => $data['mother_middle_name'] ?? null,
                'last_name' => $data['mother_last_name'] ?? null,
                'age' => $data['mother_age'] ?? null,
                'sex' => 'Female',
                'nationality' => $data['mother_nationality'] ?? null,
                'religion' => $data['mother_religion'] ?? null,
                'residence' => $data['mother_residence'] ?? null,
                'occupation' => $data['mother_occupation'] ?? null,
            ]);

            $this->participantSync->createParticipant($record, 'FATHER', [
                'person_id' => $data['father_person_id'] ?? null,
                'first_name' => $data['father_first_name'] ?? null,
                'middle_name' => $data['father_middle_name'] ?? null,
                'last_name' => $data['father_last_name'] ?? null,
                'age' => $data['father_age'] ?? null,
                'sex' => 'Male',
                'nationality' => $data['father_nationality'] ?? null,
                'religion' => $data['father_religion'] ?? null,
                'residence' => $data['father_residence'] ?? null,
                'occupation' => $data['father_occupation'] ?? null,
            ]);

            BirthRecord::query()->create([
                'registry_record_id' => $record->id,
                'child_person_id' => $childParticipant?->person_id,
                'sex_at_birth' => $data['sex_at_birth'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'birth_time' => $data['birth_time'] ?? null,
                'birth_place' => $data['birth_place'] ?? null,
                'birth_type' => $data['birth_type'] ?? null,
                'birth_order' => $data['birth_order'] ?? null,
                'weight_grams' => $data['weight_grams'] ?? null,
                'attendant_type' => $data['attendant_type'] ?? null,
                'parents_marriage_date' => $data['parents_marriage_date'] ?? null,
                'parents_marriage_place' => $data['parents_marriage_place'] ?? null,
                'original_remarks' => $data['remarks'] ?? null,
            ]);

            $this->auditTrail->log(
                module: 'birth_registration',
                action: 'BIRTH_RECORD_CREATED',
                record: $record,
                newValues: [
                    'registry_number' => $record->registry_number,
                    'child_name' => $childParticipant?->recorded_full_name,
                    'birth_date' => $data['birth_date'] ?? null,
                ],
                user: $actor,
            );

            return $record;
        });

        if ($verifyImmediately) {
            return $this->verificationService->verify($record, $actor);
        }

        return $record->refresh();
    }

    /**
     * Update an existing DRAFT Live Birth registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(RegistryRecord $record, array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        if (! $record->isEditableDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Verified or locked records cannot be edited through ordinary registration forms.',
            ]);
        }

        DB::transaction(function () use ($record, $data, $actor): void {
            $book = RegistryBook::query()->findOrFail($data['registry_book_id']);
            $previousNumber = $record->registry_number;
            $requestedNumber = $data['registry_number'] ?? null;

            $registryNumber = $this->numberService->resolveNumber(
                $book,
                $actor,
                $requestedNumber,
                $data['override_reason'] ?? null,
                $record,
            );

            $record->update([
                'registry_book_id' => $book->id,
                'registry_number' => $registryNumber,
                'official_registry_number' => $data['official_registry_number'] ?? null,
                'registration_date' => $data['registration_date'],
                'page_number' => $data['page_number'] ?? null,
                'line_number' => $data['line_number'] ?? null,
                'remarks' => $data['remarks'] ?? null,
            ]);

            if ($previousNumber !== $registryNumber) {
                $this->numberService->logManualOverride($record, $actor, $previousNumber, $registryNumber, $data['override_reason'] ?? null);
            }

            $existingChildPersonId = $record->birthRecord?->child_person_id;
            $existingMotherPersonId = $record->participantByRole('MOTHER')?->person_id;
            $existingFatherPersonId = $record->participantByRole('FATHER')?->person_id;

            $record->participants()->delete();

            $childParticipant = $this->participantSync->createParticipant(
                $record,
                'CHILD',
                [
                    'person_id' => $data['child_person_id'] ?? $existingChildPersonId,
                    'first_name' => $data['child_first_name'] ?? null,
                    'middle_name' => $data['child_middle_name'] ?? null,
                    'last_name' => $data['child_last_name'] ?? null,
                    'extension_name' => $data['child_extension_name'] ?? null,
                    'prn' => $data['child_prn'] ?? null,
                    'sex' => $data['sex_at_birth'] ?? null,
                ],
                1,
                true,
                $data['birth_date'] ?? null,
            );

            $this->participantSync->createParticipant($record, 'MOTHER', [
                'person_id' => $data['mother_person_id'] ?? $existingMotherPersonId,
                'first_name' => $data['mother_first_name'] ?? null,
                'middle_name' => $data['mother_middle_name'] ?? null,
                'last_name' => $data['mother_last_name'] ?? null,
                'age' => $data['mother_age'] ?? null,
                'sex' => 'Female',
                'nationality' => $data['mother_nationality'] ?? null,
                'religion' => $data['mother_religion'] ?? null,
                'residence' => $data['mother_residence'] ?? null,
                'occupation' => $data['mother_occupation'] ?? null,
            ]);

            $this->participantSync->createParticipant($record, 'FATHER', [
                'person_id' => $data['father_person_id'] ?? $existingFatherPersonId,
                'first_name' => $data['father_first_name'] ?? null,
                'middle_name' => $data['father_middle_name'] ?? null,
                'last_name' => $data['father_last_name'] ?? null,
                'age' => $data['father_age'] ?? null,
                'sex' => 'Male',
                'nationality' => $data['father_nationality'] ?? null,
                'religion' => $data['father_religion'] ?? null,
                'residence' => $data['father_residence'] ?? null,
                'occupation' => $data['father_occupation'] ?? null,
            ]);

            $record->birthRecord()->updateOrCreate(
                ['registry_record_id' => $record->id],
                [
                    'child_person_id' => $childParticipant?->person_id,
                    'sex_at_birth' => $data['sex_at_birth'] ?? null,
                    'birth_date' => $data['birth_date'] ?? null,
                    'birth_time' => $data['birth_time'] ?? null,
                    'birth_place' => $data['birth_place'] ?? null,
                    'birth_type' => $data['birth_type'] ?? null,
                    'birth_order' => $data['birth_order'] ?? null,
                    'weight_grams' => $data['weight_grams'] ?? null,
                    'attendant_type' => $data['attendant_type'] ?? null,
                    'parents_marriage_date' => $data['parents_marriage_date'] ?? null,
                    'parents_marriage_place' => $data['parents_marriage_place'] ?? null,
                    'original_remarks' => $data['remarks'] ?? null,
                ]
            );

            $this->auditTrail->log(
                module: 'birth_registration',
                action: 'BIRTH_RECORD_UPDATED',
                record: $record,
                newValues: [
                    'registry_number' => $record->registry_number,
                    'child_name' => $childParticipant?->recorded_full_name,
                ],
                user: $actor,
            );
        });

        if ($verifyImmediately) {
            return $this->verificationService->verify($record->refresh(), $actor);
        }

        return $record->refresh();
    }
}
