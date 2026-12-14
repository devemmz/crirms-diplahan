<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\RegistryBook;
use App\Models\RegistryNumberCounter;
use App\Models\RegistryRecord;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistryNumberService
{
    public function __construct(public AuditTrailService $auditTrail) {}

    /**
     * Resolve or generate a concurrency-safe registry number inside a transaction.
     */
    public function resolveNumber(
        RegistryBook $book,
        User $actor,
        ?string $requestedNumber = null,
        ?string $overrideReason = null,
        ?RegistryRecord $existingRecord = null,
    ): string {
        $trimmedRequested = $requestedNumber !== null ? trim($requestedNumber) : '';

        if ($existingRecord !== null && $existingRecord->status === RecordStatus::Verified) {
            if ($trimmedRequested !== '' && $trimmedRequested !== $existingRecord->registry_number) {
                throw ValidationException::withMessages([
                    'registry_number' => 'Registry number cannot be altered once a record is verified.',
                ]);
            }

            return $existingRecord->registry_number;
        }

        if ($trimmedRequested === '') {
            if ($existingRecord !== null && $existingRecord->registry_book_id === $book->id) {
                return $existingRecord->registry_number;
            }

            return $this->issueNextSequenceNumber($book);
        }

        if ($existingRecord !== null && $trimmedRequested === $existingRecord->registry_number && $existingRecord->registry_book_id === $book->id) {
            return $existingRecord->registry_number;
        }

        if (! $actor->hasPermission('records.override_number')) {
            throw new AuthorizationException('You do not have permission to manually set or override registry numbers.');
        }

        $duplicateExists = RegistryRecord::query()
            ->where('registry_book_id', $book->id)
            ->where('registry_number', $trimmedRequested)
            ->when($existingRecord !== null, fn ($q) => $q->where('id', '!=', $existingRecord->id))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'registry_number' => "Registry number \"{$trimmedRequested}\" already exists in {$book->displayLabel()}.",
            ]);
        }

        if ($existingRecord !== null && ($overrideReason === null || trim($overrideReason) === '')) {
            throw ValidationException::withMessages([
                'override_reason' => 'A reason is required when overriding an existing registry number.',
            ]);
        }

        return $trimmedRequested;
    }

    /**
     * Issue the next sequential registry number using row locking.
     */
    protected function issueNextSequenceNumber(RegistryBook $book): string
    {
        return DB::transaction(function () use ($book): string {
            $counter = RegistryNumberCounter::query()
                ->where('registry_book_id', $book->id)
                ->lockForUpdate()
                ->first();

            if ($counter === null) {
                $counter = RegistryNumberCounter::query()->create([
                    'registry_book_id' => $book->id,
                    'last_number' => 0,
                ]);
                $counter = RegistryNumberCounter::query()
                    ->whereKey($counter->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $book->loadMissing('recordType');
            $prefix = $book->recordType?->number_prefix ?: 'REG';
            $padding = max(4, (int) SystemSetting::getValue('registry.number_padding', '6'));

            do {
                $next = $counter->last_number + 1;
                $counter->update(['last_number' => $next]);
                $candidate = sprintf('%s-%d-%0'.$padding.'d', $prefix, $book->registry_year, $next);

                $alreadyUsed = RegistryRecord::query()
                    ->where('registry_book_id', $book->id)
                    ->where('registry_number', $candidate)
                    ->exists();
            } while ($alreadyUsed);

            return $candidate;
        });
    }

    /**
     * Record an audit trail entry when a registry number is manually set or overridden.
     */
    public function logManualOverride(
        RegistryRecord $record,
        User $actor,
        ?string $previousNumber,
        string $newNumber,
        ?string $reason,
    ): void {
        if ($previousNumber === $newNumber) {
            return;
        }

        $this->auditTrail->log(
            module: 'registry_numbering',
            action: $previousNumber === null ? 'MANUAL_NUMBER_ASSIGNED' : 'REGISTRY_NUMBER_OVERRIDDEN',
            record: $record,
            oldValues: ['registry_number' => $previousNumber],
            newValues: ['registry_number' => $newNumber],
            reason: $reason ?: 'Manual registry number entry',
            user: $actor,
        );
    }
}
