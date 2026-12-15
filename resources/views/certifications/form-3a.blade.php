@php
    $marriage = $record->marriageRecord;
    $groom = $record->participantByRole('GROOM');
    $bride = $record->participantByRole('BRIDE');
    $groomMother = $record->participantByRole('MOTHER', 1, 'GROOM');
    $groomFather = $record->participantByRole('FATHER', 1, 'GROOM');
    $brideMother = $record->participantByRole('MOTHER', 2, 'BRIDE');
    $brideFather = $record->participantByRole('FATHER', 2, 'BRIDE');
    $defaultIssuedTo = trim(($groom?->recorded_full_name ?? '').' / '.($bride?->recorded_full_name ?? ''), ' /') ?: 'THE REQUESTING PARTY';
@endphp
@extends('layouts.certification-form')

@section('form-title', "Civil Registry Form No. 3A — {$record->registry_number}")
@section('form-code', 'Civil Registry Form No. 3A')
@section('form-subtitle', 'Marriage-available')

@section('form-body')
    <p class="intro">
        We certify that, among others, the following facts of marriage appear in our Registry of Marriage on Page
        <span class="u-val">{{ $record->page_number ?: '___' }}</span> of book number
        <span class="u-val">{{ $record->registryBook?->book_number ?: '___' }}</span>.
    </p>

    <table class="marriage-table">
        <thead>
            <tr>
                <th></th>
                <th></th>
                <th style="text-align:center;">HUSBAND</th>
                <th style="text-align:center;">WIFE</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="m-lbl">PRN</td>
                <td class="m-colon">:</td>
                <td class="m-party">{{ $groom?->recorded_prn ?? '' }}</td>
                <td class="m-party">{{ $bride?->recorded_prn ?? '' }}</td>
            </tr>
            <tr>
                <td class="m-lbl">Name</td>
                <td class="m-colon">:</td>
                <td class="m-party" style="font-weight:bold;text-transform:uppercase;">{{ $groom?->recorded_full_name ?? '—' }}</td>
                <td class="m-party" style="font-weight:bold;text-transform:uppercase;">{{ $bride?->recorded_full_name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="m-lbl">Date of Birth/age</td>
                <td class="m-colon">:</td>
                <td class="m-party">{{ $groom?->recorded_age ? (is_numeric($groom->recorded_age) ? "{$groom->recorded_age} years old" : $groom->recorded_age) : '—' }}</td>
                <td class="m-party">{{ $bride?->recorded_age ? (is_numeric($bride->recorded_age) ? "{$bride->recorded_age} years old" : $bride->recorded_age) : '—' }}</td>
            </tr>
            <tr>
                <td class="m-lbl">Citizenship</td>
                <td class="m-colon">:</td>
                <td class="m-party">{{ $groom?->recorded_nationality ?? '—' }}</td>
                <td class="m-party">{{ $bride?->recorded_nationality ?? '—' }}</td>
            </tr>
            <tr>
                <td class="m-lbl">Civil Status</td>
                <td class="m-colon">:</td>
                <td class="m-party">{{ $groom?->recorded_civil_status ?? '—' }}</td>
                <td class="m-party">{{ $bride?->recorded_civil_status ?? '—' }}</td>
            </tr>
            <tr>
                <td class="m-lbl">Mother</td>
                <td class="m-colon">:</td>
                <td class="m-party" style="text-transform:uppercase;">{{ $groomMother?->recorded_full_name ?? '—' }}</td>
                <td class="m-party" style="text-transform:uppercase;">{{ $brideMother?->recorded_full_name ?? '—' }}</td>
            </tr>
            <tr>
                <td class="m-lbl">Father</td>
                <td class="m-colon">:</td>
                <td class="m-party" style="text-transform:uppercase;">{{ $groomFather?->recorded_full_name ?? '—' }}</td>
                <td class="m-party" style="text-transform:uppercase;">{{ $brideFather?->recorded_full_name ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    <table class="fields-table" style="margin-top:2px;">
        <tr>
            <td class="lbl" style="padding-left:5px;width:25%;">Registry Number</td>
            <td class="colon">:</td>
            <td class="val">{{ $record->official_registry_number ?: $record->registry_number }}</td>
        </tr>
        <tr>
            <td class="lbl" style="padding-left:5px;width:25%;">Date of Registration</td>
            <td class="colon">:</td>
            <td class="val">{{ $record->registration_date?->format('d F Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl" style="padding-left:5px;width:25%;">Date of Marriage</td>
            <td class="colon">:</td>
            <td class="val">{{ $marriage?->marriage_date?->format('d F Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl" style="padding-left:5px;width:25%;">Place of Marriage</td>
            <td class="colon">:</td>
            <td class="val">{{ $marriage?->marriage_place ?? '—' }}</td>
        </tr>
    </table>
@endsection
