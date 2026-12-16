<?php

namespace App\Services;

use App\Enums\ActivityType;
use App\Models\User;
use App\Repositories\Contracts\RequestActivityRepository;

class RequestActivityService
{
    public function __construct(private readonly RequestActivityRepository $activities)
    {
    }

    /** An entry written by the system about something that happened. $actor null = automatic. */
    public function recordSystem(int $requestId, ActivityType $type, ?User $actor, string $message, array $metadata = []): void
    {
        $this->activities->create([
            'document_request_id' => $requestId,
            'user_id' => $actor?->id,
            'activity_type' => $type,
            'message' => $message,
            'metadata' => $metadata ?: null,
        ]);
    }
}
