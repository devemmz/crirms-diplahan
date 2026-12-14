@extends('layouts.print')

@section('title', "Live Birth {$record->registry_number}")
@section('doc-title', 'LIVE BIRTH REGISTRY RECORD SUMMARY')

@section('body')
    @php
        $birth = $record->birthRecord;
        $child = $record->participantByRole('CHILD');
        $mother = $record->participantByRole('MOTHER');
        $father = $record->participantByRole('FATHER');
    @endphp
    <table>
        <tr><th>Internal Registry Number</th><td>{{ $record->registry_number }}</td></tr>
        <tr><th>Official Registry Number</th><td>{{ $record->official_registry_number ?? '—' }}</td></tr>
        <tr><th>Registry Book / Page / Line</th><td>{{ $record->registryBook?->displayLabel() }} (Page {{ $record->page_number ?: '—' }}, Line {{ $record->line_number ?: '—' }})</td></tr>
        <tr><th>Registration Date &amp; Status</th><td>{{ $record->registration_date->format('F j, Y') }} — {{ $record->status->label() }}</td></tr>
        <tr><th>Child Name</th><td>{{ $child?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Sex / Date / Time of Birth</th><td>{{ $birth?->sex_at_birth ?? '—' }} / {{ $birth?->birth_date?->format('F j, Y') ?? '—' }} {{ $birth?->birth_time ?? '' }}</td></tr>
        <tr><th>Place of Birth</th><td>{{ $birth?->birth_place ?? '—' }}</td></tr>
        <tr><th>Mother</th><td>{{ $mother?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Father</th><td>{{ $father?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Verified By</th><td>{{ $record->verifier?->name ?? 'Unverified' }} {{ $record->verified_at ? '('.$record->verified_at->format('M j, Y').')' : '' }}</td></tr>
    </table>
@endsection
