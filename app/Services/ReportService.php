<?php

namespace App\Services;

use App\Enums\RecordStatus;
use App\Models\AuditTrail;
use App\Models\RecordDocument;
use App\Models\RegistryBook;
use App\Models\RegistryRecord;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    public const REPORT_TYPES = [
        'daily' => 'Daily Registration Report',
        'monthly' => 'Monthly Registration Report',
        'annual' => 'Annual Registration Report',
        'birth' => 'Live Birth Registry',
        'marriage' => 'Marriage Registry',
        'death' => 'Death Registry',
        'fetal_death' => 'Fetal Death Registry',
        'draft' => 'Draft Records Report',
        'for_review' => 'Records for Review Report',
        'verified' => 'Verified Records Report',
        'void' => 'Voided Records Report',
        'book_summary' => 'Registry Book Summary',
        'by_year' => 'Registration by Year',
        'by_month' => 'Registration by Month',
        'by_location' => 'Registration by Location / Office',
        'user_activity' => 'User Activity Report',
        'audit_trail' => 'Audit Trail Report',
        'document_summary' => 'Document Attachment Summary',
    ];

    /**
     * Build headers and rows for a requested report.
     *
     * @param  array<string, mixed>  $filters
     * @return array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}
     */
    public function generate(string $reportType, array $filters = []): array
    {
        $title = self::REPORT_TYPES[$reportType] ?? 'Civil Registration Report';
        $dateFrom = ! empty($filters['date_from']) ? (string) $filters['date_from'] : null;
        $dateTo = ! empty($filters['date_to']) ? (string) $filters['date_to'] : null;
        $recordTypeId = ! empty($filters['record_type_id']) ? (int) $filters['record_type_id'] : null;
        $officeId = ! empty($filters['registry_office_id']) ? (int) $filters['registry_office_id'] : null;

        $recordsQuery = RegistryRecord::query()
            ->with(['recordType', 'registryBook.registryOffice', 'participants.participantRole', 'creator', 'verifier'])
            ->when($dateFrom !== null, fn (Builder $q) => $q->whereDate('registration_date', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $q) => $q->whereDate('registration_date', '<=', $dateTo))
            ->when($recordTypeId !== null, fn (Builder $q) => $q->where('record_type_id', $recordTypeId))
            ->when($officeId !== null, fn (Builder $q) => $q->whereHas('registryBook', fn (Builder $bq) => $bq->where('registry_office_id', $officeId)))
            ->latest('registration_date');

        if ($reportType === 'book_summary') {
            $books = RegistryBook::query()
                ->with(['recordType', 'registryOffice'])
                ->withCount('registryRecords')
                ->when($recordTypeId !== null, fn (Builder $q) => $q->where('record_type_id', $recordTypeId))
                ->when($officeId !== null, fn (Builder $q) => $q->where('registry_office_id', $officeId))
                ->orderByDesc('registry_year')
                ->get();

            return [
                'title' => $title,
                'headers' => ['Registry Type', 'Office', 'Book No.', 'Year', 'Status', 'Total Records'],
                'rows' => $books->map(fn (RegistryBook $book): array => [
                    $book->recordType?->name ?? '—',
                    $book->registryOffice?->office_name ?? '—',
                    $book->book_number,
                    $book->registry_year,
                    $book->status->label(),
                    $book->registry_records_count,
                ])->all(),
            ];
        }

        if ($reportType === 'by_year') {
            $grouped = [];
            foreach ($recordsQuery->get() as $record) {
                $year = $record->registration_date->format('Y');
                $type = $record->recordType?->name ?? 'Unknown';
                $key = "{$year}|{$type}";
                $grouped[$key] = ['year' => $year, 'type' => $type, 'count' => ($grouped[$key]['count'] ?? 0) + 1];
            }
            ksort($grouped);

            return [
                'title' => $title,
                'headers' => ['Year', 'Registry Type', 'Total Registrations'],
                'rows' => array_values(array_map(fn (array $item): array => [$item['year'], $item['type'], $item['count']], $grouped)),
            ];
        }

        if ($reportType === 'by_month') {
            $grouped = [];
            foreach ($recordsQuery->get() as $record) {
                $month = $record->registration_date->format('Y-m');
                $type = $record->recordType?->name ?? 'Unknown';
                $key = "{$month}|{$type}";
                $grouped[$key] = ['month' => $month, 'type' => $type, 'count' => ($grouped[$key]['count'] ?? 0) + 1];
            }
            ksort($grouped);

            return [
                'title' => $title,
                'headers' => ['Month', 'Registry Type', 'Total Registrations'],
                'rows' => array_values(array_map(fn (array $item): array => [$item['month'], $item['type'], $item['count']], $grouped)),
            ];
        }

        if ($reportType === 'by_location') {
            $grouped = [];
            foreach ($recordsQuery->get() as $record) {
                $office = $record->registryBook?->registryOffice?->office_name ?? 'Unassigned Office';
                $grouped[$office] = ($grouped[$office] ?? 0) + 1;
            }
            ksort($grouped);

            $rows = [];
            foreach ($grouped as $office => $count) {
                $rows[] = [$office, $count];
            }

            return [
                'title' => $title,
                'headers' => ['Registry Office / Location', 'Total Registrations'],
                'rows' => $rows,
            ];
        }

        if ($reportType === 'user_activity') {
            $users = User::query()->with('role')->withCount(['createdRecords', 'verifiedRecords', 'auditTrails'])->get();

            return [
                'title' => $title,
                'headers' => ['User', 'Username', 'Role', 'Created Records', 'Verified Records', 'Audit Events'],
                'rows' => $users->map(fn (User $u): array => [
                    $u->name,
                    $u->username,
                    $u->role?->name ?? '—',
                    $u->created_records_count,
                    $u->verified_records_count,
                    $u->audit_trails_count,
                ])->all(),
            ];
        }

        if ($reportType === 'audit_trail') {
            $audits = AuditTrail::query()
                ->with(['user', 'registryRecord'])
                ->when($dateFrom !== null, fn (Builder $q) => $q->whereDate('created_at', '>=', $dateFrom))
                ->when($dateTo !== null, fn (Builder $q) => $q->whereDate('created_at', '<=', $dateTo))
                ->latest('created_at')
                ->limit(250)
                ->get();

            return [
                'title' => $title,
                'headers' => ['Timestamp', 'User', 'Module', 'Action', 'Registry No.', 'Reason'],
                'rows' => $audits->map(fn (AuditTrail $a): array => [
                    $a->created_at?->format('Y-m-d H:i:s') ?? '',
                    $a->user?->name ?? 'System',
                    $a->module,
                    $a->action,
                    $a->registryRecord?->registry_number ?? '—',
                    $a->reason ?? '—',
                ])->all(),
            ];
        }

        if ($reportType === 'document_summary') {
            $docs = RecordDocument::query()
                ->with(['registryRecord.recordType', 'documentType', 'uploader'])
                ->when($dateFrom !== null, fn (Builder $q) => $q->whereDate('uploaded_at', '>=', $dateFrom))
                ->when($dateTo !== null, fn (Builder $q) => $q->whereDate('uploaded_at', '<=', $dateTo))
                ->latest('uploaded_at')
                ->limit(250)
                ->get();

            return [
                'title' => $title,
                'headers' => ['Registry No.', 'Document Type', 'Filename', 'Size', 'Status', 'Uploaded By', 'Uploaded At'],
                'rows' => $docs->map(fn (RecordDocument $doc): array => [
                    $doc->registryRecord?->registry_number ?? '—',
                    $doc->documentType?->name ?? 'General Attachment',
                    $doc->original_filename,
                    $doc->formattedSize(),
                    $doc->status->label(),
                    $doc->uploader?->name ?? '—',
                    $doc->uploaded_at?->format('Y-m-d H:i') ?? '',
                ])->all(),
            ];
        }

        match ($reportType) {
            'birth' => $recordsQuery->whereHas('recordType', fn (Builder $q) => $q->where('code', 'BIRTH')),
            'marriage' => $recordsQuery->whereHas('recordType', fn (Builder $q) => $q->where('code', 'MARRIAGE')),
            'death' => $recordsQuery->whereHas('recordType', fn (Builder $q) => $q->where('code', 'DEATH')),
            'fetal_death' => $recordsQuery->whereHas('recordType', fn (Builder $q) => $q->where('code', 'FETAL_DEATH')),
            'draft' => $recordsQuery->where('status', RecordStatus::Draft),
            'for_review' => $recordsQuery->where('status', RecordStatus::ForReview),
            'verified' => $recordsQuery->where('status', RecordStatus::Verified),
            'void' => $recordsQuery->where('status', RecordStatus::Void),
            default => null,
        };

        $records = $recordsQuery->limit(500)->get();

        return [
            'title' => $title,
            'headers' => ['Registry No.', 'Type', 'Subject', 'Registration Date', 'Book', 'Status', 'Encoded By'],
            'rows' => $records->map(fn (RegistryRecord $r): array => [
                $r->registry_number,
                $r->recordType?->name ?? '—',
                $r->primarySubjectLabel(),
                $r->registration_date->format('Y-m-d'),
                $r->registryBook?->displayLabel() ?? '—',
                $r->status->label(),
                $r->creator?->name ?? '—',
            ])->all(),
        ];
    }

    /**
     * Render a binary PDF download using Dompdf.
     *
     * @param  array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}  $report
     */
    public function exportPdf(array $report, User $generatedBy): Response
    {
        $html = view('reports.pdf', [
            'report' => $report,
            'generatedBy' => $generatedBy,
            'generatedAt' => now(),
        ])->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $slug = str($report['title'])->slug()->toString();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$slug}-".now()->format('Ymd-His').'.pdf"',
        ]);
    }

    /**
     * Stream a CSV download.
     *
     * @param  array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}  $report
     */
    public function exportCsv(array $report): StreamedResponse
    {
        $slug = str($report['title'])->slug()->toString();

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, $report['headers']);
            foreach ($report['rows'] as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, "{$slug}-".now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export an Excel-compatible spreadsheet (.xls).
     *
     * @param  array{title: string, headers: array<int, string>, rows: array<int, array<int, string|int>>}  $report
     */
    public function exportExcel(array $report, User $generatedBy): Response
    {
        $slug = str($report['title'])->slug()->toString();
        $html = view('reports.pdf', [
            'report' => $report,
            'generatedBy' => $generatedBy,
            'generatedAt' => now(),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$slug}-".now()->format('Ymd-His').'.xls"',
        ]);
    }
}
