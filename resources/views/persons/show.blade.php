@extends('layouts.app')

@section('title', $person->fullName())
@section('page-title', $person->fullName())
@section('page-subtitle', 'Linked Civil Registry Records & Manual Matching')

@section('content')
    <div class="mb-4">
        <a href="{{ route('persons.index') }}" class="text-sm font-medium text-blue-700 hover:underline">&larr; Back to Persons</a>
    </div>

    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-slate-700">Master Person Summary</h2>
            <dl class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-4">
                <div><dt class="text-slate-500">First Name</dt><dd class="font-semibold">{{ $person->first_name }}</dd></div>
                <div><dt class="text-slate-500">Middle Name</dt><dd class="font-semibold">{{ $person->middle_name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Last Name</dt><dd class="font-semibold">{{ $person->last_name }}</dd></div>
                <div><dt class="text-slate-500">Sex / Birth Date</dt><dd>{{ $person->sex ?? '—' }} / {{ $person->birth_date?->format('M j, Y') ?? '—' }}</dd></div>
            </dl>
            <p class="mt-3 text-[11px] text-slate-500">
                Historical snapshots recorded on individual certificates remain preserved and are never overwritten by master person data.
            </p>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Linked Registry Appearances</h2>
            </div>
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Registry No.</th>
                        <th class="px-5 py-3">Registry Type</th>
                        <th class="px-5 py-3">Role in Record</th>
                        <th class="px-5 py-3">Recorded Full Name (Snapshot)</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($appearances as $item)
                        @php
                            $prefix = $item->registryRecord?->recordType?->code === 'FETAL_DEATH'
                                ? 'fetal-death'
                                : strtolower($item->registryRecord?->recordType?->code ?? 'birth');
                        @endphp
                        <tr>
                            <td class="px-5 py-3 font-mono font-semibold text-blue-700">
                                <a href="{{ route("{$prefix}.show", $item->registryRecord) }}" class="hover:underline">
                                    {{ $item->registryRecord?->registry_number }}
                                </a>
                            </td>
                            <td class="px-5 py-3">{{ $item->registryRecord?->recordType?->name }}</td>
                            <td class="px-5 py-3">{{ $item->participantRole?->name }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $item->recorded_full_name }}</td>
                            <td class="px-5 py-3">{{ $item->registryRecord?->status->label() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No linked registry appearances.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (auth()->user()?->hasPermission('persons.manage') && $unlinkedParticipants->isNotEmpty())
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-2 text-sm font-semibold text-slate-900">Manual Person Matching</h2>
                <p class="mb-4 text-xs text-slate-500">Review unlinked participant entries sharing surname "{{ $person->last_name }}" and link explicitly when verified.</p>
                <form method="POST" action="{{ route('persons.link', $person) }}" class="flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <select name="record_participant_id" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        @foreach ($unlinkedParticipants as $cand)
                            <option value="{{ $cand->id }}">
                                {{ $cand->recorded_full_name }} ({{ $cand->participantRole?->name }} — {{ $cand->registryRecord?->registry_number }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">
                        Link Participant
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
