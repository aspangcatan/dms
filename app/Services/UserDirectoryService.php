<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use App\Repositories\Contracts\UserPermissionRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserDirectoryService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPermissionRepository $overrides,
    ) {
    }

    /** DMS users for the administration list, with their permission exceptions. */
    public function list(?string $search, ?Role $role): LengthAwarePaginator
    {
        return $this->users->paginateDmsUsers($search, $role)->through(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $user->role?->value,
            'role_label' => $user->role?->label(),
            'designation' => $user->designation_title,
            'section' => $user->sectionRecord?->description,
            'is_active' => $user->is_active,
            'overrides' => (object) $this->overrides->overridesFor($user->id),
        ]);
    }
}
