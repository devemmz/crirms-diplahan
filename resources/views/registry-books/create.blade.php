@extends('layouts.app')

@section('title', 'New Registry Book')
@section('page-title', 'New Registry Book')
@section('page-subtitle', 'Register a new volume for civil registration numbering')

@section('content')
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <form method="POST" action="{{ route('registry-books.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-700">Registry Type</label>
                <select name="record_type_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($recordTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Registry Office</label>
                <select name="registry_office_id" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}">{{ $office->office_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Book Number</label>
                <input type="text" name="book_number" value="{{ old('book_number') }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Registry Year</label>
                <input type="number" name="registry_year" value="{{ old('registry_year', now()->year) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Status</label>
                <select name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Initial Sequence Counter</label>
                <input type="number" name="initial_counter" value="{{ old('initial_counter', 0) }}" min="0" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-700">Description</label>
                <input type="text" name="description" value="{{ old('description') }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 flex justify-end gap-3 pt-2">
                <a href="{{ route('registry-books.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</a>
                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Create Book</button>
            </div>
        </form>
    </div>
@endsection
