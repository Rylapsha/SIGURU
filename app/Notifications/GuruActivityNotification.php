<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class GuruActivityNotification extends Notification
{
    public function __construct(
        private string $category,
        private string $title,
        private string $message,
        private string $target = 'dashboard',
        private int|string|null $targetId = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'target' => $this->target,
            'target_id' => $this->targetId,
        ];
    }
}
