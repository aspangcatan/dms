<?php

namespace App\Services;

use App\Enums\AccessView;
use App\Models\DocumentAccessGrant;
use App\Repositories\Contracts\DocumentAccessRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/** Lets staff watch all document access. Reads only; DocumentAccessService makes the changes. */
class AccessMonitorService
{
    public function __construct(
        private readonly DocumentAccessRepository $access,
        private readonly UserRepository $users,
    ) {
    }

    /** @return LengthAwarePaginator<DocumentAccessGrant> */
    public function list(AccessView $view, ?string $search): LengthAwarePaginator
    {
        return $this->access->paginateGrants($view, DocumentAccessService::soon(), $search, $search ? $this->users->idsMatching($search) : []);
    }

    /** @return list<array{value: string, label: string, count: int}> */
    public function tabs(): array
    {
        return array_map(fn (AccessView $view) => [
            'value' => $view->value,
            'label' => $view->label(),
            'count' => $this->access->countGrants($view, DocumentAccessService::soon()),
        ], AccessView::cases());
    }

    /** @return Collection<int, DocumentAccessGrant> the first to end */
    public function endingSoon(int $limit): Collection
    {
        return $this->access->grantsEndingBy(DocumentAccessService::soon(), $limit);
    }
}
