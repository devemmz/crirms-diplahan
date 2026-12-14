<?php

namespace App\Notifications;

use App\Models\RegistryRecord;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RecordSubmittedForReviewNotification extends Notification
{
    use Queueable;

    public function __construct(
        public RegistryRecord $record,
        public User $submittedBy,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $this->record->loadMissing('recordType');

        return [
            'registry_record_id' => $this->record->id,
            'registry_number' => $this->record->registry_number,
            'record_type' => $this->record->recordType?->name ?? 'Registry Record',
            'submitted_by' => $this->submittedBy->name,
            'message' => "{$this->record->recordType?->name} ({$this->record->registry_number}) submitted for review by {$this->submittedBy->name}.",
        ];
    }
}
