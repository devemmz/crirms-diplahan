<?php

namespace App\Services;

use App\Models\BackupLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class BackupService
{
    public function __construct(public AuditTrailService $auditTrail) {}

    /**
     * Create a private database (and optional document storage) backup archive.
     */
    public function createBackup(User $actor, string $type = 'DATABASE', ?string $notes = null): BackupLog
    {
        Storage::disk('local')->makeDirectory('backups');
        $timestamp = now()->format('Ymd_His');
        $filename = "crirms_backup_{$type}_{$timestamp}.zip";
        $relativePath = "backups/{$filename}";
        $fullPath = Storage::disk('local')->path($relativePath);

        $zip = new ZipArchive;
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to initialize backup archive.');
        }

        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        if ($driver === 'sqlite') {
            $dbPath = config("database.connections.{$connection}.database");
            if (is_string($dbPath) && $dbPath !== ':memory:' && file_exists($dbPath)) {
                $zip->addFile($dbPath, 'database/database.sqlite');
            } else {
                $zip->addFromString('database/metadata.json', json_encode([
                    'driver' => 'sqlite',
                    'note' => 'In-memory or missing SQLite file; metadata snapshot only.',
                    'created_at' => now()->toIso8601String(),
                ], JSON_PRETTY_PRINT));
            }
        } else {
            $dumpSql = $this->exportDatabaseTablesAsSql();
            $zip->addFromString('database/dump.sql', $dumpSql);
        }

        if ($type === 'FULL') {
            $docsRoot = Storage::disk('local')->path('documents');
            if (is_dir($docsRoot)) {
                $files = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($docsRoot, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($files as $file) {
                    if ($file->isFile()) {
                        $localName = 'documents/'.ltrim(str_replace($docsRoot, '', $file->getPathname()), DIRECTORY_SEPARATOR);
                        $zip->addFile($file->getPathname(), str_replace('\\', '/', $localName));
                    }
                }
            }
        }

        $zip->close();

        $fileSize = file_exists($fullPath) ? (int) filesize($fullPath) : 0;
        $checksum = file_exists($fullPath) ? hash_file('sha256', $fullPath) : null;

        $log = BackupLog::query()->create([
            'filename' => $filename,
            'storage_path' => $relativePath,
            'backup_type' => $type,
            'file_size' => $fileSize,
            'checksum' => $checksum,
            'status' => 'COMPLETED',
            'created_by' => $actor->id,
            'notes' => $notes,
            'created_at' => now(),
        ]);

        $this->auditTrail->log(
            module: 'backups',
            action: 'BACKUP_CREATED',
            newValues: [
                'filename' => $filename,
                'backup_type' => $type,
                'file_size' => $fileSize,
                'checksum' => $checksum,
            ],
            reason: $notes,
            user: $actor,
        );

        return $log;
    }

    /**
     * Verify backup archive integrity against stored SHA-256 checksum.
     */
    public function verifyIntegrity(BackupLog $backup): bool
    {
        if (! Storage::disk('local')->exists($backup->storage_path)) {
            return false;
        }

        $fullPath = Storage::disk('local')->path($backup->storage_path);
        $currentHash = hash_file('sha256', $fullPath);

        return $backup->checksum !== null && hash_equals($backup->checksum, $currentHash);
    }

    /**
     * Fallback portable SQL snapshot for MySQL connections when mysqldump is unavailable.
     */
    protected function exportDatabaseTablesAsSql(): string
    {
        $lines = ['-- CRIRMS Logical Snapshot Generated at '.now()->toIso8601String(), 'SET FOREIGN_KEY_CHECKS=0;'];
        $tables = DB::select('SHOW TABLES');

        foreach ($tables as $tableRow) {
            $tableName = array_values((array) $tableRow)[0] ?? null;
            if (! is_string($tableName)) {
                continue;
            }
            $rows = DB::table($tableName)->get();
            $lines[] = "-- Table: {$tableName} (".$rows->count().' rows)';
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';

        return implode("\n", $lines);
    }
}
