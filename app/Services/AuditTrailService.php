<?php

namespace App\Services;

use App\DataTransferObjects\Audit\AuditFilters;
use App\Models\AuditLog;
use App\Models\User;
use App\Repositories\Contracts\AuditLogRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Reading the audit log. AuditService writes it. */
class AuditTrailService
{
    /** Details that hold a person's id. */
    private const PEOPLE = ['doctor_id', 'recipient_id'];

    public function __construct(
        private readonly AuditLogRepository $logs,
        private readonly UserRepository $users,
    ) {
    }

    public function list(AuditFilters $filters): LengthAwarePaginator
    {
        $logs = $this->logs->paginate($filters, $filters->person === null ? null : $this->users->idsMatching($filters->person));
        $subjects = $this->logs->describeSubjects($logs->getCollection());
        $people = $this->peopleIn($logs->getCollection());

        return $logs->through(fn (AuditLog $log) => [
            'id' => $log->id,
            'at' => $log->created_at->toIso8601String(),
            'person' => $log->user_id === null ? null : ($people->get($log->user_id)?->name ?? "User {$log->user_id}"),
            'action' => $log->action->label(),
            'subject' => $subjects["{$log->entity_type}:{$log->entity_id}"] ?? $this->personSubject($log, $people),
            'ip_address' => $log->ip_address,
            'details' => $this->details($log->metadata ?? [], $people),
        ]);
    }

    /** @return Collection<int, User> by id; accounts live in another database, so they are read once for the whole page */
    private function peopleIn(Collection $logs): Collection
    {
        $ids = $logs->flatMap(fn (AuditLog $log) => [
            $log->user_id,
            $log->entity_type === 'user' ? $log->entity_id : null,
            ...array_map(fn (string $key) => $log->metadata[$key] ?? null, self::PEOPLE),
        ]);

        return $this->users->findMany($ids->filter()->unique()->values()->all())->keyBy('id');
    }

    private function personSubject(AuditLog $log, Collection $people): ?array
    {
        return $log->entity_type === 'user' && $log->entity_id !== null
            ? ['title' => $people->get($log->entity_id)?->name ?? "User {$log->entity_id}", 'reference_number' => null]
            : null;
    }

    /** @return list<array{label: string, value: string}> */
    private function details(array $metadata, Collection $people): array
    {
        return collect($metadata)->map(fn ($value, $key) => [
            'label' => Str::ucfirst(str_replace('_', ' ', preg_replace('/_id$/', in_array($key, self::PEOPLE, true) ? '' : ' no.', (string) $key))),
            'value' => match (true) {
                in_array($key, self::PEOPLE, true) => $people->get($value)?->name ?? "User {$value}",
                is_bool($value) => $value ? 'Yes' : 'No',
                is_array($value) => $value === [] ? 'None' : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                default => (string) $value,
            },
        ])->values()->all();
    }
}
