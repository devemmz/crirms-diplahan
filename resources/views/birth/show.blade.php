@extends('layouts.app')

@section('title', "Live Birth {$record->registry_number}")
@section('page-title', "Live Birth Record: {$record->registry_number}")
@section('page-subtitle', $record->primarySubjectLabel())

@section('content')
    @php
        $birth = $record->birthRecord;
        $child = $record->participantByRole('CHILD');
        $mother = $record->participantByRole('MOTHER');
        $father = $record->participantByRole('FATHER');
    @endphp

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Child &amp; Birth Details</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Child Full Name</dt><dd class="font-semibold text-slate-900">{{ $child?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Sex at Birth</dt><dd>{{ $birth?->sex_at_birth ?? '—' }}</dd>
                    <dt class="text-slate-500">Date of Birth</dt><dd>{{ $birth?->birth_date?->format('M j, Y') ?? '—' }}</dd>
                    <dt class="text-slate-500">Time of Birth</dt><dd>{{ $birth?->birth_time ?? '—' }}</dd>
                    <dt class="text-slate-500">Place of Birth</dt><dd>{{ $birth?->birth_place ?? '—' }}</dd>
                    <dt class="text-slate-500">Type / Order</dt><dd>{{ $birth?->birth_type ?? '—' }} / {{ $birth?->birth_order ?? '—' }}</dd>
                    <dt class="text-slate-500">Registry Book</dt><dd>{{ $record->registryBook?->displayLabel() }}</dd>
                    <dt class="text-slate-500">Page / Line</dt><dd>{{ $record->page_number ?: '—' }} / {{ $record->line_number ?: '—' }}</dd>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Parents Information</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Mother</dt><dd class="font-semibold text-slate-900">{{ $mother?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Mother Details</dt><dd>{{ $mother?->recorded_nationality ?? '—' }} &bull; {{ $mother?->recorded_occupation ?? '—' }}</dd>
                    <dt class="text-slate-500">Father</dt><dd class="font-semibold text-slate-900">{{ $father?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Father Details</dt><dd>{{ $father?->recorded_nationality ?? '—' }} &bull; {{ $father?->recorded_occupation ?? '—' }}</dd>
                    <dt class="text-slate-500">Parents' Marriage</dt><dd>{{ $birth?->parents_marriage_date?->format('M j, Y') ?? '—' }} {{ $birth?->parents_marriage_place ? "({$birth->parents_marriage_place})" : '' }}</dd>
                    <dt class="text-slate-500">Encoded By</dt><dd>{{ $record->creator?->name }}</dd>
                    <dt class="text-slate-500">Verified By</dt><dd>{{ $record->verifier?->name ?? 'Pending' }}</dd>
                </dl>
            </div>
        </div>

        <x-record-workflow-panel
            :record="$record"
            :edit-route="route('birth.edit', $record)"
            :print-route="route('birth.print', $record)"
            :document-types="$documentTypes"
        />
    </div>
@endsection
