<?php

namespace App\Repositories\Contracts;

use App\Models\RequestActivity;

interface RequestActivityRepository
{
    public function create(array $attributes): RequestActivity;
}
