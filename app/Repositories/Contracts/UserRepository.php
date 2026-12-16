<?php

namespace App\Repositories\Contracts;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/** Reads people from the shared tdh_user database. */
interface UserRepository
{
    /** @return Collection<int, User> */
    public function findMany(array $ids): Collection;

    /** People with a DMS role, active or not, by last name. */
    public function paginateDmsUsers(?string $search, ?Role $role, int $perPage = 20): LengthAwarePaginator;
}
