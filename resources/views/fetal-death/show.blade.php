@extends('layouts.app')

@section('title', "Fetal Death {$record->registry_number}")
@section('page-title', "Fetal Death Record: {$record->registry_number}")
@section('page-subtitle', $record->primarySubjectLabel())

@section('content')
    @php
        $fetal = $record->fetalDeathRecord;
        $mother = $record->participantByRole('MOTHER');
        $father = $record->participantByRole('FATHER');
    @endphp

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Fetal &amp; Delivery Details</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Sex / Type</dt><dd>{{ $fetal?->fetus_sex ?? '—' }} / {{ $fetal?->type_of_delivery ?? '—' }}</dd>
                    <dt class="text-slate-500">Delivery Date</dt><dd>{{ $fetal?->delivery_date?->format('M j, Y') ?? '—' }}</dd>
                    <dt class="text-slate-500">Delivery Place</dt><dd>{{ $fetal?->delivery_place ?? '—' }}</dd>
                    <dt class="text-slate-500">Gestational Age</dt><dd>{{ $fetal?->gestational_age_weeks ? $fetal->gestational_age_weeks.' weeks' : '—' }}</dd>
                    <dt class="text-slate-500">Weight</dt><dd>{{ $fetal?->fetus_weight_grams ? $fetal->fetus_weight_grams.' g' : '—' }}</dd>
                    <dt class="text-slate-500">When Fetus Died</dt><dd>{{ $fetal?->when_fetus_died ?? '—' }}</dd>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Parents &amp; Medical Cause</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Mother</dt><dd class="font-semibold text-slate-900">{{ $mother?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Father</dt><dd>{{ $father?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Immediate Cause</dt><dd>{{ $fetal?->immediate_cause ?? '—' }}</dd>
                    <dt class="text-slate-500">Maternal Condition</dt><dd>{{ $fetal?->maternal_condition ?? '—' }}</dd>
                    <dt class="text-slate-500">Certifying Officer</dt><dd>{{ $fetal?->certifying_officer_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Verified By</dt><dd>{{ $record->verifier?->name ?? 'Pending' }}</dd>
                </dl>
            </div>
        </div>

        <x-record-workflow-panel
            :record="$record"
            :edit-route="route('fetal-death.edit', $record)"
            :print-route="route('fetal-death.print', $record)"
            :document-types="$documentTypes"
        />
    </div>
@endsection
