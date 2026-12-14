@extends('layouts.app')

@section('title', 'Location Maintenance')
@section('page-title', 'Hierarchical Locations (PSGC)')
@section('page-subtitle', 'Country, Region, Province, City/Municipality, and Barangay reference data')

@section('content')
    <div class="space-y-6">
        {{-- Dependent Location Explorer via Fetch API --}}
        <div
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
            x-data="{
                countries: [], regions: [], provinces: [], cities: [], barangays: [],
                async loadChildren(parentId, target) {
                    const res = await fetch('{{ route('locations.children') }}?parent_id=' + (parentId || 0));
                    this[target] = await res.json();
                }
            }"
            x-init="loadChildren(0, 'countries')"
        >
            <h2 class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-600">PSGC Location Hierarchy Browser</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                <select @change="loadChildren($event.target.value, 'regions'); provinces=[]; cities=[]; barangays=[]" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">Country</option>
                    <template x-for="item in countries" :key="item.id">
                        <option :value="item.id" x-text="item.name"></option>
                    </template>
                </select>
                <select @change="loadChildren($event.target.value, 'provinces'); cities=[]; barangays=[]" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">Region</option>
                    <template x-for="item in regions" :key="item.id">
                        <option :value="item.id" x-text="item.name"></option>
                    </template>
                </select>
                <select @change="loadChildren($event.target.value, 'cities'); barangays=[]" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">Province</option>
                    <template x-for="item in provinces" :key="item.id">
                        <option :value="item.id" x-text="item.name"></option>
                    </template>
                </select>
                <select @change="loadChildren($event.target.value, 'barangays')" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">City / Municipality</option>
                    <template x-for="item in cities" :key="item.id">
                        <option :value="item.id" x-text="item.name"></option>
                    </template>
                </select>
                <select class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <option value="">Barangay</option>
                    <template x-for="item in barangays" :key="item.id">
                        <option :value="item.id" x-text="item.name"></option>
                    </template>
                </select>
            </div>
        </div>

        @can('locations.manage')
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <form method="POST" action="{{ route('locations.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    @csrf
                    <h3 class="mb-3 text-sm font-semibold text-slate-900">Add Location</h3>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <input type="text" name="psgc_code" placeholder="PSGC Code (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        <input type="text" name="name" required placeholder="Location Name" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        <select name="location_type" required class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            @foreach ($locationTypes as $lt)
                                <option value="{{ $lt->value }}">{{ $lt->label() }}</option>
                            @endforeach
                        </select>
                        <select name="parent_location_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                            <option value="">No Parent (Root)</option>
                            @foreach ($parentOptions as $parent)
                                <option value="{{ $parent->id }}">{{ $parent->name }} ({{ $parent->location_type->label() }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="mt-3 cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-800">Add Location</button>
                </form>

                <form method="POST" action="{{ route('locations.import') }}" enctype="multipart/form-data" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                    @csrf
                    <h3 class="mb-2 text-sm font-semibold text-slate-900">Import Official Geographic CSV</h3>
                    <p class="mb-3 text-xs text-slate-500">CSV columns: <code>psgc_code,name,location_type,parent_psgc_code</code></p>
                    <input type="file" name="csv_file" accept=".csv,.txt" required class="block w-full text-xs text-slate-600">
                    <button type="submit" class="mt-3 cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">Import CSV</button>
                </form>
            </div>
        @endcan

        <form method="GET" action="{{ route('locations.index') }}" class="flex flex-wrap items-center gap-2">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search location or PSGC code..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <select name="location_type" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">All Levels</option>
                @foreach ($locationTypes as $lt)
                    <option value="{{ $lt->value }}" @selected($type === $lt->value)>{{ $lt->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Filter</button>
        </form>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">PSGC Code</th>
                        <th class="px-5 py-3">Name</th>
                        <th class="px-5 py-3">Level</th>
                        <th class="px-5 py-3">Parent</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($locations as $loc)
                        <tr>
                            <td class="px-5 py-3 font-mono text-slate-600">{{ $loc->psgc_code ?? '—' }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $loc->name }}</td>
                            <td class="px-5 py-3">{{ $loc->location_type->label() }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $loc->parent?->name ?? '—' }}</td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $loc->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $loc->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                @can('locations.manage')
                                    <form method="POST" action="{{ route('locations.toggle', $loc) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="cursor-pointer font-semibold text-blue-700 hover:underline">
                                            {{ $loc->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($locations->hasPages())
            <div>{{ $locations->links() }}</div>
        @endif
    </div>
@endsection
