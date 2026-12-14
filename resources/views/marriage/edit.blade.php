@extends('layouts.app')

@section('title', "Edit {$record->registry_number}")
@section('page-title', "Edit Marriage Draft: {$record->registry_number}")
@section('page-subtitle', 'Modify draft registration details before verification')

@section('content')
    <form method="POST" action="{{ route('marriage.update', $record) }}" enctype="multipart/form-data">
        @method('PUT')
        @include('marriage._form')
    </form>
@endsection
