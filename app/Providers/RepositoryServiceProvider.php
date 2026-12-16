<?php

namespace App\Providers;

use App\Repositories\Contracts;
use App\Repositories\Eloquent;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public array $bindings = [
        Contracts\AuditLogRepository::class => Eloquent\EloquentAuditLogRepository::class,
        Contracts\DocumentAccessRepository::class => Eloquent\EloquentDocumentAccessRepository::class,
        Contracts\DocumentCategoryRepository::class => Eloquent\EloquentDocumentCategoryRepository::class,
        Contracts\DocumentRequestRepository::class => Eloquent\EloquentDocumentRequestRepository::class,
        Contracts\NotificationRepository::class => Eloquent\EloquentNotificationRepository::class,
        Contracts\RequestActivityRepository::class => Eloquent\EloquentRequestActivityRepository::class,
        Contracts\RequestDocumentRepository::class => Eloquent\EloquentRequestDocumentRepository::class,
        Contracts\ReportRepository::class => Eloquent\EloquentReportRepository::class,
        Contracts\SystemSettingRepository::class => Eloquent\EloquentSystemSettingRepository::class,
        Contracts\UserRepository::class => Eloquent\EloquentUserRepository::class,
        Contracts\UserPermissionRepository::class => Eloquent\EloquentUserPermissionRepository::class,
    ];
}
