@extends('layouts.app')

@section('title', $book->displayLabel())
@section('page-title', "{$book->recordType?->name} — {$book->displayLabel()}")
@section('page-subtitle', $book->registryOffice?->office_name)

@section('content')
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs text-slate-500">Status</div>
            <div class="mt-1 text-lg font-bold text-slate-900">{{ $book->status->label() }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs text-slate-500">Records in Book</div>
            <div class="mt-1 text-lg font-bold text-slate-900">{{ $records->total() }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs text-slate-500">Last Sequence No.</div>
            <div class="mt-1 font-mono text-lg font-bold text-blue-700">{{ $book->counter?->last_number ?? 0 }}</div>
        </div>
        <div class="flex items-center justify-end gap-2">
            @can('books.manage')
                <a href="{{ route('registry-books.edit', $book) }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Manage Book</a>
            @endcan
        </div>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Registry No.</th>
                    <th class="px-5 py-3">Subject</th>
                    <th class="px-5 py-3">Page / Line</th>
                    <th class="px-5 py-3">Registration Date</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($records as $record)
                    <tr>
                        <td class="px-5 py-3 font-mono font-semibold text-blue-700">
                            <a href="{{ route(($record->recordType?->code === 'FETAL_DEATH' ? 'fetal-death' : strtolower($record->recordType?->code ?? 'birth')).'.show', $record) }}" class="hover:underline">
                                {{ $record->registry_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3 font-medium text-slate-900">{{ $record->primarySubjectLabel() }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $record->page_number ?: '—' }} / {{ $record->line_number ?: '—' }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $record->registration_date->format('M j, Y') }}</td>
                        <td class="px-5 py-3">{{ $record->status->label() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-500">No records filed in this book yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
