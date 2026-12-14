@extends('layouts.app')

@section('title', 'Persons Directory')
@section('page-title', 'Persons Directory')
@section('page-subtitle', 'Inspect individuals linked across birth, marriage, death, and fetal death records')

@section('content')
    <form method="GET" action="{{ route('persons.index') }}" class="mb-5 flex flex-wrap items-center gap-2">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search first, middle, or last name..." class="w-72 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Search</button>
        @if ($search !== '')
            <a href="{{ route('persons.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700">Reset</a>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Full Name</th>
                    <th class="px-5 py-3">Sex</th>
                    <th class="px-5 py-3">Birth Date</th>
                    <th class="px-5 py-3">Linked Registry Entries</th>
                    <th class="px-5 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($persons as $person)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $person->fullName() }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $person->sex ?? '—' }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $person->birth_date?->format('M j, Y') ?? '—' }}</td>
                        <td class="px-5 py-3.5">{{ $person->participant_appearances_count }}</td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('persons.show', $person) }}" class="font-semibold text-blue-700 hover:underline">View Linked Records</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-slate-500">No person records found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($persons->hasPages())
        <div class="mt-4">{{ $persons->links() }}</div>
    @endif
@endsection
