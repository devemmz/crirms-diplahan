@extends('layouts.app')

@section('title', 'Death Registrations')
@section('page-title', 'Death Registrations')
@section('page-subtitle', 'Municipal Form No. 103 — Deceased, Medical Certification & Informant')

@section('content')
    <x-registry-index-table
        :records="$records"
        route-prefix="death"
        title="Death"
        create-label="New Death Record"
        :search="$search"
        :status="$status"
        subject-heading="Deceased Name"
    />
@endsection
