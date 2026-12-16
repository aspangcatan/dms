<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\NotificationRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Notifications\DatabaseNotification;

/** The bell in the page header. RequestNotificationService decides what is sent. */
class NotificationInboxService
{
    private const SHOWN = 10;

    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    public function summary(User $user): array
    {
        return [
            'unread' => $this->notifications->unreadCount($user),
            'items' => $this->notifications->latest($user, self::SHOWN)->map($this->present(...))->all(),
        ];
    }

    /** @return LengthAwarePaginator<array> everything, newest first */
    public function all(User $user): LengthAwarePaginator
    {
        return $this->notifications->paginate($user)->through($this->present(...));
    }

    private function present(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => $notification->data['title'],
            'message' => $notification->data['message'],
            'reference_number' => $notification->data['reference_number'],
            // Stored without a url before sharing existed.
            'url' => $notification->data['url'] ?? "/requests/{$notification->data['reference_number']}",
            'is_unread' => $notification->read_at === null,
            'created_at' => $notification->created_at->toIso8601String(),
        ];
    }

    public function markAllRead(User $user): void
    {
        $this->notifications->markAllRead($user);
    }
}
