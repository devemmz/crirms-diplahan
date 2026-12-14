@extends('layouts.print')

@section('title', "Death {$record->registry_number}")
@section('doc-title', 'DEATH REGISTRY RECORD SUMMARY')

@section('body')
    @php
        $death = $record->deathRecord;
        $deceased = $record->participantByRole('DECEASED');
    @endphp
    <table>
        <tr><th>Internal Registry Number</th><td>{{ $record->registry_number }}</td></tr>
        <tr><th>Registry Book / Page / Line</th><td>{{ $record->registryBook?->displayLabel() }} (Page {{ $record->page_number ?: '—' }}, Line {{ $record->line_number ?: '—' }})</td></tr>
        <tr><th>Registration Date &amp; Status</th><td>{{ $record->registration_date->format('F j, Y') }} — {{ $record->status->label() }}</td></tr>
        <tr><th>Deceased Name</th><td>{{ $deceased?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Date &amp; Place of Death</th><td>{{ $death?->death_date?->format('F j, Y') ?? '—' }} at {{ $death?->death_place ?? '—' }}</td></tr>
        <tr><th>Immediate / Underlying Cause</th><td>{{ $death?->immediate_cause ?? '—' }} / {{ $death?->underlying_cause ?? '—' }}</td></tr>
        <tr><th>Certifying Officer</th><td>{{ $death?->certifying_officer_name ?? '—' }}</td></tr>
        <tr><th>Verified By</th><td>{{ $record->verifier?->name ?? 'Unverified' }}</td></tr>
    </table>
@endsection
