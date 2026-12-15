<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Enums\RecordTypeCode;
use App\Models\MarriageConsent;
use App\Models\MarriageRecord;
use App\Models\RecordType;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarriageRegistrationService
{
    public function __construct(
        public RegistryNumberService $numberService,
        public ParticipantSyncService $participantSync,
        public AuditTrailService $auditTrail,
        public VerificationService $verificationService,
    ) {}

    /**
     * Create a new Marriage registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        $record = DB::transaction(function () use ($data, $actor): RegistryRecord {
            $recordType = RecordType::query()->where('code', RecordTypeCode::Marriage->value)->firstOrFail();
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

            $marriage = MarriageRecord::query()->create([
                'registry_record_id' => $record->id,
                'marriage_date' => $data['marriage_date'] ?? null,
                'marriage_place' => $data['marriage_place'] ?? null,
                'marriage_license_number' => $data['marriage_license_number'] ?? null,
                'marriage_license_date' => $data['marriage_license_date'] ?? null,
                'marriage_license_place' => $data['marriage_license_place'] ?? null,
                'certificate_filed_date' => $data['certificate_filed_date'] ?? null,
                'certificate_filed_office' => $data['certificate_filed_office'] ?? null,
                'solemnizing_officer_name' => $data['solemnizing_officer_name'] ?? null,
                'solemnizing_officer_title' => $data['solemnizing_officer_title'] ?? null,
                'original_remarks' => $data['remarks'] ?? null,
            ]);

            $this->syncParticipantsAndConsents($record, $marriage, $data);

            $this->auditTrail->log(
                module: 'marriage_registration',
                action: 'MARRIAGE_RECORD_CREATED',
                record: $record,
                newValues: [
                    'registry_number' => $record->registry_number,
                    'marriage_date' => $data['marriage_date'] ?? null,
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
     * Update an existing DRAFT Marriage registration.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(RegistryRecord $record, array $data, User $actor, bool $verifyImmediately = false): RegistryRecord
    {
        if (! $record->isEditableDraft()) {
            throw ValidationException::withMessages([
                'status' => 'Only draft marriage records can be edited.',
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

            $marriage = $record->marriageRecord()->updateOrCreate(
                ['registry_record_id' => $record->id],
                [
                    'marriage_date' => $data['marriage_date'] ?? null,
                    'marriage_place' => $data['marriage_place'] ?? null,
                    'marriage_license_number' => $data['marriage_license_number'] ?? null,
                    'marriage_license_date' => $data['marriage_license_date'] ?? null,
                    'marriage_license_place' => $data['marriage_license_place'] ?? null,
                    'certificate_filed_date' => $data['certificate_filed_date'] ?? null,
                    'certificate_filed_office' => $data['certificate_filed_office'] ?? null,
                    'solemnizing_officer_name' => $data['solemnizing_officer_name'] ?? null,
                    'solemnizing_officer_title' => $data['solemnizing_officer_title'] ?? null,
                    'original_remarks' => $data['remarks'] ?? null,
                ]
            );

            $record->participants()->delete();
            $marriage->consents()->delete();

            $this->syncParticipantsAndConsents($record, $marriage, $data);

            $this->auditTrail->log(
                module: 'marriage_registration',
                action: 'MARRIAGE_RECORD_UPDATED',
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
     * Persist groom, bride, solemnizing officer, witnesses, and consent providers.
     *
     * @param  array<string, mixed>  $data
     */
    protected function syncParticipantsAndConsents(RegistryRecord $record, MarriageRecord $marriage, array $data): void
    {
        $this->participantSync->createParticipant($record, 'GROOM', [
            'person_id' => $data['groom_person_id'] ?? null,
            'first_name' => $data['groom_first_name'] ?? null,
            'middle_name' => $data['groom_middle_name'] ?? null,
            'last_name' => $data['groom_last_name'] ?? null,
            'prn' => $data['groom_prn'] ?? null,
            'age' => $data['groom_age'] ?? null,
            'sex' => 'Male',
            'nationality' => $data['groom_nationality'] ?? null,
            'religion' => $data['groom_religion'] ?? null,
            'civil_status' => $data['groom_civil_status'] ?? null,
            'residence' => $data['groom_residence'] ?? null,
            'occupation' => $data['groom_occupation'] ?? null,
        ]);

        $this->participantSync->createParticipant($record, 'BRIDE', [
            'person_id' => $data['bride_person_id'] ?? null,
            'first_name' => $data['bride_first_name'] ?? null,
            'middle_name' => $data['bride_middle_name'] ?? null,
            'last_name' => $data['bride_last_name'] ?? null,
            'prn' => $data['bride_prn'] ?? null,
            'age' => $data['bride_age'] ?? null,
            'sex' => 'Female',
            'nationality' => $data['bride_nationality'] ?? null,
            'religion' => $data['bride_religion'] ?? null,
            'civil_status' => $data['bride_civil_status'] ?? null,
            'residence' => $data['bride_residence'] ?? null,
            'occupation' => $data['bride_occupation'] ?? null,
        ]);

        foreach ([
            ['field' => 'groom_mother_name', 'role' => 'MOTHER', 'related' => 'GROOM', 'seq' => 1],
            ['field' => 'groom_father_name', 'role' => 'FATHER', 'related' => 'GROOM', 'seq' => 1],
            ['field' => 'bride_mother_name', 'role' => 'MOTHER', 'related' => 'BRIDE', 'seq' => 2],
            ['field' => 'bride_father_name', 'role' => 'FATHER', 'related' => 'BRIDE', 'seq' => 2],
        ] as $parentSpec) {
            if (! empty($data[$parentSpec['field']])) {
                $this->participantSync->createParticipant(
                    $record,
                    $parentSpec['role'],
                    ['recorded_full_name' => $data[$parentSpec['field']]],
                    $parentSpec['seq'],
                    false,
                    null,
                    $parentSpec['related'],
                );
            }
        }

        if (! empty($data['solemnizing_officer_name'])) {
            $this->participantSync->createParticipant($record, 'SOLEMNIZING_OFFICER', [
                'recorded_full_name' => $data['solemnizing_officer_name'],
                'title' => $data['solemnizing_officer_title'] ?? null,
            ], 1, false);
        }

        foreach (['witness_1_name' => 1, 'witness_2_name' => 2] as $field => $seq) {
            if (! empty($data[$field])) {
                $this->participantSync->createParticipant($record, 'WITNESS', [
                    'recorded_full_name' => $data[$field],
                ], $seq, false);
            }
        }

        foreach (['groom' => 'GROOM', 'bride' => 'BRIDE'] as $prefix => $party) {
            $provider = trim((string) ($data["{$prefix}_consent_provider"] ?? ''));
            if ($provider !== '') {
                MarriageConsent::query()->create([
                    'marriage_record_id' => $marriage->id,
                    'party' => $party,
                    'consent_type' => $data["{$prefix}_consent_type"] ?? 'PARENTAL_CONSENT',
                    'provider_name' => $provider,
                    'relationship' => $data["{$prefix}_consent_relationship"] ?? null,
                    'consent_date' => $data["{$prefix}_consent_date"] ?? null,
                ]);
            }
        }
    }
}
