<?php

namespace App\Repositories\Eloquent;

use App\Models\UserPermission;
use App\Repositories\Contracts\UserPermissionRepository;

class EloquentUserPermissionRepository implements UserPermissionRepository
{
    public function overridesFor(int $userId): array
    {
        return UserPermission::where('user_id', $userId)->pluck('type', 'permission')->all();
    }

    public function replaceFor(int $userId, array $overrides, int $updatedBy): void
    {
        UserPermission::where('user_id', $userId)->whereNotIn('permission', array_keys($overrides))->delete();

        foreach ($overrides as $permission => $type) {
            UserPermission::updateOrCreate(
                ['user_id' => $userId, 'permission' => $permission],
                ['type' => $type, 'updated_by' => $updatedBy],
            );
        }
    }
}
