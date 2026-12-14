<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\RecordStatus;
use App\Models\RecordDocument;
use App\Models\RegistryRecord;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DocumentStorageService
{
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'tiff', 'tif'];

    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/tiff',
    ];

    public function __construct(public AuditTrailService $auditTrail) {}

    /**
     * Upload and attach multiple supporting documents to a registry record.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, RecordDocument>
     */
    public function uploadBatch(
        RegistryRecord $record,
        array $files,
        User $actor,
        ?int $documentTypeId = null,
    ): array {
        if (! $actor->hasPermission('documents.upload')) {
            throw new AuthorizationException('You are not authorized to upload supporting documents.');
        }

        if ($record->status === RecordStatus::Void) {
            throw ValidationException::withMessages([
                'documents' => 'Cannot attach documents to a voided record.',
            ]);
        }

        if ($record->status === RecordStatus::Verified && ! $actor->hasPermission('documents.manage_verified')) {
            throw new AuthorizationException('Only authorized registrars may attach documents to verified records.');
        }

        $maxFiles = max(1, (int) SystemSetting::getValue('documents.max_batch_files', '10'));
        if (count($files) > $maxFiles) {
            throw ValidationException::withMessages([
                'documents' => "You may upload at most {$maxFiles} files per batch.",
            ]);
        }

        $maxSizeMb = max(1, (int) SystemSetting::getValue('documents.max_file_size_mb', '15'));
        $maxBytes = $maxSizeMb * 1024 * 1024;

        $savedDocuments = [];

        DB::transaction(function () use ($record, $files, $actor, $documentTypeId, $maxBytes, $maxSizeMb, &$savedDocuments): void {
            foreach ($files as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $mimeType = $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream';

                if (! in_array($extension, self::ALLOWED_EXTENSIONS, true) || ! in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
                    throw ValidationException::withMessages([
                        'documents' => "Unsupported file format for \"{$file->getClientOriginalName()}\". Allowed: PDF, JPG, JPEG, PNG, TIFF.",
                    ]);
                }

                if ($file->getSize() > $maxBytes) {
                    throw ValidationException::withMessages([
                        'documents' => "File \"{$file->getClientOriginalName()}\" exceeds the {$maxSizeMb} MB limit.",
                    ]);
                }

                $this->scanFileForThreats($file);

                $storedFilename = Str::uuid()->toString().'.'.$extension;
                $directory = 'documents/'.now()->format('Y').'/'.$record->id;
                $storagePath = $file->storeAs($directory, $storedFilename, 'local');

                $hash = hash_file('sha256', $file->getRealPath());

                $document = RecordDocument::query()->create([
                    'registry_record_id' => $record->id,
                    'document_type_id' => $documentTypeId,
                    'original_filename' => $file->getClientOriginalName(),
                    'stored_filename' => $storedFilename,
                    'storage_path' => $storagePath,
                    'mime_type' => $mimeType,
                    'file_size' => (int) $file->getSize(),
                    'file_hash' => $hash,
                    'uploaded_by' => $actor->id,
                    'uploaded_at' => now(),
                    'status' => DocumentStatus::Active,
                ]);

                $this->auditTrail->log(
                    module: 'documents',
                    action: 'DOCUMENT_UPLOADED',
                    record: $record,
                    newValues: [
                        'document_id' => $document->id,
                        'original_filename' => $document->original_filename,
                        'mime_type' => $document->mime_type,
                        'file_size' => $document->file_size,
                        'file_hash' => $document->file_hash,
                    ],
                    user: $actor,
                );

                $savedDocuments[] = $document;
            }
        });

        return $savedDocuments;
    }

    /**
     * Detach a document without destroying the underlying record or file.
     */
    public function detach(RecordDocument $document, User $actor, string $reason): RecordDocument
    {
        if (! $actor->hasPermission('documents.detach')) {
            throw new AuthorizationException('You are not authorized to detach documents.');
        }

        $record = $document->registryRecord;
        if ($record->status === RecordStatus::Verified && ! $actor->hasPermission('documents.manage_verified')) {
            throw new AuthorizationException('Only authorized registrars may detach documents from verified records.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages([
                'detach_reason' => 'A reason is required to detach a supporting document.',
            ]);
        }

        if ($document->status === DocumentStatus::Detached) {
            return $document;
        }

        DB::transaction(function () use ($document, $record, $actor, $trimmedReason): void {
            $document->update([
                'status' => DocumentStatus::Detached,
                'detached_by' => $actor->id,
                'detached_at' => now(),
                'detach_reason' => $trimmedReason,
            ]);

            $this->auditTrail->log(
                module: 'documents',
                action: 'DOCUMENT_DETACHED',
                record: $record,
                oldValues: ['status' => DocumentStatus::Active->value],
                newValues: [
                    'document_id' => $document->id,
                    'original_filename' => $document->original_filename,
                    'status' => DocumentStatus::Detached->value,
                ],
                reason: $trimmedReason,
                user: $actor,
            );
        });

        return $document->refresh();
    }

    /**
     * Check whether the file is safe (signature check + optional ClamAV hook).
     */
    protected function scanFileForThreats(UploadedFile $file): void
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                'documents' => "Uploaded file \"{$file->getClientOriginalName()}\" could not be read.",
            ]);
        }

        $header = file_get_contents($realPath, false, null, 0, 16) ?: '';
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'pdf' && ! str_starts_with($header, '%PDF-')) {
            throw ValidationException::withMessages([
                'documents' => "File \"{$file->getClientOriginalName()}\" does not match a valid PDF header.",
            ]);
        }

        $clamEnabled = SystemSetting::getValue('documents.malware_scan_enabled', '0') === '1';
        if ($clamEnabled) {
            $scannerBinary = SystemSetting::getValue('documents.malware_scanner_bin', 'clamscan');
            $escapedPath = escapeshellarg($realPath);
            @exec("{$scannerBinary} --no-summary {$escapedPath}", $output, $exitCode);

            if ($exitCode === 1) {
                throw ValidationException::withMessages([
                    'documents' => "Security scan rejected \"{$file->getClientOriginalName()}\".",
                ]);
            }
        }
    }

    public function fileExists(RecordDocument $document): bool
    {
        return Storage::disk('local')->exists($document->storage_path);
    }
}
