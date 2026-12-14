@extends('layouts.app')

@section('title', 'Fetal Death Registrations')
@section('page-title', 'Fetal Death Registrations')
@section('page-subtitle', 'Municipal Form No. 103A — Gestational, Delivery, Maternal & Medical Records')

@section('content')
    <x-registry-index-table
        :records="$records"
        route-prefix="fetal-death"
        title="Fetal Death"
        create-label="New Fetal Death"
        :search="$search"
        :status="$status"
        subject-heading="Mother Name"
    />
@endsection
