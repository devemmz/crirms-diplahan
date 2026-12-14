<?php

namespace App\Http\Controllers;

use App\Enums\RecordTypeCode;
use App\Http\Controllers\Concerns\HandlesRegistrationRequests;
use App\Http\Requests\StoreFetalDeathRequest;
use App\Models\RegistryRecord;
use App\Services\DocumentStorageService;
use App\Services\FetalDeathRegistrationService;
use App\Services\VerificationService;
use App\Support\RegistryFormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FetalDeathRegistrationController extends Controller
{
    use HandlesRegistrationRequests;

    public function __construct(
        public FetalDeathRegistrationService $fetalDeathService,
        public DocumentStorageService $documentService,
        public VerificationService $verificationService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RegistryRecord::class);

        return view('fetal-death.index', [
            'records' => $this->queryTypeRecords($request, RecordTypeCode::FetalDeath),
            'search' => $request->string('search')->toString(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', RegistryRecord::class);

        return view('fetal-death.create', array_merge(
            ['record' => new RegistryRecord(['registration_date' => now()->toDateString()])],
            RegistryFormOptions::forType(RecordTypeCode::FetalDeath->value),
        ));
    }

    public function store(StoreFetalDeathRequest $request): RedirectResponse
    {
        $this->authorize('create', RegistryRecord::class);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->fetalDeathService->create($request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('fetal-death.show', $record)
            ->with('status', "Fetal Death record {$record->registry_number} saved ({$record->status->label()}).");
    }

    public function show(RegistryRecord $fetal_death): View
    {
        $this->authorize('view', $fetal_death);
        $fetal_death->load(['recordType', 'registryBook.registryOffice', 'fetalDeathRecord', 'participants.participantRole', 'participants.person', 'documents.documentType', 'documents.uploader', 'annotations.creator', 'auditTrails.user', 'creator', 'verifier', 'voider']);

        return view('fetal-death.show', [
            'record' => $fetal_death,
            'documentTypes' => RegistryFormOptions::forType(RecordTypeCode::FetalDeath->value)['documentTypes'],
        ]);
    }

    public function edit(RegistryRecord $fetal_death): View
    {
        $this->authorize('update', $fetal_death);
        $fetal_death->load(['fetalDeathRecord', 'participants.participantRole', 'documents.documentType']);

        return view('fetal-death.edit', array_merge(
            ['record' => $fetal_death],
            RegistryFormOptions::forType(RecordTypeCode::FetalDeath->value),
        ));
    }

    public function update(StoreFetalDeathRequest $request, RegistryRecord $fetal_death): RedirectResponse
    {
        $this->authorize('update', $fetal_death);

        $record = $this->saveWithOptionalDocumentsAndVerify(
            $request,
            fn (): RegistryRecord => $this->fetalDeathService->update($fetal_death, $request->validated(), $request->user(), false),
            $this->documentService,
            $this->verificationService,
        );

        return redirect()
            ->route('fetal-death.show', $record)
            ->with('status', "Fetal Death record {$record->registry_number} updated ({$record->status->label()}).");
    }

    public function print(RegistryRecord $fetal_death): View
    {
        $this->authorize('view', $fetal_death);
        $this->authorize('records.print');

        $fetal_death->load(['recordType', 'registryBook.registryOffice', 'fetalDeathRecord', 'participants.participantRole', 'annotations', 'creator', 'verifier']);

        return view('fetal-death.print', ['record' => $fetal_death]);
    }
}
