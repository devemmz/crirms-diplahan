<?php

namespace App\Http\Controllers;

use App\Models\RecordCertification;
use App\Models\RegistryRecord;
use App\Models\SystemSetting;
use App\Services\AuditTrailService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RecordCertificationController extends Controller
{
    public function __construct(public AuditTrailService $auditTrail) {}

    public function store(Request $request, RegistryRecord $record): RedirectResponse|Response
    {
        $this->authorize('view', $record);
        $this->authorize('records.print');

        $record->loadMissing(['recordType', 'registryBook', 'birthRecord', 'marriageRecord', 'deathRecord', 'participants.participantRole', 'participants.relatedRole', 'verifier']);

        $formCode = match ($record->recordType?->code) {
            'BIRTH' => 'FORM_1A',
            'DEATH' => 'FORM_2A',
            'MARRIAGE' => 'FORM_3A',
            default => abort(404, 'No official certification form is mapped for this record type.'),
        };

        $validated = $request->validate([
            'issued_to' => ['required', 'string', 'max:255'],
            'issuance_date' => ['required', 'date'],
            'amount_paid' => ['nullable', 'string', 'max:64'],
            'or_number' => ['nullable', 'string', 'max:64'],
            'date_paid' => ['nullable', 'string', 'max:64'],
            'signatory_name' => ['required', 'string', 'max:150'],
            'signatory_title' => ['required', 'string', 'max:150'],
            'verified_by_name' => ['required', 'string', 'max:150'],
            'verified_by_title' => ['required', 'string', 'max:150'],
            'output' => ['nullable', 'in:print,pdf'],
        ]);

        $certification = RecordCertification::query()->create([
            'registry_record_id' => $record->id,
            'form_code' => $formCode,
            'issued_to' => $validated['issued_to'],
            'issuance_date' => $validated['issuance_date'],
            'amount_paid' => $validated['amount_paid'] ?? SystemSetting::getValue('mcr.default_fee', 'P200.00'),
            'or_number' => $validated['or_number'] ?? null,
            'date_paid' => $validated['date_paid'] ?? null,
            'signatory_name' => $validated['signatory_name'],
            'signatory_title' => $validated['signatory_title'],
            'verified_by_name' => $validated['verified_by_name'],
            'verified_by_title' => $validated['verified_by_title'],
            'issued_by' => $request->user()->id,
        ]);

        $this->auditTrail->log(
            module: 'certifications',
            action: 'CERTIFICATION_ISSUED',
            record: $record,
            newValues: [
                'certification_id' => $certification->id,
                'form_code' => $formCode,
                'issued_to' => $certification->issued_to,
                'or_number' => $certification->or_number,
            ],
            user: $request->user(),
        );

        if (($validated['output'] ?? 'print') === 'pdf') {
            return $this->renderPdf($certification);
        }

        return redirect()->route('certifications.print', $certification);
    }

    public function print(RecordCertification $certification): View
    {
        $certification->load(['registryRecord.recordType', 'registryRecord.registryBook', 'registryRecord.birthRecord', 'registryRecord.marriageRecord', 'registryRecord.deathRecord', 'registryRecord.participants.participantRole', 'registryRecord.participants.relatedRole']);
        $this->authorize('view', $certification->registryRecord);
        $this->authorize('records.print');

        return view($this->viewForForm($certification->form_code), [
            'record' => $certification->registryRecord,
            'certification' => $certification,
            'isPdf' => false,
        ]);
    }

    public function pdf(RecordCertification $certification): Response
    {
        $certification->load(['registryRecord.recordType', 'registryRecord.registryBook', 'registryRecord.birthRecord', 'registryRecord.marriageRecord', 'registryRecord.deathRecord', 'registryRecord.participants.participantRole', 'registryRecord.participants.relatedRole']);
        $this->authorize('view', $certification->registryRecord);
        $this->authorize('records.print');

        return $this->renderPdf($certification);
    }

    protected function renderPdf(RecordCertification $certification): Response
    {
        $certification->loadMissing(['registryRecord.recordType', 'registryRecord.registryBook', 'registryRecord.birthRecord', 'registryRecord.marriageRecord', 'registryRecord.deathRecord', 'registryRecord.participants.participantRole', 'registryRecord.participants.relatedRole']);

        $html = view($this->viewForForm($certification->form_code), [
            'record' => $certification->registryRecord,
            'certification' => $certification,
            'isPdf' => true,
        ])->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = strtolower($certification->form_code).'-'.$certification->registryRecord->registry_number.'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    protected function viewForForm(string $formCode): string
    {
        return match ($formCode) {
            'FORM_1A' => 'certifications.form-1a',
            'FORM_2A' => 'certifications.form-2a',
            'FORM_3A' => 'certifications.form-3a',
            default => abort(404),
        };
    }
}
