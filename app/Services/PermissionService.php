<?php

namespace App\Services;

use App\DataTransferObjects\Permissions\UserPermissionsData;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\UserPermission;
use App\Repositories\Contracts\UserPermissionRepository;
use Illuminate\Support\Facades\DB;

/** Role defaults plus per-user exceptions. A revoke always wins. */
class PermissionService
{
    public function __construct(
        private readonly UserPermissionRepository $overrides,
        private readonly AuditService $audit,
    ) {
    }

    public function has(User $user, Permission $permission): bool
    {
        return in_array($permission->value, $this->for($user), true);
    }

    /** @return list<string> permission values the user holds */
    public function for(User $user): array
    {
        $role = $user->role;

        if ($role === null || ! $user->is_active) {
            return [];
        }

        $overrides = $this->overrides->overridesFor($user->id);

        return collect(Permission::eligibleFor($role))
            ->filter(fn (Permission $permission) => match ($overrides[$permission->value] ?? null) {
                UserPermission::REVOKE => false,
                UserPermission::GRANT => true,
                default => in_array($role, $permission->defaultRoles(), true),
            })
            ->map(fn (Permission $permission) => $permission->value)
            ->values()
            ->all();
    }

    /** Makes the user hold exactly $data->permissions, storing only what differs from the role. */
    public function update(UserPermissionsData $data): void
    {
        if ($data->user->is($data->updatedBy)) {
            throw new BusinessRuleException('You cannot change your own permissions.');
        }

        $role = $data->user->role ?? throw new BusinessRuleException('This user has no role in this system.');

        $overrides = [];
        foreach (Permission::eligibleFor($role) as $permission) {
            $wanted = in_array($permission, $data->permissions, true);

            if ($wanted !== in_array($role, $permission->defaultRoles(), true)) {
                $overrides[$permission->value] = $wanted ? UserPermission::GRANT : UserPermission::REVOKE;
            }
        }

        DB::transaction(function () use ($data, $overrides) {
            $before = $this->overrides->overridesFor($data->user->id);
            $this->overrides->replaceFor($data->user->id, $overrides, $data->updatedBy->id);
            $this->audit->record(AuditAction::PermissionsUpdated, $data->updatedBy, $data->user, [
                'before' => $before,
                'after' => $overrides,
            ]);
        });
    }
}
