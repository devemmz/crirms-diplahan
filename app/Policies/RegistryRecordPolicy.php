<?php

namespace App\Policies;

use App\Enums\RecordStatus;
use App\Models\RegistryRecord;
use App\Models\User;

class RegistryRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('records.view');
    }

    public function view(User $user, RegistryRecord $record): bool
    {
        return $user->hasPermission('records.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('records.create');
    }

    public function update(User $user, RegistryRecord $record): bool
    {
        return $record->status === RecordStatus::Draft && $user->hasPermission('records.update');
    }

    public function submitForReview(User $user, RegistryRecord $record): bool
    {
        return $record->status === RecordStatus::Draft && $user->hasPermission('records.create');
    }

    public function verify(User $user, RegistryRecord $record): bool
    {
        return in_array($record->status, [RecordStatus::Draft, RecordStatus::ForReview], true)
            && $user->hasPermission('records.verify');
    }

    public function void(User $user, RegistryRecord $record): bool
    {
        return $record->status !== RecordStatus::Void && $user->hasPermission('records.void');
    }

    public function annotate(User $user, RegistryRecord $record): bool
    {
        return $record->status === RecordStatus::Verified && $user->hasPermission('records.annotate');
    }

    public function overrideNumber(User $user): bool
    {
        return $user->hasPermission('records.override_number');
    }
}
