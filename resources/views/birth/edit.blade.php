@extends('layouts.app')

@section('title', "Edit {$record->registry_number}")
@section('page-title', "Edit Live Birth Draft: {$record->registry_number}")
@section('page-subtitle', 'Modify draft registration details before verification')

@section('content')
    <form method="POST" action="{{ route('birth.update', $record) }}" enctype="multipart/form-data">
        @method('PUT')
        @include('birth._form')
    </form>
@endsection
