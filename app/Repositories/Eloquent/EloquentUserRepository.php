<?php

namespace App\Repositories\Eloquent;

use App\Enums\Role;
use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentUserRepository implements UserRepository
{
    public function findMany(array $ids): Collection
    {
        return $ids === [] ? new Collection() : User::whereIn('id', $ids)->get();
    }

    public function withRole(Role $role): Collection
    {
        return $this->dmsUsers([$role->value])->where('status', '1')->get();
    }

    public function searchDoctors(string $search, int $exceptId, int $limit = 30): Collection
    {
        return $this->matchingName($this->dmsUsers([Role::Doctor->value]), $search)
            ->where('status', '1')
            ->whereKeyNot($exceptId)
            ->with('sectionRecord')
            ->orderBy('lname')
            ->orderBy('fname')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function idsMatching(string $search): array
    {
        return $this->matchingName($this->dmsUsers(), $search)->pluck('id')->all();
    }

    public function paginateDmsUsers(?string $search, ?Role $role, int $perPage = 20): LengthAwarePaginator
    {
        return $this->dmsUsers($role ? [$role->value] : null)
            ->with('sectionRecord')
            ->when($search, fn (Builder $query) => $this->matchingName($query, $search))
            ->orderBy('lname')
            ->orderBy('fname')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @param list<string>|null $levels null = any DMS role */
    private function dmsUsers(?array $levels = null): Builder
    {
        $levels ??= array_column(Role::cases(), 'value');

        return User::whereHas('privilege', fn (Builder $privilege) => $privilege->whereIn('level', $levels));
    }

    /** Every word must match some part of the name or username. */
    private function matchingName(Builder $query, string $search): Builder
    {
        foreach (preg_split('/\s+/', trim($search)) as $word) {
            $like = '%' . addcslashes($word, '%_\\') . '%';
            $query->where(fn (Builder $name) => $name
                ->where('fname', 'like', $like)
                ->orWhere('lname', 'like', $like)
                ->orWhere('username', 'like', $like));
        }

        return $query;
    }
}
