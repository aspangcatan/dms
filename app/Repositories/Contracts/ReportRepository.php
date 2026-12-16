<?php

namespace App\Repositories\Contracts;

use App\DataTransferObjects\Reports\ReportFilters;
use Illuminate\Support\Collection;

/** Counts only. Requests belong to the day they were submitted, access to the day it was given. */
interface ReportRepository
{
    /** @return array<string, int> by status value */
    public function requestsByStatus(ReportFilters $filters): array;

    /** @return array<string, int> by category name, largest first */
    public function requestsByCategory(ReportFilters $filters): array;

    /** @return array<int, int> by user id, largest first */
    public function requestsByDoctor(ReportFilters $filters): array;

    /** @return Collection<int, object{submitted_at: string, first_access_at: string}> one per request that got a document */
    public function firstAccessTimes(ReportFilters $filters): Collection;

    /** @return array{given: int, open: int, revoked: int, shared: int} */
    public function accessCounts(ReportFilters $filters): array;

    /** @return Collection<int, object{status: string, total: int, oldest: string}> unfinished requests right now */
    public function waitingNow(array $statuses): Collection;

    /** @return Collection<int, object{user_id: int, action: string, total: int}> */
    public function activity(ReportFilters $filters, array $actions): Collection;
}
