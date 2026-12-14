@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Civil Registration Dashboard')
@section('page-subtitle', 'Live overview of Diplahan Municipal Civil Registry records and workflows')

@section('content')
    {{-- Filters --}}
    <form method="GET" action="{{ route('dashboard') }}" class="mb-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-6">
        <div>
            <label for="period" class="block text-[11px] font-semibold uppercase text-slate-500">Period</label>
            <select id="period" name="period" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="all" @selected(($filters['period'] ?? 'all') === 'all')>All Time</option>
                <option value="today" @selected(($filters['period'] ?? '') === 'today')>Today</option>
                <option value="this_month" @selected(($filters['period'] ?? '') === 'this_month')>This Month</option>
                <option value="this_year" @selected(($filters['period'] ?? '') === 'this_year')>This Year</option>
                <option value="custom" @selected(($filters['period'] ?? '') === 'custom')>Custom Range</option>
            </select>
        </div>

        <div>
            <label for="date_from" class="block text-[11px] font-semibold uppercase text-slate-500">From</label>
            <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>

        <div>
            <label for="date_to" class="block text-[11px] font-semibold uppercase text-slate-500">To</label>
            <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>

        <div>
            <label for="record_type_id" class="block text-[11px] font-semibold uppercase text-slate-500">Registry Type</label>
            <select id="record_type_id" name="record_type_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">All Types</option>
                @foreach ($recordTypes as $type)
                    <option value="{{ $type->id }}" @selected((int) ($filters['record_type_id'] ?? 0) === $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="registry_office_id" class="block text-[11px] font-semibold uppercase text-slate-500">Registry Office</label>
            <select id="registry_office_id" name="registry_office_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">All Offices</option>
                @foreach ($offices as $office)
                    <option value="{{ $office->id }}" @selected((int) ($filters['registry_office_id'] ?? 0) === $office->id)>{{ $office->office_code }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="w-full cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Apply
            </button>
        </div>
    </form>

    {{-- Top Statistic Cards --}}
    <div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Live Births</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totals['birth']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Marriages</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totals['marriage']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Deaths</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totals['death']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Fetal Deaths</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($totals['fetal_death']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Documents Uploaded</div>
            <div class="mt-1 text-2xl font-bold text-blue-700">{{ number_format($totals['documents']) }}</div>
        </div>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-slate-500">Draft Records</div>
            <div class="mt-1 text-xl font-bold text-slate-700">{{ number_format($totals['draft']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-amber-700">For Review</div>
            <div class="mt-1 text-xl font-bold text-amber-700">{{ number_format($totals['for_review']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-emerald-700">Verified Records</div>
            <div class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($totals['verified']) }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium text-rose-700">Voided Records</div>
            <div class="mt-1 text-xl font-bold text-rose-700">{{ number_format($totals['void']) }}</div>
        </div>
    </div>

    {{-- Charts --}}
    <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">Monthly Registration Trends ({{ $filters['year'] ?? now()->year }})</h2>
            <div class="h-64">
                <canvas id="monthlyTrendsChart"></canvas>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">Yearly Civil Registration Statistics</h2>
            <div class="h-64">
                <canvas id="yearlyStatsChart"></canvas>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">Record Status Distribution</h2>
            <div class="h-64">
                <canvas id="statusDistChart"></canvas>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="mb-3 text-sm font-semibold text-slate-800">Registration Volume by Type</h2>
            <div class="h-64">
                <canvas id="volumeByTypeChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Recent Registrations --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Recent Registrations</h2>
                <p class="text-xs text-slate-500">Double-click any row to open the full record.</p>
            </div>
            <a href="{{ route('search.index') }}" class="text-xs font-semibold text-blue-700 hover:underline">Open Search &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Registry No.</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Primary Subject</th>
                        <th class="px-5 py-3">Registration Date</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($recentRegistrations as $record)
                        @php
                            $routePrefix = match ($record->recordType?->code) {
                                'BIRTH' => 'birth',
                                'MARRIAGE' => 'marriage',
                                'DEATH' => 'death',
                                'FETAL_DEATH' => 'fetal-death',
                                default => 'birth',
                            };
                            $showUrl = route("{$routePrefix}.show", $record);
                        @endphp
                        <tr ondblclick="window.location='{{ $showUrl }}'" class="cursor-pointer hover:bg-blue-50/50">
                            <td class="px-5 py-3 font-mono font-semibold text-slate-900">{{ $record->registry_number }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $record->recordType?->name }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $record->primarySubjectLabel() }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $record->registration_date->format('M j, Y') }}</td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $record->status->badgeClass() }}">
                                    {{ $record->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ $showUrl }}" class="font-semibold text-blue-700 hover:underline">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-500">No registrations recorded for the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.Chart === 'undefined') {
        return;
    }

    const charts = @json($charts);

    new window.Chart(document.getElementById('monthlyTrendsChart'), {
        type: 'line',
        data: {
            labels: charts.monthlyLabels,
            datasets: [
                { label: 'Live Birth', data: charts.monthlyBirth, borderColor: '#1d4ed8', backgroundColor: 'rgba(29, 78, 216, 0.1)', tension: 0.3 },
                { label: 'Marriage', data: charts.monthlyMarriage, borderColor: '#059669', backgroundColor: 'rgba(5, 150, 105, 0.1)', tension: 0.3 },
                { label: 'Death', data: charts.monthlyDeath, borderColor: '#dc2626', backgroundColor: 'rgba(220, 38, 38, 0.1)', tension: 0.3 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new window.Chart(document.getElementById('yearlyStatsChart'), {
        type: 'bar',
        data: {
            labels: charts.yearlyLabels,
            datasets: [{ label: 'Total Registrations', data: charts.yearlyValues, backgroundColor: '#1e3a8a' }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new window.Chart(document.getElementById('statusDistChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(charts.statusDistribution),
            datasets: [{
                data: Object.values(charts.statusDistribution),
                backgroundColor: ['#64748b', '#d97706', '#059669', '#e11d48']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });

    new window.Chart(document.getElementById('volumeByTypeChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(charts.volumeByType),
            datasets: [{
                label: 'Records',
                data: Object.values(charts.volumeByType),
                backgroundColor: ['#1d4ed8', '#0d9488', '#dc2626', '#7c3aed']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
@endpush
