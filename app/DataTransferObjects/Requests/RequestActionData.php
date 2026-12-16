<?php

namespace App\DataTransferObjects\Requests;

use App\Enums\RequestAction;
use App\Models\DocumentRequest;
use App\Models\User;

final class RequestActionData
{
    public function __construct(
        public readonly DocumentRequest $request,
        public readonly User $actor,
        public readonly RequestAction $action,
        public readonly ?string $reason = null,
    ) {
    }
}
