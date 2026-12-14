@props(['records', 'routePrefix', 'title', 'createLabel', 'search', 'status', 'subjectHeading' => 'Primary Subject'])

<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="GET" action="{{ route("{$routePrefix}.index") }}" class="flex flex-wrap items-center gap-2">
        <input
            type="search"
            name="search"
            value="{{ $search }}"
            placeholder="Search registry no. or name..."
            class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none"
        >
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">All Statuses</option>
            @foreach (\App\Enums\RecordStatus::cases() as $case)
                <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-900">Filter</button>
        @if ($search !== '' || $status !== '')
            <a href="{{ route("{$routePrefix}.index") }}" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Reset</a>
        @endif
    </form>

    @can('create', \App\Models\RegistryRecord::class)
        <a href="{{ route("{$routePrefix}.create") }}" class="inline-flex items-center justify-center rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-800">
            + {{ $createLabel }}
        </a>
    @endcan
</div>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
            <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Registry No.</th>
                    <th class="px-5 py-3">{{ $subjectHeading }}</th>
                    <th class="px-5 py-3">Registration Date</th>
                    <th class="px-5 py-3">Registry Book</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($records as $record)
                    @php($targetUrl = $record->isEditableDraft() && auth()->user()?->can('update', $record) ? route("{$routePrefix}.edit", $record) : route("{$routePrefix}.show", $record))
                    <tr ondblclick="window.location='{{ $targetUrl }}'" class="cursor-pointer hover:bg-blue-50/50" title="Double-click to open">
                        <td class="px-5 py-3.5 font-mono font-semibold text-slate-900">{{ $record->registry_number }}</td>
                        <td class="px-5 py-3.5 font-medium text-slate-900">{{ $record->primarySubjectLabel() }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $record->registration_date->format('M j, Y') }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $record->registryBook?->displayLabel() }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 {{ $record->status->badgeClass() }}">
                                {{ $record->status->label() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right space-x-2">
                            <a href="{{ route("{$routePrefix}.show", $record) }}" class="font-semibold text-blue-700 hover:underline">View</a>
                            @can('update', $record)
                                <a href="{{ route("{$routePrefix}.edit", $record) }}" class="font-semibold text-slate-700 hover:underline">Edit</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500">
                            No {{ strtolower($title) }} records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($records->hasPages())
    <div class="mt-4">
        {{ $records->links() }}
    </div>
@endif
