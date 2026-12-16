<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\User;
use App\Repositories\Contracts\AuditLogRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Never pass patient names, message text or file contents as metadata. */
class AuditService
{
    public function __construct(private readonly AuditLogRepository $logs)
    {
    }

    public function refusalsInLastHour(User $user): int
    {
        return $this->logs->countSince($user, AuditAction::AccessRefused, now()->subHour());
    }

    /** $actor null means the system itself, or a visitor who is not signed in. */
    public function record(AuditAction $action, ?User $actor, ?Model $entity = null, array $metadata = []): void
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        $this->logs->create([
            'user_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entity ? Str::snake(class_basename($entity)) : null,
            'entity_id' => $entity?->getKey(),
            'metadata' => $metadata ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 490) : null,
        ]);
    }
}
