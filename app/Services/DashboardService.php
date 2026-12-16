<?php

namespace App\Services;

use App\DataTransferObjects\Reports\ReportFilters;
use App\Enums\Permission;
use App\Enums\RequestStatus;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Repositories\Contracts\DocumentRequestRepository;
use Illuminate\Support\Collection;

/** The home page: first what is waiting for this person, then everything else. */
class DashboardService
{
    private const SHOWN = 5;

    /** Stages where the next step belongs to Medical Records, not to the doctor. */
    private const STAFF_TURN = [
        RequestStatus::Submitted, RequestStatus::Received, RequestStatus::UnderVerification,
        RequestStatus::Approved, RequestStatus::Processing,
    ];

    public function __construct(
        private readonly DocumentRequestRepository $requests,
        private readonly DocumentRequestService $requestService,
        private readonly DoctorDocumentService $documents,
        private readonly AccessMonitorService $monitor,
        private readonly ReportService $reports,
        private readonly PermissionService $permissions,
    ) {
    }

    /** @return Collection<int, DocumentRequest>|null oldest first; null when this person never has a turn */
    public function waitingFor(User $user): ?Collection
    {
        return match (true) {
            $this->permissions->has($user, Permission::RequestsProcess) => $this->requests->oldestIn(self::STAFF_TURN, $this->requestService->listedRequesterId($user), self::SHOWN),
            $this->permissions->has($user, Permission::RequestsViewOwn) => $this->requests->oldestIn([RequestStatus::ForClarification], $user->id, self::SHOWN),
            default => null,
        };
    }

    /** @return Collection<int, DocumentRequest> */
    public function recent(User $user): Collection
    {
        return $this->requests->latest($this->requestService->listedRequesterId($user), self::SHOWN);
    }

    /** @return Collection<int, DocumentAccessGrant>|null access that ends soon, for staff who can extend it */
    public function endingAccess(User $user): ?Collection
    {
        return $this->permissions->has($user, Permission::AccessExtend) ? $this->monitor->endingSoon(self::SHOWN) : null;
    }

    /** @return array|null the last 30 days in numbers, for people who see reports */
    public function figures(User $user): ?array
    {
        return $this->permissions->has($user, Permission::ReportsView) ? $this->reports->figures(ReportFilters::fromArray([])) : null;
    }

    /** @return list<array>|null documents a doctor can open now; null for everyone else */
    public function readyDocuments(User $user): ?array
    {
        if (! $this->permissions->has($user, Permission::DocumentsAccess)) {
            return null;
        }

        return $this->documents->ready($user, self::SHOWN);
    }
}
