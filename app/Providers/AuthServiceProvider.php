<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\RequestDocument;
use App\Models\User;
use App\Policies\RequestDocumentPolicy;
use App\Services\PermissionService;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        RequestDocument::class => RequestDocumentPolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();

        // Every permission doubles as a gate: $user->can('settings.manage').
        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user) => app(PermissionService::class)->has($user, $permission));
        }
    }
}
