<?php

namespace App\Http\Controllers;

use App\Enums\RecordTypeCode;
use App\Http\Controllers\Concerns\HandlesRegistrationRequests;
use App\Http\Requests\StoreMarriageRequest;
use App\Models\RegistryRecord;
use App\Services\DocumentStorageService;
use App\Services\MarriageRegistrationService;
use App\Services\VerificationService;
use App\Support\RegistryFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarriageRegistrationController extends Controller
{
    use HandlesRegistrationRequests;

    public function __construct(
        public MarriageRegistrationService $marriageService,
        public DocumentStorageService $documentService,
        public VerificationService $verificationService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RegistryRecord::class);

        return view('marriage.index', [
            'records' => $this->queryTypeRecords($request, RecordTypeCode::Marriage),
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', RegistryRecord::class);

        return view('marriage.create', array_merge(
            ['record' => new RegistryRecord(['registration_date' => now()->toDateString()])],
            RegistryFormOptions::forType(RecordTypeCode::Marriage->value),
        ));
    }

    public function store(StoreMarriageRequest $request): RedirectResponse
    {
        $this->authorize('create', RegistryRecord::class);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->marriageService->create($request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('marriage.show', $record)
            ->with('status', "Marriage record {$record->registry_number} saved ({$record->status->label()}).");
    }

    public function show(RegistryRecord $marriage): View
    {
        $this->authorize('view', $marriage);
        $marriage->load(['recordType', 'registryBook.registryOffice', 'marriageRecord.consents', 'participants.participantRole', 'participants.relatedRole', 'participants.person', 'documents.documentType', 'documents.uploader', 'annotations.creator', 'auditTrails.user', 'certifications.issuer', 'creator', 'verifier', 'voider']);

        return view('marriage.show', [
            'record' => $marriage,
            'documentTypes' => RegistryFormOptions::forType(RecordTypeCode::Marriage->value)['documentTypes'],
        ]);
    }

    public function edit(RegistryRecord $marriage): View
    {
        $this->authorize('update', $marriage);
        $marriage->load(['marriageRecord.consents', 'participants.participantRole', 'participants.relatedRole', 'documents.documentType']);

        return view('marriage.edit', array_merge(
            ['record' => $marriage],
            RegistryFormOptions::forType(RecordTypeCode::Marriage->value),
        ));
    }

    public function update(StoreMarriageRequest $request, RegistryRecord $marriage): RedirectResponse
    {
        $this->authorize('update', $marriage);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->marriageService->update($marriage, $request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('marriage.show', $record)
            ->with('status', "Marriage record {$record->registry_number} updated ({$record->status->label()}).");
    }

    public function print(RegistryRecord $marriage): View
    {
        $this->authorize('view', $marriage);
        $this->authorize('records.print');

        $marriage->load(['recordType', 'registryBook.registryOffice', 'marriageRecord.consents', 'participants.participantRole', 'annotations', 'creator', 'verifier']);

        return view('marriage.print', ['record' => $marriage]);
    }
}
