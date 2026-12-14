<?php

namespace App\Policies;

use App\Enums\RecordStatus;
use App\Models\RecordDocument;
use App\Models\RegistryRecord;
use App\Models\User;

class RecordDocumentPolicy
{
    public function view(User $user, RecordDocument $document): bool
    {
        return $user->hasPermission('documents.view');
    }

    public function upload(User $user, RegistryRecord $record): bool
    {
        if (! $user->hasPermission('documents.upload') || $record->status === RecordStatus::Void) {
            return false;
        }

        if ($record->status === RecordStatus::Verified) {
            return $user->hasPermission('documents.manage_verified');
        }

        return true;
    }

    public function detach(User $user, RecordDocument $document): bool
    {
        if (! $user->hasPermission('documents.detach')) {
            return false;
        }

        if ($document->registryRecord?->status === RecordStatus::Verified) {
            return $user->hasPermission('documents.manage_verified');
        }

        return true;
    }
}
