@extends('layouts.app')

@section('title', 'My Profile')
@section('page-title', 'My Profile & Security')
@section('page-subtitle', 'Update your account details and password')

@section('content')
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-4 text-base font-semibold text-slate-900">Account Information</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-medium text-slate-600">Username</label>
                    <input type="text" value="{{ $user->username }}" disabled class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600">Assigned Role</label>
                    <input type="text" value="{{ $user->role?->name ?? 'Unassigned' }}" disabled class="mt-1 block w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                </div>

                <div>
                    <label for="name" class="block text-xs font-medium text-slate-700">Full Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="email" class="block text-xs font-medium text-slate-700">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">
                    Update Profile
                </button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-4 text-base font-semibold text-slate-900">Change Password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-medium text-slate-700">Current Password</label>
                    <input id="current_password" type="password" name="current_password" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium text-slate-700">New Password</label>
                    <input id="password" type="password" name="password" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-slate-700">Confirm New Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>

                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">
                    Change Password
                </button>
            </form>
        </div>
    </div>
@endsection
