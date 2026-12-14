@extends('layouts.app')

@section('title', 'New Live Birth')
@section('page-title', 'New Live Birth Registration')
@section('page-subtitle', 'Record a new Certificate of Live Birth entry')

@section('content')
    <form method="POST" action="{{ route('birth.store') }}" enctype="multipart/form-data">
        @include('birth._form')
    </form>
@endsection
