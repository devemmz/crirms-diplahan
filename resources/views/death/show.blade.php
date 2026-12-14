@extends('layouts.app')

@section('title', "Death {$record->registry_number}")
@section('page-title', "Death Record: {$record->registry_number}")
@section('page-subtitle', $record->primarySubjectLabel())

@section('content')
    @php
        $death = $record->deathRecord;
        $deceased = $record->participantByRole('DECEASED');
    @endphp

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Deceased &amp; Event Details</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Deceased Full Name</dt><dd class="font-semibold text-slate-900">{{ $deceased?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Sex / Civil Status</dt><dd>{{ $deceased?->recorded_sex ?? '—' }} / {{ $death?->civil_status ?? '—' }}</dd>
                    <dt class="text-slate-500">Date of Death</dt><dd>{{ $death?->death_date?->format('M j, Y') ?? '—' }} {{ $death?->death_time ?? '' }}</dd>
                    <dt class="text-slate-500">Place of Death</dt><dd>{{ $death?->death_place ?? '—' }}</dd>
                    <dt class="text-slate-500">Age at Death</dt><dd>{{ $death?->age_years ?? 0 }}y {{ $death?->age_months ?? 0 }}m {{ $death?->age_days ?? 0 }}d</dd>
                    <dt class="text-slate-500">Usual Residence</dt><dd>{{ $death?->usual_residence ?? '—' }}</dd>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Medical Certification</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Immediate Cause</dt><dd>{{ $death?->immediate_cause ?? '—' }}</dd>
                    <dt class="text-slate-500">Antecedent Cause</dt><dd>{{ $death?->antecedent_cause ?? '—' }}</dd>
                    <dt class="text-slate-500">Underlying Cause</dt><dd>{{ $death?->underlying_cause ?? '—' }}</dd>
                    <dt class="text-slate-500">Certifying Officer</dt><dd>{{ $death?->certifying_officer_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Registry Book</dt><dd>{{ $record->registryBook?->displayLabel() }}</dd>
                    <dt class="text-slate-500">Verified By</dt><dd>{{ $record->verifier?->name ?? 'Pending' }}</dd>
                </dl>
            </div>
        </div>

        <x-record-workflow-panel
            :record="$record"
            :edit-route="route('death.edit', $record)"
            :print-route="route('death.print', $record)"
            :document-types="$documentTypes"
        />
    </div>
@endsection
