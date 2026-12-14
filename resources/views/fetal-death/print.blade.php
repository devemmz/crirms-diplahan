@extends('layouts.print')

@section('title', "Fetal Death {$record->registry_number}")
@section('doc-title', 'FETAL DEATH REGISTRY RECORD SUMMARY')

@section('body')
    @php
        $fetal = $record->fetalDeathRecord;
        $mother = $record->participantByRole('MOTHER');
    @endphp
    <table>
        <tr><th>Internal Registry Number</th><td>{{ $record->registry_number }}</td></tr>
        <tr><th>Registry Book / Page / Line</th><td>{{ $record->registryBook?->displayLabel() }} (Page {{ $record->page_number ?: '—' }}, Line {{ $record->line_number ?: '—' }})</td></tr>
        <tr><th>Registration Date &amp; Status</th><td>{{ $record->registration_date->format('F j, Y') }} — {{ $record->status->label() }}</td></tr>
        <tr><th>Mother Name</th><td>{{ $mother?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Delivery Date &amp; Place</th><td>{{ $fetal?->delivery_date?->format('F j, Y') ?? '—' }} at {{ $fetal?->delivery_place ?? '—' }}</td></tr>
        <tr><th>Gestational Age / Weight</th><td>{{ $fetal?->gestational_age_weeks ?? '—' }} weeks / {{ $fetal?->fetus_weight_grams ?? '—' }} g</td></tr>
        <tr><th>Immediate Cause</th><td>{{ $fetal?->immediate_cause ?? '—' }}</td></tr>
        <tr><th>Verified By</th><td>{{ $record->verifier?->name ?? 'Unverified' }}</td></tr>
    </table>
@endsection
