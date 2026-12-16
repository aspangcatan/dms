<?php

namespace App\Repositories\Contracts;

use App\DataTransferObjects\Audit\AuditFilters;
use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AuditLogRepository
{
    public function create(array $attributes): AuditLog;

    public function countSince(User $user, AuditAction $action, CarbonInterface $since): int;

    /** @param list<int>|null $userIds null = everyone */
    public function paginate(AuditFilters $filters, ?array $userIds, int $perPage = 30): LengthAwarePaginator;

    /**
     * What the entries are about, without one query per entry.
     *
     * @param Collection<int, AuditLog> $logs
     * @return array<string, array{title: string, reference_number: ?string}> by "entity_type:entity_id"
     */
    public function describeSubjects(Collection $logs): array;
}
