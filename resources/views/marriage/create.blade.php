@extends('layouts.app')

@section('title', 'New Marriage Registration')
@section('page-title', 'New Marriage Registration')
@section('page-subtitle', 'Record a new Certificate of Marriage entry')

@section('content')
    <form method="POST" action="{{ route('marriage.store') }}" enctype="multipart/form-data">
        @include('marriage._form')
    </form>
@endsection
