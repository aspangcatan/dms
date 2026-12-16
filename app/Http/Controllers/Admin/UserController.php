<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Permissions\ListUsersRequest;
use App\Http\Requests\Permissions\UpdateUserPermissionsRequest;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\UserDirectoryService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Accounts and roles come from tdh_user; only DMS permissions are managed here. */
class UserController extends Controller
{
    public function index(ListUsersRequest $request, UserDirectoryService $directory): Response
    {
        return Inertia::render('Admin/Users', [
            'users' => $directory->list($request->validated('search'), $request->role()),
            'filters' => ['search' => $request->validated('search') ?? '', 'role' => $request->role()?->value ?? ''],
            'roles' => array_map(fn (Role $role) => [
                'value' => $role->value,
                'label' => $role->label(),
                'permissions' => array_map(fn (Permission $permission) => [
                    'value' => $permission->value,
                    'label' => $permission->label(),
                    'default' => in_array($role, $permission->defaultRoles(), true),
                ], Permission::eligibleFor($role)),
            ], Role::cases()),
        ]);
    }

    public function updatePermissions(UpdateUserPermissionsRequest $request, User $user, PermissionService $permissions): RedirectResponse
    {
        $permissions->update($request->toDto());

        return back()->with('success', "Permissions for {$user->name} saved.");
    }
}
