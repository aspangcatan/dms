<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use App\Policies\DocumentRequestPolicy;
use App\Policies\DocumentSharePolicy;
use App\Policies\RequestDocumentPolicy;
use App\Services\PermissionService;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        DocumentRequest::class => DocumentRequestPolicy::class,
        DocumentShare::class => DocumentSharePolicy::class,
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
