@extends('layouts.app')

@section('title', 'New Fetal Death')
@section('page-title', 'New Fetal Death Registration')
@section('page-subtitle', 'Record a new Certificate of Fetal Death entry')

@section('content')
    <form method="POST" action="{{ route('fetal-death.store') }}" enctype="multipart/form-data">
        @include('fetal-death._form')
    </form>
@endsection
