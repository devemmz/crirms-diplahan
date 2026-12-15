<?php

namespace App\Http\Controllers;

use App\Enums\RecordTypeCode;
use App\Http\Controllers\Concerns\HandlesRegistrationRequests;
use App\Http\Requests\StoreDeathRequest;
use App\Models\RegistryRecord;
use App\Services\DeathRegistrationService;
use App\Services\DocumentStorageService;
use App\Services\VerificationService;
use App\Support\RegistryFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeathRegistrationController extends Controller
{
    use HandlesRegistrationRequests;

    public function __construct(
        public DeathRegistrationService $deathService,
        public DocumentStorageService $documentService,
        public VerificationService $verificationService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RegistryRecord::class);

        return view('death.index', [
            'records' => $this->queryTypeRecords($request, RecordTypeCode::Death),
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', RegistryRecord::class);

        return view('death.create', array_merge(
            ['record' => new RegistryRecord(['registration_date' => now()->toDateString()])],
            RegistryFormOptions::forType(RecordTypeCode::Death->value),
        ));
    }

    public function store(StoreDeathRequest $request): RedirectResponse
    {
        $this->authorize('create', RegistryRecord::class);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->deathService->create($request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('death.show', $record)
            ->with('status', "Death record {$record->registry_number} saved ({$record->status->label()}).");
    }

    public function show(RegistryRecord $death): View
    {
        $this->authorize('view', $death);
        $death->load(['recordType', 'registryBook.registryOffice', 'deathRecord', 'participants.participantRole', 'participants.relatedRole', 'participants.person', 'documents.documentType', 'documents.uploader', 'annotations.creator', 'auditTrails.user', 'certifications.issuer', 'creator', 'verifier', 'voider']);

        return view('death.show', [
            'record' => $death,
            'documentTypes' => RegistryFormOptions::forType(RecordTypeCode::Death->value)['documentTypes'],
        ]);
    }

    public function edit(RegistryRecord $death): View
    {
        $this->authorize('update', $death);
        $death->load(['deathRecord', 'participants.participantRole', 'documents.documentType']);

        return view('death.edit', array_merge(
            ['record' => $death],
            RegistryFormOptions::forType(RecordTypeCode::Death->value),
        ));
    }

    public function update(StoreDeathRequest $request, RegistryRecord $death): RedirectResponse
    {
        $this->authorize('update', $death);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->deathService->update($death, $request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('death.show', $record)
            ->with('status', "Death record {$record->registry_number} updated ({$record->status->label()}).");
    }

    public function print(RegistryRecord $death): View
    {
        $this->authorize('view', $death);
        $this->authorize('records.print');

        $death->load(['recordType', 'registryBook.registryOffice', 'deathRecord', 'participants.participantRole', 'annotations', 'creator', 'verifier']);

        return view('death.print', ['record' => $death]);
    }
}
