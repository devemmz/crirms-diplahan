<?php

namespace App\Http\Controllers;

use App\Models\DocumentType;
use App\Models\RecordDocument;
use App\Models\RegistryRecord;
use App\Services\AuditTrailService;
use App\Services\DocumentStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecordDocumentController extends Controller
{
    public function __construct(
        public DocumentStorageService $documentService,
        public AuditTrailService $auditTrail,
    ) {}

    public function index(RegistryRecord $record): View
    {
        $this->authorize('view', $record);
        $record->load(['recordType', 'documents.documentType', 'documents.uploader', 'documents.detacher']);

        $documentTypes = DocumentType::query()
            ->active()
            ->where(function ($q) use ($record): void {
                $q->whereNull('record_type_id')->orWhere('record_type_id', $record->record_type_id);
            })
            ->orderBy('name')
            ->get();

        return view('documents.index', [
            'record' => $record,
            'documentTypes' => $documentTypes,
        ]);
    }

    public function store(Request $request, RegistryRecord $record): RedirectResponse
    {
        $this->authorize('upload', [RecordDocument::class, $record]);

        $validated = $request->validate([
            'document_type_id' => ['nullable', 'integer', 'exists:document_types,id'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['file', 'max:15360', 'mimes:pdf,jpg,jpeg,png,tif,tiff'],
        ]);

        $uploaded = $this->documentService->uploadBatch(
            $record,
            $validated['documents'],
            $request->user(),
            isset($validated['document_type_id']) ? (int) $validated['document_type_id'] : null,
        );

        return back()->with('status', count($uploaded).' document(s) attached successfully.');
    }

    public function preview(Request $request, RecordDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404, 'Stored document file not found.');
        }

        $this->auditTrail->log(
            module: 'documents',
            action: 'DOCUMENT_OPENED',
            record: $document->registryRecord,
            newValues: ['document_id' => $document->id, 'filename' => $document->original_filename],
            user: $request->user(),
        );

        return Storage::disk('local')->response($document->storage_path, $document->original_filename, [
            'Content-Type' => $document->mime_type,
        ]);
    }

    public function download(Request $request, RecordDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        if (! Storage::disk('local')->exists($document->storage_path)) {
            abort(404, 'Stored document file not found.');
        }

        $this->auditTrail->log(
            module: 'documents',
            action: 'DOCUMENT_DOWNLOADED',
            record: $document->registryRecord,
            newValues: ['document_id' => $document->id, 'filename' => $document->original_filename],
            user: $request->user(),
        );

        return Storage::disk('local')->download($document->storage_path, $document->original_filename);
    }

    public function detach(Request $request, RecordDocument $document): RedirectResponse
    {
        $this->authorize('detach', $document);

        $validated = $request->validate([
            'detach_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->documentService->detach($document, $request->user(), $validated['detach_reason']);

        return back()->with('status', "Document \"{$document->original_filename}\" marked as detached.");
    }
}
