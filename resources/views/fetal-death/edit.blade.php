@extends('layouts.app')

@section('title', "Edit {$record->registry_number}")
@section('page-title', "Edit Fetal Death Draft: {$record->registry_number}")
@section('page-subtitle', 'Modify draft registration details before verification')

@section('content')
    <form method="POST" action="{{ route('fetal-death.update', $record) }}" enctype="multipart/form-data">
        @method('PUT')
        @include('fetal-death._form')
    </form>
@endsection
