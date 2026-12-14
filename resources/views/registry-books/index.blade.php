@extends('layouts.app')

@section('title', 'Registry Books')
@section('page-title', 'Registry Books')
@section('page-subtitle', 'Manage civil registry volumes, years, statuses, and numbering sequences')

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" action="{{ route('registry-books.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="search" value="{{ $search }}" placeholder="Book number or description..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <select name="record_type_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">All Registry Types</option>
                @foreach ($recordTypes as $type)
                    <option value="{{ $type->id }}" @selected($recordTypeId === $type->id)>{{ $type->name }}</option>
                @endforeach
            </select>
            <input type="number" name="registry_year" value="{{ $year ?: '' }}" placeholder="Year" class="w-28 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Filter</button>
        </form>

        @can('books.manage')
            <a href="{{ route('registry-books.create') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                + New Registry Book
            </a>
        @endcan
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Registry Type</th>
                    <th class="px-5 py-3">Book / Year</th>
                    <th class="px-5 py-3">Office</th>
                    <th class="px-5 py-3">Total Records</th>
                    <th class="px-5 py-3">Sequence Counter</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($books as $book)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $book->recordType?->name }}</td>
                        <td class="px-5 py-3.5">{{ $book->displayLabel() }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $book->registryOffice?->office_code }}</td>
                        <td class="px-5 py-3.5 font-medium">{{ $book->registry_records_count }}</td>
                        <td class="px-5 py-3.5 font-mono">{{ $book->counter?->last_number ?? 0 }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $book->status === \App\Enums\RegistryBookStatus::Open ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $book->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <a href="{{ route('registry-books.show', $book) }}" class="font-semibold text-blue-700 hover:underline">Open</a>
                            @can('books.manage')
                                <a href="{{ route('registry-books.edit', $book) }}" class="font-semibold text-slate-700 hover:underline">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">No registry books found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
