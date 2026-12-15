<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\RecordTypeCode;
use App\Models\DeathRecord;
use App\Models\RecordParticipant;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeathRegistrationService
{
    public function __construct(
        public RegistryNumberService $numberService,
        public ParticipantSyncService $participantSync,
        public AuditTrailService $auditTrail,
        public VerificationService $verificationService,
    ) {}

    /**
     * Create a new Death registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        $record = DB::transaction(function () use ($data, $actor): RegistryRecord {
            $recordType = RecordType::query()->where('code', RecordTypeCode::Death->value)->firstOrFail();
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

            $deceased = $this->createParticipants($record, $data);

            DeathRecord::query()->create($this->deathAttributes($record, $deceased?->person_id, $data));

            $this->auditTrail->log(
                module: 'death_registration',
                action: 'DEATH_RECORD_CREATED',
                record: $record,
                newValues: [
                    'registry_number' => $record->registry_number,
                    'deceased_name' => $deceased?->recorded_full_name,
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
     * Update an existing DRAFT Death registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(RegistryRecord $record, array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        if (! $record->isEditableDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Only draft death records can be edited.',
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

            $existingPersonId = $record->deathRecord?->deceased_person_id;
            $record->participants()->delete();

            if (! isset($data['deceased_person_id']) && $existingPersonId !== null) {
                $data['deceased_person_id'] = $existingPersonId;
            }

            $deceased = $this->createParticipants($record, $data);

            $record->deathRecord()->updateOrCreate(
                ['registry_record_id' => $record->id],
                $this->deathAttributes($record, $deceased?->person_id, $data)
            );

            $this->auditTrail->log(
                module: 'death_registration',
                action: 'DEATH_RECORD_UPDATED',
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
    protected function createParticipants(RegistryRecord $record, array $data): ?RecordParticipant
    {
        $deceased = $this->participantSync->createParticipant($record, 'DECEASED', [
            'person_id' => $data['deceased_person_id'] ?? null,
            'first_name' => $data['deceased_first_name'] ?? null,
            'middle_name' => $data['deceased_middle_name'] ?? null,
            'last_name' => $data['deceased_last_name'] ?? null,
            'extension_name' => $data['deceased_extension_name'] ?? null,
            'prn' => $data['deceased_prn'] ?? null,
            'sex' => $data['deceased_sex'] ?? null,
            'age' => $data['age_years'] ?? null,
            'civil_status' => $data['civil_status'] ?? null,
            'nationality' => $data['nationality'] ?? null,
            'residence' => $data['usual_residence'] ?? null,
            'occupation' => $data['usual_occupation'] ?? null,
        ]);

        if (! empty($data['informant_name'])) {
            $this->participantSync->createParticipant($record, 'INFORMANT', [
                'recorded_full_name' => $data['informant_name'],
                'residence' => $data['informant_residence'] ?? null,
                'title' => $data['informant_relationship'] ?? null,
            ], 1, false);
        }

        return $deceased;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function deathAttributes(RegistryRecord $record, ?int $personId, array $data): array
    {
        return [
            'registry_record_id' => $record->id,
            'deceased_person_id' => $personId,
            'death_date' => $data['death_date'] ?? null,
            'death_time' => $data['death_time'] ?? null,
            'death_place' => $data['death_place'] ?? null,
            'age_years' => $data['age_years'] ?? null,
            'age_months' => $data['age_months'] ?? null,
            'age_days' => $data['age_days'] ?? null,
            'age_hours' => $data['age_hours'] ?? null,
            'fetal_death_indicator' => (bool) ($data['fetal_death_indicator'] ?? false),
            'civil_status' => $data['civil_status'] ?? null,
            'nationality' => $data['nationality'] ?? null,
            'usual_residence' => $data['usual_residence'] ?? null,
            'usual_occupation' => $data['usual_occupation'] ?? null,
            'immediate_cause' => $data['immediate_cause'] ?? null,
            'antecedent_cause' => $data['antecedent_cause'] ?? null,
            'underlying_cause' => $data['underlying_cause'] ?? null,
            'other_significant_conditions' => $data['other_significant_conditions'] ?? null,
            'certifying_officer_name' => $data['certifying_officer_name'] ?? null,
            'certifying_officer_title' => $data['certifying_officer_title'] ?? null,
            'certified_at' => $data['certified_at'] ?? null,
            'original_remarks' => $data['remarks'] ?? null,
        ];
    }
}
