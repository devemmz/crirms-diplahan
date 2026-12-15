<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Sign In — CRIRMS LGU Diplahan</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="flex min-h-screen items-center justify-center bg-[#0f2342] px-4 py-10 antialiased">
        <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
            <div class="mb-6 text-center">
                <img
                    src="{{ asset('images/diplahan-seal.png') }}"
                    alt="Seal of Diplahan, Zamboanga Sibugay"
                    class="mx-auto mb-3 h-16 w-16 rounded-full border border-slate-200 bg-white p-0.5 shadow-xs"
                >
                <h1 class="text-xl font-bold text-slate-900">CRIRMS</h1>
                <p class="mt-1 text-xs text-slate-500">
                    Civil Registration Information and Records Management System<br>
                    LGU Diplahan, Zamboanga Sibugay
                </p>
            </div>

            @if (session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700">Username or Email</label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        autofocus
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 focus:outline-none"
                    >
                </div>

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-blue-700">
                        <span>Keep session active</span>
                    </label>
                </div>

                <button
                    type="submit"
                    class="w-full cursor-pointer rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800"
                >
                    Sign In
                </button>
            </form>

            <div class="mt-6 border-t border-slate-100 pt-5 text-center">
                <img
                    src="{{ asset('images/devemmz-logo.png') }}"
                    alt="DEVEMMZ — Software • Web • IT Services"
                    class="mx-auto h-9 w-auto object-contain"
                >
                <p class="mt-1.5 text-[11px] font-medium text-slate-500">
                    DEVEMMZ &mdash; Software &bull; Web &bull; IT Services
                </p>
            </div>
        </div>
    </body>
</html>
