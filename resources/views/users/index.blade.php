@extends('layouts.app')

@section('title', 'Users & Security')
@section('page-title', 'Users & Role-Based Access Control')
@section('page-subtitle', 'Manage LGU user accounts, active status, lockouts, and role permissions')

@section('content')
    <div class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('users.index') }}" class="flex items-center gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search name or username..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <button type="submit" class="cursor-pointer rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white">Filter</button>
            </form>

            <a href="{{ route('users.create') }}" class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                + Create User
            </a>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Username</th>
                        <th class="px-5 py-3">Full Name</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Last Login</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $account)
                        <tr>
                            <td class="px-5 py-3 font-mono font-semibold text-slate-900">{{ $account->username }}</td>
                            <td class="px-5 py-3">{{ $account->name }}</td>
                            <td class="px-5 py-3 text-blue-700 font-medium">{{ $account->role?->name ?? 'None' }}</td>
                            <td class="px-5 py-3">
                                @if ($account->isLocked())
                                    <span class="rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-700">Locked</span>
                                @elseif ($account->is_active)
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700">Active</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-500">Inactive</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-500">{{ $account->last_login_at?->format('M j, Y H:i') ?? 'Never' }}</td>
                            <td class="px-5 py-3 text-right space-x-2">
                                @if ($account->role?->name !== 'Super Admin' || auth()->user()?->isSuperAdmin())
                                    <a href="{{ route('users.edit', $account) }}" class="font-semibold text-blue-700 hover:underline">Edit</a>
                                    @if ($account->isLocked())
                                        <form method="POST" action="{{ route('users.unlock', $account) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="cursor-pointer font-semibold text-amber-700 hover:underline">Unlock</button>
                                        </form>
                                    @endif
                                    @if (auth()->id() !== $account->id)
                                        <form method="POST" action="{{ route('users.toggle', $account) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="cursor-pointer font-semibold text-slate-700 hover:underline">
                                                {{ $account->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-500">Protected</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Role Permission Matrix --}}
        <div class="space-y-4">
            <h2 class="text-base font-bold text-slate-900">Role Permission Matrix</h2>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach ($roles as $role)
                    <form method="POST" action="{{ route('roles.permissions.update', $role) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        @csrf
                        @method('PUT')
                        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $role->name }}</h3>
                                <p class="text-[11px] text-slate-500">{{ $role->description }}</p>
                            </div>
                            <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-800">Save</button>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-xs">
                            @foreach ($permissions as $perm)
                                <label class="inline-flex items-center gap-2 text-slate-700">
                                    <input
                                        type="checkbox"
                                        name="permissions[]"
                                        value="{{ $perm->id }}"
                                        @checked($role->permissions->contains('id', $perm->id))
                                    >
                                    <span>{{ $perm->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
@endsection
