<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Add 'mail' to via() and a toMail() method to send the same text by email later. */
class RequestNotification extends Notification
{
    public function __construct(
        private readonly ?string $referenceNumber,
        private readonly string $title,
        private readonly string $message,
        private readonly ?string $url = null, // null = the request
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'reference_number' => $this->referenceNumber,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url ?? "/requests/{$this->referenceNumber}",
        ];
    }
}
