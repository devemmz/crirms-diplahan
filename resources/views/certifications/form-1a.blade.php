@php
    $birth = $record->birthRecord;
    $child = $record->participantByRole('CHILD');
    $mother = $record->participantByRole('MOTHER');
    $father = $record->participantByRole('FATHER');
    $defaultIssuedTo = $child?->recorded_full_name ?: 'THE REQUESTING PARTY';
@endphp
@extends('layouts.certification-form')

@section('form-title', "Registry Form No. 1A — {$record->registry_number}")
@section('form-code', 'Registry Form No. 1A')
@section('form-subtitle', 'Birth-Available')
@section('show-region', '1')

@section('form-body')
    <p class="intro">
        We certify that, among others, the following facts of birth appear in our Register of Births on page
        <span class="u-val">{{ $record->page_number ?: '___' }}</span> of book number
        <span class="u-val">{{ $record->registryBook?->book_number ?: '___' }}</span>.
    </p>

    <table class="fields-table">
        <tr>
            <td class="lbl">Registry No.</td>
            <td class="colon">:</td>
            <td class="val">{{ $record->official_registry_number ?: $record->registry_number }}</td>
        </tr>
        <tr>
            <td class="lbl">Date of Registration</td>
            <td class="colon">:</td>
            <td class="val">{{ $record->registration_date?->format('F d, Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Name of Child</td>
            <td class="colon">:</td>
            <td class="val-bold">{{ $child?->recorded_full_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Sex</td>
            <td class="colon">:</td>
            <td class="val">{{ $birth?->sex_at_birth ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Date of Birth</td>
            <td class="colon">:</td>
            <td class="val">{{ $birth?->birth_date?->format('d F Y') ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Place of Birth</td>
            <td class="colon">:</td>
            <td class="val">{{ $birth?->birth_place ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Name of Mother</td>
            <td class="colon">:</td>
            <td class="val-bold">{{ $mother?->recorded_full_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Citizenship</td>
            <td class="colon">:</td>
            <td class="val">{{ $mother?->recorded_nationality ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Name of Father</td>
            <td class="colon">:</td>
            <td class="val-bold">{{ $father?->recorded_full_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Citizenship</td>
            <td class="colon">:</td>
            <td class="val">{{ $father?->recorded_nationality ?? '—' }}</td>
        </tr>
        <tr>
            <td class="lbl">Date of Marriage of Parents</td>
            <td class="colon">:</td>
            <td class="val">{{ $birth?->parents_marriage_date?->format('F d, Y') ?? 'Not Stated' }}</td>
        </tr>
        <tr>
            <td class="lbl">Place of Marriage of Parent</td>
            <td class="colon">:</td>
            <td class="val">{{ $birth?->parents_marriage_place ?? 'Not Stated' }}</td>
        </tr>
    </table>
@endsection
