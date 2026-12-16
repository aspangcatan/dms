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

    /** @return Collection<int, User> active people with this role */
    public function withRole(Role $role): Collection;

    /** @return Collection<int, User> active doctors whose name matches, by last name; check their permissions before use */
    public function searchDoctors(string $search, int $exceptId, int $limit = 30): Collection;

    /** @return list<int> people with a DMS role whose name or username matches */
    public function idsMatching(string $search): array;

    /** People with a DMS role, active or not, by last name. */
    public function paginateDmsUsers(?string $search, ?Role $role, int $perPage = 20): LengthAwarePaginator;
}
