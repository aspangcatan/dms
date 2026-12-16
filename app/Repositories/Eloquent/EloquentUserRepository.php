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

    public function paginateDmsUsers(?string $search, ?Role $role, int $perPage = 20): LengthAwarePaginator
    {
        $levels = $role ? [$role->value] : array_column(Role::cases(), 'value');

        return User::with('sectionRecord')
            ->whereHas('privilege', fn (Builder $privilege) => $privilege->whereIn('level', $levels))
            // Every word must match some part of the name or username.
            ->when($search, function (Builder $query) use ($search) {
                foreach (preg_split('/\s+/', trim($search)) as $word) {
                    $like = '%' . addcslashes($word, '%_\\') . '%';
                    $query->where(fn (Builder $name) => $name
                        ->where('fname', 'like', $like)
                        ->orWhere('lname', 'like', $like)
                        ->orWhere('username', 'like', $like));
                }
            })
            ->orderBy('lname')
            ->orderBy('fname')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
