<?php

namespace App\Repositories\Eloquent;

use App\Models\RequestActivity;
use App\Repositories\Contracts\RequestActivityRepository;

class EloquentRequestActivityRepository implements RequestActivityRepository
{
    public function create(array $attributes): RequestActivity
    {
        return RequestActivity::create($attributes);
    }
}
