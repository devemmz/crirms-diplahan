@php
    $death = $record->deathRecord;
    $deceased = $record->participantByRole('DECEASED');
    $informant = $record->participantByRole('INFORMANT');
    $defaultIssuedTo = $informant?->recorded_full_name ?: ($deceased?->recorded_full_name ?: 'THE REQUESTING PARTY');
@endphp
@extends('layouts.certification-form')

@section('form-title', "Civil Registry Form No. 2A — {$record->registry_number}")
@section('form-code', 'Civil Registry Form No. 2A')
@section('form-subtitle', 'Death-available')
@section('show-region', '1')

@section('form-body')
    <p class="intro">
        We certify that, among others, the following facts of death appear in our Register of Death of Page
        <span class="u-val">{{ $record->page_number ?: '___' }}</span> of book number
        <span class="u-val">{{ $record->registryBook?->book_number ?: '___' }}</span>.
    </p>

    <table class="fields-table">
        <tr>
            <td class="lbl">Registry Number</td>
            <td class="colon">:</td>
            <td class="val">{{ $record->official_registry_number ?: $record->registry_number }}</td>
        </tr>
        <tr>
            <td class="lbl">PRN</td>
            <td class="colon">:</td>
            <td class="val">{{ $deceased?->recorded_prn ?? '' }}</td>
        </tr>
        <tr>
            <td class="lbl">Date of Registration</td>
            <td class="colon">:</td>
            <td class="val">{{ $record->registration_date?->format('F d, Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Name of Deceased</td>
            <td class="colon">:</td>
            <td class="val-bold">{{ $deceased?->recorded_full_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Sex</td>
            <td class="colon">:</td>
            <td class="val">{{ $deceased?->recorded_sex ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Age</td>
            <td class="colon">:</td>
            <td class="val">
                @if ($death?->age_years !== null)
                    {{ $death->age_years }}
                @elseif ($death?->age_months !== null)
                    {{ $death->age_months }} months
                @elseif ($death?->age_days !== null)
                    {{ $death->age_days }} days
                @else
                    —
                @endif
            </td>
        </tr>
        <tr>
            <td class="lbl">Civil Status</td>
            <td class="colon">:</td>
            <td class="val">{{ $death?->civil_status ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Date of Death</td>
            <td class="colon">:</td>
            <td class="val">{{ $death?->death_date?->format('d F Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Place of Death</td>
            <td class="colon">:</td>
            <td class="val">{{ $death?->death_place ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Cause of Death</td>
            <td class="colon">:</td>
            <td class="val">{{ $death?->immediate_cause ?: ($death?->underlying_cause ?: '—') }}</td>
        </tr>
    </table>
@endsection
