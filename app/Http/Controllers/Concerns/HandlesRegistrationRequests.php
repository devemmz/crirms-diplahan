<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\RecordTypeCode;
use App\Models\RegistryRecord;
use App\Services\DocumentStorageService;
use App\Services\VerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

trait HandlesRegistrationRequests
{
    /**
     * Query paginated registry records for a specific registration type.
     */
    protected function queryTypeRecords(Request $request, RecordTypeCode $typeCode): LengthAwarePaginator
    {
        $search = $request->string('search')->toString();
        $status = $request->string('status')->toString();

        return RegistryRecord::query()
            ->with(['recordType', 'registryBook.registryOffice', 'participants.participantRole', 'creator', 'verifier'])
            ->whereHas('recordType', fn (Builder $q) => $q->where('code', $typeCode->value))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('registry_number', 'like', "%{$search}%")
                        ->orWhere('official_registry_number', 'like', "%{$search}%")
                        ->orWhereHas('participants', fn (Builder $pq) => $pq->where('recorded_full_name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();
    }

    /**
     * Execute save + optional document upload + optional immediate verification atomically.
     */
    protected function saveWithOptionalDocumentsAndVerify(
        Request $request,
        callable $saveRecordCallback,
        DocumentStorageService $documentService,
        VerificationService $verificationService,
    ): RegistryRecord {
        $verifyImmediately = $request->input('submit_action') === 'verify';
        $actor = $request->user();

        if ($verifyImmediately) {
            $this->authorize('records.verify');
        }

        return DB::transaction(function () use ($request, $saveRecordCallback, $documentService, $verificationService, $verifyImmediately, $actor): RegistryRecord {
            /** @var RegistryRecord $record */
            $record = $saveRecordCallback();

            if ($request->hasFile('documents')) {
                $files = $request->file('documents');
                if (is_array($files) && $files !== []) {
                    $documentTypeId = $request->filled('document_type_id') ? (int) $request->input('document_type_id') : null;
                    $documentService->uploadBatch($record, $files, $actor, $documentTypeId);
                }
            }

            if ($verifyImmediately) {
                $record = $verificationService->verify($record->refresh(), $actor);
            }

            return $record->refresh();
        });
    }
}
