<?php

namespace App\Repositories\Contracts;

use App\Models\DocumentRequest;
use App\Models\RequestActivity;
use App\Models\RequestAttachment;

interface RequestActivityRepository
{
    public function create(array $attributes): RequestActivity;

    public function createAttachment(array $attributes): RequestAttachment;

    /** @return list<int> everyone who has done or written something on this request */
    public function participantIds(DocumentRequest $request): array;
}
