@extends('layouts.app')

@section('title', 'Live Birth Registrations')
@section('page-title', 'Live Birth Registrations')
@section('page-subtitle', 'Municipal Form No. 102 — Child, Parent, and Registry Book records')

@section('content')
    <x-registry-index-table
        :records="$records"
        route-prefix="birth"
        title="Live Birth"
        create-label="New Live Birth"
        :search="$search"
        :status="$status"
        subject-heading="Child Name"
    />
@endsection
