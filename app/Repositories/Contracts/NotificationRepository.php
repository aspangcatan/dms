<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface NotificationRepository
{
    public function latest(User $user, int $limit): Collection;

    public function paginate(User $user, int $perPage = 20): LengthAwarePaginator;

    public function unreadCount(User $user): int;

    public function markAllRead(User $user): void;
}
