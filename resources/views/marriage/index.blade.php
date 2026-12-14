@extends('layouts.app')

@section('title', 'Marriage Registrations')
@section('page-title', 'Marriage Registrations')
@section('page-subtitle', 'Municipal Form No. 97 — Groom, Bride, Solemnizing Officer & Consents')

@section('content')
    <x-registry-index-table
        :records="$records"
        route-prefix="marriage"
        title="Marriage"
        create-label="New Marriage"
        :search="$search"
        :status="$status"
        subject-heading="Contracting Parties"
    />
@endsection
