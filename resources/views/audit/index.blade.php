@extends('layouts.app')

@section('title', 'Audit Trails')
@section('page-title', 'Audit Trails & System Activity')
@section('page-subtitle', 'Immutable record of authentication, registry actions, overrides, documents, and security changes')

@section('content')
    <form method="GET" action="{{ route('audit.index') }}" class="mb-5 grid grid-cols-1 gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-6">
        <select name="module" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <option value="">All Modules</option>
            @foreach ($modules as $mod)
                <option value="{{ $mod }}" @selected(($filters['module'] ?? '') === $mod)>{{ $mod }}</option>
            @endforeach
        </select>
        <input type="text" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="Action (e.g. VERIFIED)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <select name="user_id" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
            <option value="">All Users</option>
            @foreach ($users as $u)
                <option value="{{ $u->id }}" @selected((int) ($filters['user_id'] ?? 0) === $u->id)>{{ $u->name }} ({{ $u->username }})</option>
            @endforeach
        </select>
        <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs">
        <div class="flex gap-2">
            <button type="submit" class="flex-1 cursor-pointer rounded-lg bg-blue-700 px-3 py-2 text-xs font-semibold text-white">Filter</button>
            <a href="{{ route('audit.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs text-slate-700">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Timestamp</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Module / Action</th>
                        <th class="px-4 py-3">Registry No.</th>
                        <th class="px-4 py-3">Details / Reason</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-600">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-700">{{ $log->module }}</span>
                                <span class="ml-1 font-semibold text-slate-900">{{ $log->action }}</span>
                            </td>
                            <td class="px-4 py-3 font-mono text-blue-700">{{ $log->registryRecord?->registry_number ?? '—' }}</td>
                            <td class="px-4 py-3 max-w-md text-slate-600">
                                @if ($log->reason)
                                    <div>{{ $log->reason }}</div>
                                @endif
                                @if ($log->old_values || $log->new_values)
                                    <div class="mt-0.5 truncate font-mono text-[10px] text-slate-400">
                                        {{ json_encode(['old' => $log->old_values, 'new' => $log->new_values]) }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No audit entries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($logs->hasPages())
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
@endsection
