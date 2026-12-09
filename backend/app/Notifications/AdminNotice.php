<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * In-app (bell) notice for admin users. This is the only place that builds the stored payload, so the bell in the
 * admin only has to know a title, a body and an optional "open" link.
 */
class AdminNotice extends Notification
{
    public function __construct(
        public string $title,
        public ?string $body = null,
        public ?string $url = null,
        public string $actionLabel = 'Open',
        public string $status = 'info',
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'status' => $this->status,
            'actions' => $this->url ? [['name' => 'open', 'label' => $this->actionLabel, 'url' => $this->url]] : [],
        ];
    }
}
