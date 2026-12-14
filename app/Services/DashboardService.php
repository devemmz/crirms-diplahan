<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\RecordStatus;
use App\Enums\RecordTypeCode;
use App\Models\RecordDocument;
use App\Models\RegistryRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    /**
     * Compute real-time dashboard statistics and chart datasets.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboardData(array $filters = []): array
    {
        [$startDate, $endDate] = $this->resolveDateRange($filters);

        $baseQuery = RegistryRecord::query()
            ->with(['recordType', 'registryBook.registryOffice', 'participants.participantRole'])
            ->when($startDate !== null, fn (Builder $q) => $q->whereDate('registration_date', '>=', $startDate))
            ->when($endDate !== null, fn (Builder $q) => $q->whereDate('registration_date', '<=', $endDate))
            ->when(! empty($filters['record_type_id']), fn (Builder $q) => $q->where('record_type_id', (int) $filters['record_type_id']))
            ->when(! empty($filters['registry_office_id']), function (Builder $q) use ($filters): void {
                $q->whereHas('registryBook', fn (Builder $bq) => $bq->where('registry_office_id', (int) $filters['registry_office_id']));
            });

        $records = (clone $baseQuery)->get();

        $totals = [
            'birth' => $records->filter(fn (RegistryRecord $r): bool => $r->recordType?->code === RecordTypeCode::Birth->value)->count(),
            'marriage' => $records->filter(fn (RegistryRecord $r): bool => $r->recordType?->code === RecordTypeCode::Marriage->value)->count(),
            'death' => $records->filter(fn (RegistryRecord $r): bool => $r->recordType?->code === RecordTypeCode::Death->value)->count(),
            'fetal_death' => $records->filter(fn (RegistryRecord $r): bool => $r->recordType?->code === RecordTypeCode::FetalDeath->value)->count(),
            'draft' => $records->where('status', RecordStatus::Draft)->count(),
            'for_review' => $records->where('status', RecordStatus::ForReview)->count(),
            'verified' => $records->where('status', RecordStatus::Verified)->count(),
            'void' => $records->where('status', RecordStatus::Void)->count(),
            'documents' => RecordDocument::query()
                ->where('status', DocumentStatus::Active)
                ->when($startDate !== null, fn (Builder $q) => $q->whereDate('uploaded_at', '>=', $startDate))
                ->when($endDate !== null, fn (Builder $q) => $q->whereDate('uploaded_at', '<=', $endDate))
                ->count(),
        ];

        $recentRegistrations = (clone $baseQuery)
            ->latest('id')
            ->limit(10)
            ->get();

        $year = (int) ($filters['year'] ?? now()->year);
        $monthlyLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlySeries = [
            'BIRTH' => array_fill(1, 12, 0),
            'MARRIAGE' => array_fill(1, 12, 0),
            'DEATH' => array_fill(1, 12, 0),
            'FETAL_DEATH' => array_fill(1, 12, 0),
        ];

        $yearRecords = RegistryRecord::query()
            ->with('recordType')
            ->whereYear('registration_date', $year)
            ->get();

        foreach ($yearRecords as $record) {
            $month = (int) $record->registration_date->format('n');
            $code = $record->recordType?->code;
            if ($code !== null && isset($monthlySeries[$code])) {
                $monthlySeries[$code][$month]++;
            }
        }

        $yearlyCounts = [];
        foreach (RegistryRecord::query()->select(['id', 'registration_date'])->get() as $item) {
            $y = $item->registration_date->format('Y');
            $yearlyCounts[$y] = ($yearlyCounts[$y] ?? 0) + 1;
        }
        ksort($yearlyCounts);

        return [
            'totals' => $totals,
            'recentRegistrations' => $recentRegistrations,
            'charts' => [
                'monthlyLabels' => $monthlyLabels,
                'monthlyBirth' => array_values($monthlySeries['BIRTH']),
                'monthlyMarriage' => array_values($monthlySeries['MARRIAGE']),
                'monthlyDeath' => array_values($monthlySeries['DEATH']),
                'monthlyFetalDeath' => array_values($monthlySeries['FETAL_DEATH']),
                'yearlyLabels' => array_keys($yearlyCounts),
                'yearlyValues' => array_values($yearlyCounts),
                'statusDistribution' => [
                    'Draft' => $totals['draft'],
                    'For Review' => $totals['for_review'],
                    'Verified' => $totals['verified'],
                    'Void' => $totals['void'],
                ],
                'volumeByType' => [
                    'Live Birth' => $totals['birth'],
                    'Marriage' => $totals['marriage'],
                    'Death' => $totals['death'],
                    'Fetal Death' => $totals['fetal_death'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: ?string, 1: ?string}
     */
    protected function resolveDateRange(array $filters): array
    {
        $period = $filters['period'] ?? 'all';

        return match ($period) {
            'today' => [Carbon::today()->toDateString(), Carbon::today()->toDateString()],
            'this_month' => [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->endOfMonth()->toDateString()],
            'this_year' => [Carbon::now()->startOfYear()->toDateString(), Carbon::now()->endOfYear()->toDateString()],
            'custom' => [
                ! empty($filters['date_from']) ? (string) $filters['date_from'] : null,
                ! empty($filters['date_to']) ? (string) $filters['date_to'] : null,
            ],
            default => [null, null],
        };
    }
}
