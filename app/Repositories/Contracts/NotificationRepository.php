<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Support\Collection;

interface NotificationRepository
{
    public function latest(User $user, int $limit): Collection;

    public function unreadCount(User $user): int;

    public function markAllRead(User $user): void;
}
