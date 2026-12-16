@extends('layouts.app')

@section('title', 'System Settings')
@section('page-title', 'System Settings & Licensing')
@section('page-subtitle', 'Configure LGU identity, numbering padding, document limits, security thresholds, and licensing')

@section('content')
    <div class="space-y-8">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            @foreach ($settings as $group => $items)
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                    <h2 class="mb-4 border-b border-slate-100 pb-2 text-sm font-semibold uppercase tracking-wider text-slate-700">
                        {{ ucfirst($group) }} Settings
                    </h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($items as $setting)
                            <div>
                                <label for="setting_{{ $setting->id }}" class="block text-xs font-semibold text-slate-700">
                                    {{ $setting->description ?: $setting->setting_key }}
                                </label>
                                <input
                                    id="setting_{{ $setting->id }}"
                                    type="text"
                                    name="settings[{{ $setting->setting_key }}]"
                                    value="{{ $setting->setting_value }}"
                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                >
                                <span class="font-mono text-[10px] text-slate-400">{{ $setting->setting_key }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex justify-end">
                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                    Save Configuration
                </button>
            </div>
        </form>

        {{-- Deployment Licensing Module (Managed Exclusively by Super Admin) --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-700">Deployment License Records</h2>
                @cannot('licenses.manage')
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-medium text-slate-600">
                        Managed exclusively by Super Admin (DEVEMMZ)
                    </span>
                @endcannot
            </div>

            <div class="mb-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2">License Key</th>
                            <th class="px-4 py-2">Type</th>
                            <th class="px-4 py-2">Licensed To</th>
                            <th class="px-4 py-2">Activation / Expiration</th>
                            <th class="px-4 py-2">Status</th>
                            @can('licenses.manage')
                                <th class="px-4 py-2 text-right">Manage</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($licenses as $lic)
                            <tr>
                                <td class="px-4 py-2 font-mono font-semibold">{{ $lic->license_key }}</td>
                                <td class="px-4 py-2">{{ $lic->license_type }}</td>
                                <td class="px-4 py-2">{{ $lic->licensed_to }}</td>
                                <td class="px-4 py-2">{{ $lic->activation_date?->format('Y-m-d') }} &rarr; {{ $lic->expiration_date?->format('Y-m-d') ?? 'Lifetime' }}</td>
                                <td class="px-4 py-2 font-semibold">{{ $lic->activation_status }}</td>
                                @can('licenses.manage')
                                    <td class="px-4 py-2 text-right">
                                        <form method="POST" action="{{ route('settings.licenses.status', $lic) }}" class="inline-flex items-center gap-1">
                                            @csrf
                                            <select name="activation_status" class="rounded border border-slate-300 px-2 py-1 text-[11px]">
                                                @foreach (['ACTIVE', 'EXPIRED', 'INACTIVE'] as $st)
                                                    <option value="{{ $st }}" @selected($lic->activation_status === $st)>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="cursor-pointer rounded bg-blue-700 px-2 py-1 text-[11px] font-semibold text-white hover:bg-blue-800">Update</button>
                                        </form>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @can('licenses.manage')
                <form method="POST" action="{{ route('settings.licenses.store') }}" class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-3">
                    @csrf
                    <input type="text" name="license_key" required placeholder="License Key" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <select name="license_type" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        <option value="LIFETIME">LIFETIME</option>
                        <option value="TRIAL">TRIAL</option>
                    </select>
                    <input type="text" name="licensed_to" required placeholder="Licensed To (LGU)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <input type="date" name="activation_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <input type="date" name="expiration_date" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                    <select name="activation_status" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="EXPIRED">EXPIRED</option>
                        <option value="INACTIVE">INACTIVE</option>
                    </select>
                    <div class="sm:col-span-3">
                        <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white">Add License Entry</button>
                    </div>
                </form>
            @endcan
        </div>
    </div>
@endsection
