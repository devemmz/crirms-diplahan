@extends('layouts.app')

@section('title', 'Reports & Statistics')
@section('page-title', 'Reports & Statistics')
@section('page-subtitle', 'Generate operational, registry, audit, and attachment reports with PDF, Excel, and CSV export')

@section('content')
    <form method="GET" action="{{ route('reports.index') }}" class="mb-6 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-6">
        <div class="sm:col-span-2">
            <label class="block text-[11px] font-semibold uppercase text-slate-500">Report Type</label>
            <select name="report_type" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach ($reportTypes as $key => $label)
                    <option value="{{ $key }}" @selected($currentType === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500">From</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500">To</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase text-slate-500">Registry Type</label>
            <select name="record_type_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <option value="">All</option>
                @foreach ($recordTypes as $type)
                    <option value="{{ $type->id }}" @selected((int) ($filters['record_type_id'] ?? 0) === $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end">
            <button type="submit" class="w-full cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                Generate
            </button>
        </div>
    </form>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-base font-bold text-slate-900">{{ $report['title'] }}</h2>
            <p class="text-xs text-slate-500">{{ count($report['rows']) }} row(s) returned</p>
        </div>

        @can('reports.export')
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.index', array_merge(request()->query(), ['report_type' => $currentType, 'export' => 'pdf'])) }}" class="rounded-lg bg-rose-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-800">Export PDF</a>
                <a href="{{ route('reports.index', array_merge(request()->query(), ['report_type' => $currentType, 'export' => 'excel'])) }}" class="rounded-lg bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Export Excel</a>
                <a href="{{ route('reports.index', array_merge(request()->query(), ['report_type' => $currentType, 'export' => 'csv'])) }}" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>
                <a href="{{ route('reports.index', array_merge(request()->query(), ['report_type' => $currentType, 'export' => 'print'])) }}" target="_blank" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Print View</a>
            </div>
        @endcan
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        @foreach ($report['headers'] as $header)
                            <th class="px-4 py-3">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($report['rows'] as $row)
                        <tr class="hover:bg-slate-50">
                            @foreach ($row as $cell)
                                <td class="px-4 py-3 text-slate-800">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['headers']) }}" class="px-4 py-10 text-center text-slate-500">No data matched the selected report filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
