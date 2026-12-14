@extends('layouts.app')

@section('title', "Edit {$book->displayLabel()}")
@section('page-title', "Edit Registry Book: {$book->displayLabel()}")
@section('page-subtitle', $book->recordType?->name.' — '.$book->registryOffice?->office_name)

@section('content')
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
        <form method="POST" action="{{ route('registry-books.update', $book) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-medium text-slate-700">Book Number</label>
                <input type="text" name="book_number" value="{{ old('book_number', $book->book_number) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Status</label>
                <select name="status" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected($book->status === $st)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Last Sequence Number</label>
                <input type="number" name="last_number" value="{{ old('last_number', $book->counter?->last_number ?? 0) }}" min="0" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-700">Description</label>
                <input type="text" name="description" value="{{ old('description', $book->description) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="sm:col-span-2 flex justify-end gap-3 pt-2">
                <a href="{{ route('registry-books.show', $book) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</a>
                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Save Book</button>
            </div>
        </form>
    </div>
@endsection
