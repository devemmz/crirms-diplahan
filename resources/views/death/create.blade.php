@extends('layouts.app')

@section('title', 'New Death Registration')
@section('page-title', 'New Death Registration')
@section('page-subtitle', 'Record a new Certificate of Death entry')

@section('content')
    <form method="POST" action="{{ route('death.store') }}" enctype="multipart/form-data">
        @include('death._form')
    </form>
@endsection
