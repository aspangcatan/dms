<?php

namespace App\Repositories\Eloquent;

use App\Models\DocumentRequest;
use App\Models\RequestActivity;
use App\Models\RequestAttachment;
use App\Repositories\Contracts\RequestActivityRepository;

class EloquentRequestActivityRepository implements RequestActivityRepository
{
    public function create(array $attributes): RequestActivity
    {
        return RequestActivity::create($attributes);
    }

    public function createAttachment(array $attributes): RequestAttachment
    {
        return RequestAttachment::create($attributes);
    }

    public function participantIds(DocumentRequest $request): array
    {
        return $request->activities()->whereNotNull('user_id')->distinct()->pluck('user_id')->all();
    }
}
