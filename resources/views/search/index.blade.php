@extends('layouts.app')

@section('title', 'Global Search')
@section('page-title', 'Search Civil Registry Records')
@section('page-subtitle', 'Unified search across Birth, Marriage, Death, and Fetal Death registers')

@section('content')
    <form method="GET" action="{{ route('search.index') }}" class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
            <input type="text" name="registry_number" value="{{ $filters['registry_number'] ?? '' }}" placeholder="Registry No." class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="complete_name" value="{{ $filters['complete_name'] ?? '' }}" placeholder="Complete / Partial Name" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="first_name" value="{{ $filters['first_name'] ?? '' }}" placeholder="First Name" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="last_name" value="{{ $filters['last_name'] ?? '' }}" placeholder="Last Name" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">

            <input type="text" name="middle_name" value="{{ $filters['middle_name'] ?? '' }}" placeholder="Middle Name" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="related_name" value="{{ $filters['related_name'] ?? '' }}" placeholder="Parent / Spouse / Informant Name" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="text" name="place" value="{{ $filters['place'] ?? '' }}" placeholder="Place of Event" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <input type="date" name="event_date" value="{{ $filters['event_date'] ?? '' }}" title="Event Date (Birth/Marriage/Death/Delivery)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">

            <select name="record_type_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                <option value="">All Registry Types</option>
                @foreach ($recordTypes as $type)
                    <option value="{{ $type->id }}" @selected((int) ($filters['record_type_id'] ?? 0) === $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
            <select name="registry_book_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                <option value="">All Registry Books</option>
                @foreach ($books as $book)
                    <option value="{{ $book->id }}" @selected((int) ($filters['registry_book_id'] ?? 0) === $book->id)>{{ $book->recordType?->code }} — {{ $book->displayLabel() }}</option>
                @endforeach
            </select>
            <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                <option value="">All Statuses</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <input type="number" name="registry_year" value="{{ $filters['registry_year'] ?? '' }}" placeholder="Registry Year" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">

            <div>
                <label class="block text-[10px] text-slate-500">Registered From</label>
                <input type="date" name="reg_from" value="{{ $filters['reg_from'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-[10px] text-slate-500">Registered To</label>
                <input type="date" name="reg_to" value="{{ $filters['reg_to'] ?? '' }}" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-[10px] text-slate-500">Sort By</label>
                <select name="sort" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
                    <option value="id" @selected($sort === 'id')>Latest</option>
                    <option value="registry_number" @selected($sort === 'registry_number')>Registry No.</option>
                    <option value="registration_date" @selected($sort === 'registration_date')>Registration Date</option>
                    <option value="status" @selected($sort === 'status')>Status</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">Search</button>
                <a href="{{ route('search.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">Reset</a>
                @can('reports.export')
                    <a href="{{ route('search.export', request()->query()) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">CSV</a>
                @endcan
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Registry No.</th>
                    <th class="px-5 py-3">Type</th>
                    <th class="px-5 py-3">Primary Subject</th>
                    <th class="px-5 py-3">Book</th>
                    <th class="px-5 py-3">Reg. Date</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($records as $record)
                    @php
                        $prefix = match ($record->recordType?->code) {
                            'BIRTH' => 'birth',
                            'MARRIAGE' => 'marriage',
                            'DEATH' => 'death',
                            'FETAL_DEATH' => 'fetal-death',
                            default => 'birth',
                        };
                    @endphp
                    <tr ondblclick="window.location='{{ route("{$prefix}.show", $record) }}'" class="cursor-pointer hover:bg-blue-50/50">
                        <td class="px-5 py-3 font-mono font-semibold text-slate-900">{{ $record->registry_number }}</td>
                        <td class="px-5 py-3">{{ $record->recordType?->name }}</td>
                        <td class="px-5 py-3 font-medium text-slate-900">{{ $record->primarySubjectLabel() }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $record->registryBook?->displayLabel() }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $record->registration_date->format('M j, Y') }}</td>
                        <td class="px-5 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $record->status->badgeClass() }}">{{ $record->status->label() }}</span>
                        </td>
                        <td class="px-5 py-3 text-right space-x-2">
                            <a href="{{ route("{$prefix}.show", $record) }}" class="font-semibold text-blue-700 hover:underline">Open</a>
                            <a href="{{ route('records.documents.index', $record) }}" class="font-semibold text-slate-600 hover:underline">Docs</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">No matching civil registration records found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($records->hasPages())
        <div class="mt-4">{{ $records->links() }}</div>
    @endif
@endsection
