<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Dashboard') — CRIRMS LGU Diplahan</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-slate-100 text-slate-900 antialiased" x-data="{ sidebarOpen: false, busy: false }">
        <div class="flex min-h-screen">
            {{-- Mobile Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-cloak
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-slate-950/60 lg:hidden"
            ></div>

            {{-- Navy Blue Left Sidebar --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-40 flex w-72 shrink-0 flex-col bg-[#0f2342] text-slate-100 transition-transform duration-200 lg:static"
            >
                <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
                    <img
                        src="{{ asset('images/diplahan-seal.png') }}"
                        alt="Seal of Diplahan, Zamboanga Sibugay"
                        class="h-10 w-10 shrink-0 rounded-full bg-white p-0.5 shadow-sm"
                    >
                    <div class="min-w-0">
                        <div class="truncate text-sm font-bold tracking-wide text-white">CRIRMS</div>
                        <div class="truncate text-xs text-blue-200/80">LGU Diplahan — MCR Office</div>
                    </div>
                </div>

                @php($user = auth()->user())
                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm" aria-label="Primary Sidebar">
                    @if ($user?->hasPermission('dashboard.view'))
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ request()->routeIs('dashboard') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                            <span>Dashboard</span>
                        </a>
                    @endif

                    @if ($user?->hasPermission('records.view'))
                        <div class="pt-3">
                            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/60">
                                Civil Registration
                            </div>
                            <a href="{{ route('birth.index') }}" class="flex items-center justify-between rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('birth.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                <span>Live Birth</span>
                            </a>
                            <a href="{{ route('marriage.index') }}" class="flex items-center justify-between rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('marriage.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                <span>Marriage</span>
                            </a>
                            <a href="{{ route('death.index') }}" class="flex items-center justify-between rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('death.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                <span>Death</span>
                            </a>
                            <a href="{{ route('fetal-death.index') }}" class="flex items-center justify-between rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('fetal-death.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                <span>Fetal Death</span>
                            </a>
                        </div>
                    @endif

                    <div class="pt-3">
                        <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/60">
                            Registry &amp; Retrieval
                        </div>
                        @if ($user?->hasPermission('books.view'))
                            <a href="{{ route('registry-books.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('registry-books.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                Registry Books
                            </a>
                        @endif
                        @if ($user?->hasPermission('records.view'))
                            <a href="{{ route('search.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('search.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                Search Records
                            </a>
                        @endif
                        @if ($user?->hasPermission('persons.view'))
                            <a href="{{ route('persons.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('persons.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                Persons
                            </a>
                        @endif
                        @if ($user?->hasPermission('locations.view'))
                            <a href="{{ route('locations.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('locations.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                Locations
                            </a>
                        @endif
                        @if ($user?->hasPermission('reports.view'))
                            <a href="{{ route('reports.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('reports.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                Reports
                            </a>
                        @endif
                    </div>

                    @if ($user?->hasPermission('maintenance.view') || $user?->hasPermission('users.manage') || $user?->hasPermission('audit.view') || $user?->hasPermission('settings.manage') || $user?->hasPermission('backups.manage'))
                        <div class="pt-3">
                            <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-blue-200/60">
                                Administration
                            </div>
                            @if ($user?->hasPermission('maintenance.view'))
                                <a href="{{ route('maintenance.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('maintenance.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                    Maintenance
                                </a>
                            @endif
                            @if ($user?->hasPermission('users.manage'))
                                <a href="{{ route('users.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('users.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                    Users &amp; Security
                                </a>
                            @endif
                            @if ($user?->hasPermission('audit.view'))
                                <a href="{{ route('audit.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('audit.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                    Audit Trails
                                </a>
                            @endif
                            @if ($user?->hasPermission('settings.manage'))
                                <a href="{{ route('settings.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('settings.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                    System Settings
                                </a>
                            @endif
                            @if ($user?->hasPermission('backups.manage'))
                                <a href="{{ route('backups.index') }}" class="flex items-center rounded-lg px-3 py-2 font-medium transition {{ request()->routeIs('backups.*') ? 'bg-blue-700 text-white' : 'text-slate-200 hover:bg-white/10' }}">
                                    Backup &amp; Restore
                                </a>
                            @endif
                        </div>
                    @endif
                </nav>

                <div class="border-t border-white/10 p-4">
                    <div class="rounded-lg bg-white px-3 py-2 text-center shadow-xs">
                        <img
                            src="{{ asset('images/devemmz-logo.png') }}"
                            alt="DEVEMMZ — Software • Web • IT Services"
                            class="mx-auto h-8 w-auto object-contain"
                        >
                    </div>
                    <div class="mt-2 text-center text-[11px] font-medium text-blue-200/80">
                        Powered by DEVEMMZ &bull; Zamboanga Sibugay
                    </div>
                </div>
            </aside>

            {{-- Main Content Shell --}}
            <div class="flex min-w-0 flex-1 flex-col">
                {{-- Top Header Bar --}}
                <header class="sticky top-0 z-20 border-b border-slate-200 bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="sidebarOpen = !sidebarOpen"
                                class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                                aria-label="Toggle Menu"
                            >
                                &#9776;
                            </button>
                            <div>
                                <h1 class="text-lg font-bold text-slate-900">@yield('page-title', 'CRIRMS')</h1>
                                <p class="text-xs text-slate-500">@yield('page-subtitle', 'Municipal Civil Registrar Information & Records Management')</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            @if ($user?->hasPermission('records.view'))
                                <form action="{{ route('search.index') }}" method="GET" class="hidden md:block">
                                    <input
                                        type="search"
                                        name="complete_name"
                                        placeholder="Quick search name..."
                                        aria-label="Quick search"
                                        class="w-56 rounded-lg border border-slate-300 bg-slate-50 px-3 py-1.5 text-sm text-slate-800 focus:border-blue-600 focus:bg-white focus:outline-none"
                                    >
                                </form>
                            @endif

                            {{-- Notifications Dropdown --}}
                            <div class="relative" x-data="{ open: false }">
                                @php($unreadCount = $user?->unreadNotifications()->count() ?? 0)
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="relative rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    Alerts
                                    @if ($unreadCount > 0)
                                        <span class="ml-1 inline-flex items-center rounded-full bg-blue-700 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                            {{ $unreadCount }}
                                        </span>
                                    @endif
                                </button>

                                <div
                                    x-show="open"
                                    x-cloak
                                    @click.outside="open = false"
                                    class="absolute right-0 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-3 shadow-lg"
                                >
                                    <div class="mb-2 flex items-center justify-between border-b border-slate-100 pb-2">
                                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Notifications</span>
                                        @if ($unreadCount > 0)
                                            <form method="POST" action="{{ route('notifications.read') }}">
                                                @csrf
                                                <button type="submit" class="text-xs font-medium text-blue-700 hover:underline">Mark all read</button>
                                            </form>
                                        @endif
                                    </div>
                                    <div class="max-h-60 space-y-2 overflow-y-auto text-xs">
                                        @forelse ($user?->notifications()->latest()->limit(6)->get() ?? [] as $notification)
                                            <div class="rounded-lg p-2 {{ $notification->read_at ? 'bg-slate-50 text-slate-600' : 'bg-blue-50 text-slate-800' }}">
                                                <p>{{ $notification->data['message'] ?? 'System notification' }}</p>
                                                <span class="mt-1 block text-[10px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</span>
                                            </div>
                                        @empty
                                            <p class="py-4 text-center text-slate-400">No notifications yet.</p>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            {{-- Profile Menu --}}
                            <div class="relative" x-data="{ open: false }">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-left text-xs hover:bg-slate-50"
                                >
                                    <div>
                                        <div class="font-semibold text-slate-900">{{ $user?->name }}</div>
                                        <div class="text-[11px] text-blue-700">{{ $user?->role?->name ?? 'User' }}</div>
                                    </div>
                                </button>

                                <div
                                    x-show="open"
                                    x-cloak
                                    @click.outside="open = false"
                                    class="absolute right-0 mt-2 w-48 rounded-xl border border-slate-200 bg-white py-1.5 shadow-lg"
                                >
                                    <a href="{{ route('profile.show') }}" class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                        My Profile &amp; Password
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="block w-full px-4 py-2 text-left text-xs font-medium text-rose-600 hover:bg-rose-50">
                                            Sign Out
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    @if (session('status'))
                        <div role="alert" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                            <div class="font-semibold">Please review the following issue(s):</div>
                            <ul class="mt-1 list-disc pl-5 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </main>

                <footer class="border-t border-slate-200 bg-white px-4 py-3 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                        <span>CRIRMS &bull; Municipal Civil Registrar's Office, Diplahan, Zamboanga Sibugay</span>
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400">Built by</span>
                            <img src="{{ asset('images/devemmz-logo.png') }}" alt="DEVEMMZ" class="h-5 w-auto object-contain">
                            <span class="font-semibold text-slate-700">DEVEMMZ</span>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
