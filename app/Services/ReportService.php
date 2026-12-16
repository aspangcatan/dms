<?php

namespace App\Services;

use App\DataTransferObjects\Reports\ReportFilters;
use App\Enums\AuditAction;
use App\Enums\RequestStatus;
use App\Repositories\Contracts\ReportRepository;
use App\Repositories\Contracts\UserRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Numbers about how the system is used. Never names documents or patients. */
class ReportService
{
    private const PEOPLE_SHOWN = 20;

    private const NO_DEPARTMENT = 'No department';

    /** Column of the activity table => what it counts. */
    private const ACTIVITY = [
        'sign_ins' => [AuditAction::LoggedIn],
        'opened' => [AuditAction::DocumentViewed, AuditAction::DocumentPreviewed],
        'downloaded' => [AuditAction::DocumentDownloaded],
        'refused' => [AuditAction::AccessRefused],
    ];

    public function __construct(
        private readonly ReportRepository $reports,
        private readonly UserRepository $users,
    ) {
    }

    public function build(ReportFilters $filters): array
    {
        $doctors = $this->reports->requestsByDoctor($filters);
        $people = $this->people(array_keys($doctors));

        return $this->figures($filters) + [
            'categories' => $this->rows($this->reports->requestsByCategory($filters)),
            'departments' => $this->rows(collect($doctors)
                ->groupBy(fn (int $total, int $id) => $people->get($id)?->sectionRecord?->description ?? self::NO_DEPARTMENT, preserveKeys: true)
                ->map->sum()->sortDesc()->all()),
            'doctors' => collect($doctors)->take(self::PEOPLE_SHOWN)
                ->map(fn (int $total, int $id) => ['label' => $people->get($id)?->name ?? 'Former user', 'total' => $total])->values()->all(),
            'activity' => $this->activity($filters),
        ];
    }

    /** The headline numbers, also shown on the dashboard. */
    public function figures(ReportFilters $filters): array
    {
        return [
            'requests' => $this->requestCounts($filters),
            'days_to_document' => $this->typicalDays($this->reports->firstAccessTimes($filters)),
            'access' => $this->accessCounts($filters),
        ];
    }

    /** @return array{submitted: int, open: int, completed: int, rejected: int, cancelled: int} */
    private function requestCounts(ReportFilters $filters): array
    {
        $counts = $this->reports->requestsByStatus($filters);
        $sum = fn (RequestStatus ...$statuses) => array_sum(array_map(fn (RequestStatus $status) => $counts[$status->value] ?? 0, $statuses));

        return [
            'submitted' => array_sum($counts),
            'open' => $sum(...self::unfinished()),
            'completed' => $sum(RequestStatus::Completed, RequestStatus::Closed),
            'rejected' => $sum(RequestStatus::Rejected),
            'cancelled' => $sum(RequestStatus::Cancelled),
        ];
    }

    private function accessCounts(ReportFilters $filters): array
    {
        $counts = $this->reports->accessCounts($filters);

        return $counts + ['expired' => $counts['given'] - $counts['open'] - $counts['revoked']];
    }

    /** @return list<array{status: string, label: string, total: int, oldest: string}> in the order of the workflow */
    public function waitingNow(): array
    {
        $rows = $this->reports->waitingNow(self::unfinished())->keyBy('status');

        return collect(self::unfinished())
            ->filter(fn (RequestStatus $status) => $rows->has($status->value))
            ->map(fn (RequestStatus $status) => [
                'status' => $status->value,
                'label' => $status->label(),
                'total' => (int) $rows[$status->value]->total,
                'oldest' => CarbonImmutable::parse($rows[$status->value]->oldest)->toIso8601String(),
            ])->values()->all();
    }

    /** @return list<RequestStatus> */
    private static function unfinished(): array
    {
        return array_values(array_filter(RequestStatus::cases(), fn (RequestStatus $status) => $status->isOpen() && $status !== RequestStatus::Completed));
    }

    /** The middle value, so that one very old request does not distort it. Null when nothing was published. */
    private function typicalDays(Collection $times): ?float
    {
        $days = $times->map(fn ($row) => CarbonImmutable::parse($row->submitted_at)->diffInMinutes(CarbonImmutable::parse($row->first_access_at)) / 1440);

        return $days->isEmpty() ? null : round((float) $days->median(), 1);
    }

    private function activity(ReportFilters $filters): array
    {
        $rows = $this->reports->activity($filters, array_merge(...array_values(self::ACTIVITY)))->groupBy('user_id')
            ->map(fn (Collection $own) => collect(self::ACTIVITY)
                ->map(fn (array $actions) => (int) $own->whereIn('action', array_map(fn (AuditAction $action) => $action->value, $actions))->sum('total')))
            ->sortByDesc(fn (Collection $counts) => $counts->sum())
            ->take(self::PEOPLE_SHOWN);
        $people = $this->people($rows->keys()->all());

        return $rows->map(fn (Collection $counts, int $id) => [
            'id' => $id,
            'name' => $people->get($id)?->name ?? 'Former user',
            'role' => $people->get($id)?->role?->label(),
        ] + $counts->all())->values()->all();
    }

    /** @return Collection<int, \App\Models\User> by id, with their department */
    private function people(array $ids): Collection
    {
        return $this->users->findMany($ids)->load('sectionRecord')->keyBy('id');
    }

    /** @param array<string, int> $totals */
    private function rows(array $totals): array
    {
        return array_map(fn ($label, int $total) => ['label' => (string) $label, 'total' => $total], array_keys($totals), $totals);
    }
}
