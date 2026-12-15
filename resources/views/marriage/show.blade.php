@extends('layouts.app')

@section('title', "Marriage {$record->registry_number}")
@section('page-title', "Marriage Record: {$record->registry_number}")
@section('page-subtitle', $record->primarySubjectLabel())

@section('content')
    @php
        $marriage = $record->marriageRecord;
        $groom = $record->participantByRole('GROOM');
        $bride = $record->participantByRole('BRIDE');
        $groomMother = $record->participantByRole('MOTHER', 1, 'GROOM');
        $groomFather = $record->participantByRole('FATHER', 1, 'GROOM');
        $brideMother = $record->participantByRole('MOTHER', 2, 'BRIDE');
        $brideFather = $record->participantByRole('FATHER', 2, 'BRIDE');
    @endphp

    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Contracting Parties</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Groom (PRN)</dt><dd class="font-semibold text-slate-900">{{ $groom?->recorded_full_name ?? '—' }} {{ $groom?->recorded_prn ? "({$groom->recorded_prn})" : '' }}</dd>
                    <dt class="text-slate-500">Groom Civil Status / Age</dt><dd>{{ $groom?->recorded_civil_status ?? '—' }} / {{ $groom?->recorded_age ?? '—' }}</dd>
                    <dt class="text-slate-500">Groom Parents</dt><dd>{{ $groomMother?->recorded_full_name ?? '—' }} &amp; {{ $groomFather?->recorded_full_name ?? '—' }}</dd>
                    <dt class="text-slate-500">Bride (PRN)</dt><dd class="font-semibold text-slate-900">{{ $bride?->recorded_full_name ?? '—' }} {{ $bride?->recorded_prn ? "({$bride->recorded_prn})" : '' }}</dd>
                    <dt class="text-slate-500">Bride Civil Status / Age</dt><dd>{{ $bride?->recorded_civil_status ?? '—' }} / {{ $bride?->recorded_age ?? '—' }}</dd>
                    <dt class="text-slate-500">Bride Parents</dt><dd>{{ $brideMother?->recorded_full_name ?? '—' }} &amp; {{ $brideFather?->recorded_full_name ?? '—' }}</dd>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <h2 class="mb-3 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">Ceremony &amp; Registry</h2>
                <dl class="grid grid-cols-2 gap-y-2 text-xs">
                    <dt class="text-slate-500">Marriage Date</dt><dd>{{ $marriage?->marriage_date?->format('M j, Y') ?? '—' }}</dd>
                    <dt class="text-slate-500">Marriage Place</dt><dd>{{ $marriage?->marriage_place ?? '—' }}</dd>
                    <dt class="text-slate-500">Solemnizing Officer</dt><dd>{{ $marriage?->solemnizing_officer_name ?? '—' }} {{ $marriage?->solemnizing_officer_title ? "({$marriage->solemnizing_officer_title})" : '' }}</dd>
                    <dt class="text-slate-500">Registry Book</dt><dd>{{ $record->registryBook?->displayLabel() }}</dd>
                    <dt class="text-slate-500">Verified By</dt><dd>{{ $record->verifier?->name ?? 'Pending' }}</dd>
                </dl>
            </div>
        </div>

        <x-record-workflow-panel
            :record="$record"
            :edit-route="route('marriage.edit', $record)"
            :print-route="route('marriage.print', $record)"
            :document-types="$documentTypes"
        />
    </div>
@endsection
