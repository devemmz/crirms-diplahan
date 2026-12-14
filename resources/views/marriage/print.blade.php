@extends('layouts.print')

@section('title', "Marriage {$record->registry_number}")
@section('doc-title', 'MARRIAGE REGISTRY RECORD SUMMARY')

@section('body')
    @php
        $marriage = $record->marriageRecord;
        $groom = $record->participantByRole('GROOM');
        $bride = $record->participantByRole('BRIDE');
    @endphp
    <table>
        <tr><th>Internal Registry Number</th><td>{{ $record->registry_number }}</td></tr>
        <tr><th>Registry Book / Page / Line</th><td>{{ $record->registryBook?->displayLabel() }} (Page {{ $record->page_number ?: '—' }}, Line {{ $record->line_number ?: '—' }})</td></tr>
        <tr><th>Registration Date &amp; Status</th><td>{{ $record->registration_date->format('F j, Y') }} — {{ $record->status->label() }}</td></tr>
        <tr><th>Groom</th><td>{{ $groom?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Bride</th><td>{{ $bride?->recorded_full_name ?? '—' }}</td></tr>
        <tr><th>Date &amp; Place of Marriage</th><td>{{ $marriage?->marriage_date?->format('F j, Y') ?? '—' }} at {{ $marriage?->marriage_place ?? '—' }}</td></tr>
        <tr><th>Solemnizing Officer</th><td>{{ $marriage?->solemnizing_officer_name ?? '—' }}</td></tr>
        <tr><th>Verified By</th><td>{{ $record->verifier?->name ?? 'Unverified' }}</td></tr>
    </table>
@endsection
