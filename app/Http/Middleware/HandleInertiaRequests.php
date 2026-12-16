<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Services\DocumentCategoryService;
use App\Services\NotificationInboxService;
use App\Services\PermissionService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly PermissionService $permissions,
        private readonly NotificationInboxService $inbox,
        private readonly DocumentCategoryService $categories,
    ) {
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role?->value,
                    'role_label' => $user->role?->label(),
                    'designation' => $user->designation_title,
                ] : null,
                // For showing and hiding controls only; the server checks every action again.
                'permissions' => $user ? $this->permissions->for($user) : [],
            ],
            'notifications' => fn () => $user ? $this->inbox->summary($user) : null,
            // The New request form opens on any page. null = this person cannot make requests.
            'requestCategories' => fn () => $user && $this->permissions->has($user, Permission::RequestsCreate) ? $this->categories->options(activeOnly: true) : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }
}
