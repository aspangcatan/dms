<?php

namespace App\Services;

/** Tells doctors shortly before their access ends. Each end date is announced once. */
class AccessReminderService
{
    public function __construct(
        private readonly DocumentAccessService $access,
        private readonly RequestNotificationService $notifications,
    ) {
    }

    /** @return int how many doctors were reminded */
    public function sendDue(): int
    {
        return $this->access->claimDueReminders()->each(fn ($grant) => $this->notifications->accessEnding($grant))->count();
    }
}
