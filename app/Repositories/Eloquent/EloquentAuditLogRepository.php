<?php

namespace App\Repositories\Eloquent;

use App\Models\AuditLog;
use App\Repositories\Contracts\AuditLogRepository;

class EloquentAuditLogRepository implements AuditLogRepository
{
    public function create(array $attributes): AuditLog
    {
        return AuditLog::create($attributes);
    }
}
