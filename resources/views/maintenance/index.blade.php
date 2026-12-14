@extends('layouts.app')

@section('title', "Maintenance — {$config['label']}")
@section('page-title', "Maintenance: {$config['label']}")
@section('page-subtitle', 'Manage database reference values used across civil registration forms')

@section('content')
    {{-- Module Tabs --}}
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach ($entities as $key => $meta)
            <a
                href="{{ route('maintenance.index', $key) }}"
                class="rounded-lg px-3.5 py-2 text-xs font-semibold transition {{ $currentEntity === $key ? 'bg-blue-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}"
            >
                {{ $meta['label'] }}
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Create Form --}}
        @can('maintenance.manage')
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Add {{ $config['label'] }} Entry</h2>
                <form method="POST" action="{{ route('maintenance.store', $currentEntity) }}" class="space-y-3">
                    @csrf
                    @if ($config['mode'] === 'simple')
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Name</label>
                            <input type="text" name="name" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @elseif ($config['mode'] === 'coded')
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Code</label>
                            <input type="text" name="code" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Name</label>
                            <input type="text" name="name" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @elseif ($config['mode'] === 'record_type')
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Code</label>
                            <input type="text" name="code" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Name</label>
                            <input type="text" name="name" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Number Prefix</label>
                            <input type="text" name="number_prefix" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                    @elseif ($config['mode'] === 'document_type')
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Code</label>
                            <input type="text" name="code" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Name</label>
                            <input type="text" name="name" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Registry Type (Optional)</label>
                            <select name="record_type_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">All Registry Types</option>
                                @foreach ($recordTypes as $rt)
                                    <option value="{{ $rt->id }}">{{ $rt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" name="is_required" value="1"> Required Document
                        </label>
                    @else
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Office Code</label>
                            <input type="text" name="office_code" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Office Name</label>
                            <input type="text" name="office_name" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Location</label>
                            <select name="location_id" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="">None</option>
                                @foreach ($locations as $loc)
                                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700">Address</label>
                            <input type="text" name="address" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @endif

                    <button type="submit" class="w-full cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                        Add Entry
                    </button>
                </form>
            </div>
        @endcan

        {{-- Listing --}}
        <div class="{{ auth()->user()?->hasPermission('maintenance.manage') ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
            <form method="GET" action="{{ route('maintenance.index', $currentEntity) }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">All</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
                <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Filter</button>
            </form>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Value / Name</th>
                            <th class="px-4 py-3">Details</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $item)
                            <tr x-data="{ editing: false }">
                                <td class="px-4 py-3 font-semibold text-slate-900">
                                    <span x-show="!editing">{{ $item->name ?? $item->office_name }}</span>
                                    @can('maintenance.manage')
                                        <form x-show="editing" x-cloak method="POST" action="{{ route('maintenance.update', [$currentEntity, $item->id]) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            @if (isset($item->code))
                                                <input type="text" name="code" value="{{ $item->code }}" class="w-28 rounded border border-slate-300 px-2 py-1 text-xs">
                                            @endif
                                            @if (isset($item->office_code))
                                                <input type="text" name="office_code" value="{{ $item->office_code }}" class="w-28 rounded border border-slate-300 px-2 py-1 text-xs">
                                                <input type="text" name="office_name" value="{{ $item->office_name }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                            @else
                                                <input type="text" name="name" value="{{ $item->name }}" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                            @endif
                                            @if (isset($item->number_prefix))
                                                <input type="text" name="number_prefix" value="{{ $item->number_prefix }}" class="w-16 rounded border border-slate-300 px-2 py-1 text-xs">
                                            @endif
                                            <button type="submit" class="cursor-pointer rounded bg-blue-700 px-2 py-1 text-xs text-white">Save</button>
                                        </form>
                                    @endcan
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $item->code ?? $item->office_code ?? '—' }}
                                    @if (isset($item->number_prefix))
                                        ({{ $item->number_prefix }})
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    @can('maintenance.manage')
                                        <button type="button" @click="editing = !editing" class="cursor-pointer font-semibold text-slate-700 hover:underline">
                                            <span x-text="editing ? 'Cancel' : 'Edit'"></span>
                                        </button>
                                        <form method="POST" action="{{ route('maintenance.toggle', [$currentEntity, $item->id]) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="cursor-pointer font-semibold text-blue-700 hover:underline">
                                                {{ $item->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div>{{ $items->links() }}</div>
            @endif
        </div>
    </div>
@endsection
