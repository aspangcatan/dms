<?php

namespace App\DataTransferObjects\Permissions;

use App\Enums\Permission;
use App\Models\User;

final class UserPermissionsData
{
    /** @param list<Permission> $permissions everything the user should hold */
    public function __construct(
        public readonly User $user,
        public readonly User $updatedBy,
        public readonly array $permissions,
    ) {
    }
}
