<?php

namespace App\Http\Controllers;

use App\Models\RecordType;
use App\Models\RegistryOffice;
use App\Services\AuditTrailService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        public ReportService $reportService,
        public AuditTrailService $auditTrail,
    ) {}

    public function index(Request $request): View|Response|StreamedResponse
    {
        $this->authorize('reports.view');

        $reportType = $request->string('report_type')->toString() ?: 'monthly';
        $filters = $request->only(['date_from', 'date_to', 'record_type_id', 'registry_office_id']);
        $report = $this->reportService->generate($reportType, $filters);

        $export = $request->string('export')->toString();
        if ($export !== '') {
            $this->authorize('reports.export');
            $this->auditTrail->log('reports', 'REPORT_EXPORTED', null, null, [
                'report_type' => $reportType,
                'format' => $export,
                'filters' => $filters,
            ]);

            if ($export === 'pdf') {
                return $this->reportService->exportPdf($report, $request->user());
            }
            if ($export === 'csv') {
                return $this->reportService->exportCsv($report);
            }
            if ($export === 'excel') {
                return $this->reportService->exportExcel($report, $request->user());
            }
            if ($export === 'print') {
                return response()->view('reports.print', [
                    'report' => $report,
                    'generatedBy' => $request->user(),
                    'generatedAt' => now(),
                ]);
            }
        }

        return view('reports.index', [
            'reportTypes' => ReportService::REPORT_TYPES,
            'currentType' => $reportType,
            'report' => $report,
            'filters' => $filters,
            'recordTypes' => RecordType::query()->active()->get(),
            'offices' => RegistryOffice::query()->active()->get(),
        ]);
    }
}
