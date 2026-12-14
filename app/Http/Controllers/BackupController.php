<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use App\Services\AuditTrailService;
use App\Services\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackupController extends Controller
{
    public function __construct(
        public BackupService $backupService,
        public AuditTrailService $auditTrail,
    ) {}

    public function index(): View
    {
        $this->authorize('backups.manage');

        return view('settings.backups', [
            'backups' => BackupLog::query()->with('creator')->latest('id')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('backups.manage');

        $validated = $request->validate([
            'backup_type' => ['required', 'in:DATABASE,FULL'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $backup = $this->backupService->createBackup(
            $request->user(),
            $validated['backup_type'],
            $validated['notes'] ?? null,
        );

        return back()->with('status', "Backup archive \"{$backup->filename}\" created successfully.");
    }

    public function verify(Request $request, BackupLog $backup): RedirectResponse
    {
        $this->authorize('backups.manage');

        $ok = $this->backupService->verifyIntegrity($backup);
        $this->auditTrail->log('backups', 'BACKUP_VERIFIED', null, null, ['filename' => $backup->filename, 'verified' => $ok], null, $request->user());

        if (! $ok) {
            return back()->withErrors(['backup' => "Checksum verification failed or archive missing for {$backup->filename}."]);
        }

        return back()->with('status', "Backup \"{$backup->filename}\" passed SHA-256 integrity verification.");
    }

    public function download(Request $request, BackupLog $backup): StreamedResponse
    {
        $this->authorize('backups.manage');

        if (! Storage::disk('local')->exists($backup->storage_path)) {
            abort(404, 'Backup file does not exist on disk.');
        }

        $this->auditTrail->log('backups', 'BACKUP_DOWNLOADED', null, null, ['filename' => $backup->filename], null, $request->user());

        return Storage::disk('local')->download($backup->storage_path, $backup->filename);
    }
}
