<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Console\Command;

class RunScheduledBackupCommand extends Command
{
    protected $signature = 'crirms:backup {--type=DATABASE : DATABASE or FULL}';

    protected $description = 'Create an automated CRIRMS database/document backup archive.';

    public function handle(BackupService $backupService): int
    {
        $admin = User::query()->whereHas('role', fn ($q) => $q->where('name', 'Administrator'))->first()
            ?? User::query()->first();

        if ($admin === null) {
            $this->warn('No user record available to attribute scheduled backup.');

            return self::FAILURE;
        }

        $type = strtoupper((string) $this->option('type')) === 'FULL' ? 'FULL' : 'DATABASE';
        $log = $backupService->createBackup($admin, $type, 'Scheduled automated backup');

        $this->info("Backup created: {$log->filename} ({$log->file_size} bytes)");

        return self::SUCCESS;
    }
}
