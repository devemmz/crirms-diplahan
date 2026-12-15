<?php

namespace App\Http\Controllers;

use App\Enums\RecordTypeCode;
use App\Http\Controllers\Concerns\HandlesRegistrationRequests;
use App\Http\Requests\StoreBirthRequest;
use App\Models\RegistryRecord;
use App\Services\BirthRegistrationService;
use App\Services\DocumentStorageService;
use App\Services\VerificationService;
use App\Support\RegistryFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BirthRegistrationController extends Controller
{
    use HandlesRegistrationRequests;

    public function __construct(
        public BirthRegistrationService $birthService,
        public DocumentStorageService $documentService,
        public VerificationService $verificationService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RegistryRecord::class);

        return view('birth.index', [
            'records' => $this->queryTypeRecords($request, RecordTypeCode::Birth),
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', RegistryRecord::class);

        return view('birth.create', array_merge(
            ['record' => new RegistryRecord(['registration_date' => now()->toDateString()])],
            RegistryFormOptions::forType(RecordTypeCode::Birth->value),
        ));
    }

    public function store(StoreBirthRequest $request): RedirectResponse
    {
        $this->authorize('create', RegistryRecord::class);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->birthService->create($request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('birth.show', $record)
            ->with('status', "Live Birth record {$record->registry_number} saved ({$record->status->label()}).");
    }

    public function show(RegistryRecord $birth): View
    {
        $this->authorize('view', $birth);
        $birth->load(['recordType', 'registryBook.registryOffice', 'birthRecord', 'participants.participantRole', 'participants.relatedRole', 'participants.person', 'documents.documentType', 'documents.uploader', 'annotations.creator', 'auditTrails.user', 'certifications.issuer', 'creator', 'verifier', 'voider']);

        return view('birth.show', [
            'record' => $birth,
            'documentTypes' => RegistryFormOptions::forType(RecordTypeCode::Birth->value)['documentTypes'],
        ]);
    }

    public function edit(RegistryRecord $birth): View
    {
        $this->authorize('update', $birth);
        $birth->load(['birthRecord', 'participants.participantRole', 'documents.documentType']);

        return view('birth.edit', array_merge(
            ['record' => $birth],
            RegistryFormOptions::forType(RecordTypeCode::Birth->value),
        ));
    }

    public function update(StoreBirthRequest $request, RegistryRecord $birth): RedirectResponse
    {
        $this->authorize('update', $birth);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->birthService->update($birth, $request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('birth.show', $record)
            ->with('status', "Live Birth record {$record->registry_number} updated ({$record->status->label()}).");
    }

    public function print(RegistryRecord $birth): View
    {
        $this->authorize('view', $birth);
        $this->authorize('records.print');

        $birth->load(['recordType', 'registryBook.registryOffice', 'birthRecord', 'participants.participantRole', 'annotations', 'creator', 'verifier']);

        return view('birth.print', ['record' => $birth]);
    }
}
