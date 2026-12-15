<?php

namespace App\Services;

use App\Models\ParticipantRole;
use App\Models\Person;
use App\Models\RecordParticipant;
use App\Models\RegistryRecord;

class ParticipantSyncService
{
    /**
     * Build a clean full name from separate components without splitting existing names.
     *
     * @param  array<string, mixed>  $data
     */
    public function composeFullName(array $data): string
    {
        $explicit = isset($data['recorded_full_name']) ? trim((string) $data['recorded_full_name']) : '';
        if ($explicit !== '') {
            return $explicit;
        }

        return trim(implode(' ', array_filter([
            $data['first_name'] ?? null,
            $data['middle_name'] ?? null,
            $data['last_name'] ?? null,
            $data['extension_name'] ?? null,
        ], fn (mixed $part): bool => is_string($part) && trim($part) !== '')));
    }

    /**
     * Save or link a participant snapshot on a registry record.
     *
     * @param  array<string, mixed>  $data
     */
    public function createParticipant(
        RegistryRecord $record,
        string $roleCode,
        array $data,
        int $sequence = 1,
        bool $createPersonIfMissing = true,
        ?string $birthDate = null,
        ?string $relatedRoleCode = null,
    ): ?RecordParticipant {
        $fullName = $this->composeFullName($data);
        if ($fullName === '') {
            return null;
        }

        $role = ParticipantRole::query()->where('code', $roleCode)->firstOrFail();
        $relatedRoleId = $relatedRoleCode !== null
            ? ParticipantRole::query()->where('code', $relatedRoleCode)->value('id')
            : null;

        $personId = isset($data['person_id']) && $data['person_id'] !== '' ? (int) $data['person_id'] : null;

        if ($personId === null && $createPersonIfMissing && ! empty($data['first_name']) && ! empty($data['last_name'])) {
            $person = Person::query()->create([
                'first_name' => trim((string) $data['first_name']),
                'middle_name' => ! empty($data['middle_name']) ? trim((string) $data['middle_name']) : null,
                'last_name' => trim((string) $data['last_name']),
                'extension_name' => ! empty($data['extension_name']) ? trim((string) $data['extension_name']) : null,
                'sex' => $data['sex'] ?? null,
                'birth_date' => $birthDate,
            ]);
            $personId = $person->id;
        }

        return RecordParticipant::query()->create([
            'registry_record_id' => $record->id,
            'person_id' => $personId,
            'participant_role_id' => $role->id,
            'role_sequence' => $sequence,
            'related_role_id' => $relatedRoleId,
            'recorded_first_name' => $data['first_name'] ?? null,
            'recorded_middle_name' => $data['middle_name'] ?? null,
            'recorded_last_name' => $data['last_name'] ?? null,
            'recorded_extension_name' => $data['extension_name'] ?? null,
            'recorded_full_name' => $fullName,
            'recorded_prn' => ! empty($data['prn']) ? trim((string) $data['prn']) : null,
            'recorded_age' => isset($data['age']) && $data['age'] !== '' ? (string) $data['age'] : null,
            'recorded_sex' => $data['sex'] ?? null,
            'recorded_nationality' => $data['nationality'] ?? null,
            'recorded_religion' => $data['religion'] ?? null,
            'recorded_civil_status' => $data['civil_status'] ?? null,
            'recorded_residence' => $data['residence'] ?? null,
            'recorded_occupation' => $data['occupation'] ?? null,
            'recorded_title' => $data['title'] ?? null,
        ]);
    }
}
