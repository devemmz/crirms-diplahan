<?php

namespace App\Http\Controllers;

use App\Models\RegistryRecord;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RecordWorkflowController extends Controller
{
    public function __construct(public VerificationService $verificationService) {}

    public function submitForReview(Request $request, RegistryRecord $record): RedirectResponse
    {
        $this->authorize('submitForReview', $record);

        $this->verificationService->submitForReview($record, $request->user());

        return back()->with('status', "Record {$record->registry_number} submitted for review.");
    }

    public function verify(Request $request, RegistryRecord $record): RedirectResponse
    {
        $this->authorize('verify', $record);

        $this->verificationService->verify($record, $request->user());

        return back()->with('status', "Record {$record->registry_number} has been verified.");
    }

    public function void(Request $request, RegistryRecord $record): RedirectResponse
    {
        $this->authorize('void', $record);

        $validated = $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->verificationService->void($record, $request->user(), $validated['void_reason']);

        return back()->with('status', "Record {$record->registry_number} has been voided.");
    }

    public function annotate(Request $request, RegistryRecord $record): RedirectResponse
    {
        $this->authorize('annotate', $record);

        $validated = $request->validate([
            'annotation_type' => ['required', 'string', 'max:64'],
            'annotation_date' => ['required', 'date'],
            'supporting_reference' => ['nullable', 'string', 'max:150'],
            'annotation_text' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $this->verificationService->addAnnotation($record, $request->user(), $validated);

        return back()->with('status', 'Formal annotation added to verified record.');
    }
}
