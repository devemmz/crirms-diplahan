<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\RecordTypeCode;
use App\Models\FetalDeathRecord;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FetalDeathRegistrationService
{
    public function __construct(
        public RegistryNumberService $numberService,
        public ParticipantSyncService $participantSync,
        public AuditTrailService $auditTrail,
        public VerificationService $verificationService,
    ) {}

    /**
     * Create a new Fetal Death registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        $record = DB::transaction(function () use ($data, $actor): RegistryRecord {
            $recordType = RecordType::query()->where('code', RecordTypeCode::FetalDeath->value)->firstOrFail();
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

            $this->syncParticipants($record, $data);

            FetalDeathRecord::query()->create($this->fetalAttributes($record, $data));

            $this->auditTrail->log(
                module: 'fetal_death_registration',
                action: 'FETAL_DEATH_RECORD_CREATED',
                record: $record,
                newValues: ['registry_number' => $record->registry_number],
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
     * Update an existing DRAFT Fetal Death registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(RegistryRecord $record, array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        if (! $record->isEditableDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Only draft fetal death records can be edited.',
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

            $record->participants()->delete();
            $this->syncParticipants($record, $data);

            $record->fetalDeathRecord()->updateOrCreate(
                ['registry_record_id' => $record->id],
                $this->fetalAttributes($record, $data)
            );

            $this->auditTrail->log(
                module: 'fetal_death_registration',
                action: 'FETAL_DEATH_RECORD_UPDATED',
                record: $record,
                newValues: ['registry_number' => $record->registry_number],
                user: $actor,
            );
        });

        if ($verifyImmediately) {
            return $this->verificationService->verify($record->refresh(), $actor);
        }

        return $record->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function syncParticipants(RegistryRecord $record, array $data): void
    {
        $this->participantSync->createParticipant($record, 'MOTHER', [
            'person_id' => $data['mother_person_id'] ?? null,
            'first_name' => $data['mother_first_name'] ?? null,
            'middle_name' => $data['mother_middle_name'] ?? null,
            'last_name' => $data['mother_last_name'] ?? null,
            'age' => $data['mother_age_at_delivery'] ?? null,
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

        if (! empty($data['informant_name'])) {
            $this->participantSync->createParticipant($record, 'INFORMANT', [
                'recorded_full_name' => $data['informant_name'],
                'residence' => $data['informant_residence'] ?? null,
                'title' => $data['informant_relationship'] ?? null,
            ], 1, false);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fetalAttributes(RegistryRecord $record, array $data): array
    {
        return [
            'registry_record_id' => $record->id,
            'fetus_sex' => $data['fetus_sex'] ?? null,
            'delivery_date' => $data['delivery_date'] ?? null,
            'delivery_time' => $data['delivery_time'] ?? null,
            'delivery_place' => $data['delivery_place'] ?? null,
            'type_of_delivery' => $data['type_of_delivery'] ?? null,
            'birth_order' => $data['birth_order'] ?? null,
            'gestational_age_weeks' => $data['gestational_age_weeks'] ?? null,
            'fetus_weight_grams' => $data['fetus_weight_grams'] ?? null,
            'length_of_fetus_cm' => $data['length_of_fetus_cm'] ?? null,
            'when_fetus_died' => $data['when_fetus_died'] ?? null,
            'delivery_method' => $data['delivery_method'] ?? null,
            'attendant_name' => $data['attendant_name'] ?? null,
            'attendant_title' => $data['attendant_title'] ?? null,
            'mother_age_at_delivery' => $data['mother_age_at_delivery'] ?? null,
            'total_children_born_alive' => $data['total_children_born_alive'] ?? null,
            'children_still_living' => $data['children_still_living'] ?? null,
            'children_born_dead' => $data['children_born_dead'] ?? null,
            'immediate_cause' => $data['immediate_cause'] ?? null,
            'maternal_condition' => $data['maternal_condition'] ?? null,
            'underlying_cause' => $data['underlying_cause'] ?? null,
            'certifying_officer_name' => $data['certifying_officer_name'] ?? null,
            'certifying_officer_title' => $data['certifying_officer_title'] ?? null,
            'original_remarks' => $data['remarks'] ?? null,
        ];
    }
}
