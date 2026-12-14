@extends('layouts.app')

@section('title', "Edit {$record->registry_number}")
@section('page-title', "Edit Death Draft: {$record->registry_number}")
@section('page-subtitle', 'Modify draft registration details before verification')

@section('content')
    <form method="POST" action="{{ route('death.update', $record) }}" enctype="multipart/form-data">
        @method('PUT')
        @include('death._form')
    </form>
@endsection
