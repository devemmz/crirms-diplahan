@extends('layouts.app')

@section('title', 'Backup & Restore')
@section('page-title', 'Backup & Recovery Administration')
@section('page-subtitle', 'Private database and supporting-document archives with SHA-256 verification')

@section('content')
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="mb-2 text-sm font-semibold text-slate-900">Create Private Backup Archive</h2>
            <p class="mb-4 text-xs text-slate-500">Backups are stored inside <code>storage/app/private/backups</code> and are never exposed via public routes.</p>

            <form method="POST" action="{{ route('backups.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                @csrf
                <select name="backup_type" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="DATABASE">Database Snapshot</option>
                    <option value="FULL">Full Backup (Database + Supporting Documents)</option>
                </select>
                <input type="text" name="notes" placeholder="Backup notes (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
                <button type="submit" class="cursor-pointer rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">
                    Run Backup Now
                </button>
            </form>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 font-semibold uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Filename</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Size</th>
                        <th class="px-5 py-3">SHA-256 Checksum</th>
                        <th class="px-5 py-3">Created</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($backups as $backup)
                        <tr>
                            <td class="px-5 py-3 font-mono font-semibold text-slate-900">{{ $backup->filename }}</td>
                            <td class="px-5 py-3">{{ $backup->backup_type }}</td>
                            <td class="px-5 py-3">{{ number_format(max(1, (int) ceil($backup->file_size / 1024))) }} KB</td>
                            <td class="px-5 py-3 font-mono text-[11px] text-slate-500">{{ $backup->checksum ? substr($backup->checksum, 0, 20).'...' : '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $backup->created_at?->format('M j, Y H:i') }} ({{ $backup->creator?->username }})</td>
                            <td class="px-5 py-3 text-right space-x-2">
                                <form method="POST" action="{{ route('backups.verify', $backup) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="cursor-pointer font-semibold text-emerald-700 hover:underline">Verify</button>
                                </form>
                                <a href="{{ route('backups.download', $backup) }}" class="font-semibold text-blue-700 hover:underline">Download</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No backups recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
            <strong>Restore Procedure:</strong> To restore from a verified archive, place the system in maintenance mode (<code>php artisan down</code>), extract the database snapshot from the downloaded private archive, restore into MySQL (<code>mysql -u ... crirms &lt; dump.sql</code>) or SQLite and copy <code>documents/</code> into <code>storage/app/private/documents/</code>, then run <code>php artisan up</code>.
        </div>
    </div>
@endsection
