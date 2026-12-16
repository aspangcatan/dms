<?php

namespace App\Repositories\Contracts;

use App\Models\AuditLog;

interface AuditLogRepository
{
    public function create(array $attributes): AuditLog;
}
