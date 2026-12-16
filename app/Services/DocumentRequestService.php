<?php

namespace App\Services;

use App\DataTransferObjects\Requests\RequestFilters;
use App\DataTransferObjects\Requests\SubmitRequestData;
use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\RequestQueue;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Repositories\Contracts\DocumentRequestRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Submitting and listing requests. RequestWorkflowService moves them along. */
class DocumentRequestService
{
    public function __construct(
        private readonly DocumentRequestRepository $requests,
        private readonly UserRepository $users,
        private readonly PermissionService $permissions,
        private readonly RequestActivityService $activities,
        private readonly RequestNotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    /** The doctor is whoever is signed in; the form cannot name someone else. */
    public function submit(SubmitRequestData $data): DocumentRequest
    {
        if (! $this->permissions->has($data->doctor, Permission::RequestsCreate)) {
            throw new BusinessRuleException('You are not allowed to submit requests.');
        }

        $request = DB::transaction(function () use ($data) {
            $request = $this->requests->create($data->toAttributes() + [
                'requested_by' => $data->doctor->id,
                'status' => RequestStatus::Submitted,
            ]);

            $this->activities->recordSystem($request->id, ActivityType::StatusChange, $data->doctor, 'Request submitted.', ['to' => RequestStatus::Submitted->value]);
            $this->audit->record(AuditAction::RequestCreated, $data->doctor, $request, ['category_id' => $data->categoryId]);

            return $request;
        });

        $this->notifications->submitted($request);

        return $request;
    }

    /** Staff see every request; a doctor sees only their own. */
    public function list(User $user, RequestFilters $filters): LengthAwarePaginator
    {
        $requesterId = $this->listedRequesterId($user);
        $doctorIds = $requesterId === null && $filters->search ? $this->users->idsMatching($filters->search) : [];

        return $this->requests->paginate($filters, $requesterId, $doctorIds);
    }

    /** @return list<array{value: string, label: string, count: int}> */
    public function queues(User $user): array
    {
        $counts = $this->requests->countByStatus($this->listedRequesterId($user));

        return array_map(fn (RequestQueue $queue) => [
            'value' => $queue->value,
            'label' => $queue->label(),
            'count' => array_sum(array_map(fn (RequestStatus $status) => $counts[$status->value] ?? 0, $queue->statuses())),
        ], RequestQueue::cases());
    }

    public function defaultQueue(User $user): RequestQueue
    {
        return $this->permissions->has($user, Permission::RequestsProcess) ? RequestQueue::Incoming : RequestQueue::All;
    }

    public function details(DocumentRequest $request, bool $withConversation): DocumentRequest
    {
        return $this->requests->loadDetails($request, $withConversation);
    }

    /** Whose requests this person sees in lists: null = everyone's. */
    public function listedRequesterId(User $user): ?int
    {
        return $this->permissions->has($user, Permission::RequestsViewAll) ? null : $user->id;
    }
}
