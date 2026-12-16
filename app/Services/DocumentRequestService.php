<?php

namespace App\Services;

use App\DataTransferObjects\Requests\PatientData;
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

/** Submitting, listing and correcting requests. RequestWorkflowService moves them along. */
class DocumentRequestService
{
    private const PATIENT_LABELS = [
        'patient_hospital_number' => 'hospital number',
        'patient_last_name' => 'last name',
        'patient_first_name' => 'first name',
        'patient_middle_name' => 'middle name',
        'patient_suffix' => 'suffix',
        'patient_birthdate' => 'date of birth',
    ];

    public function __construct(
        private readonly DocumentRequestRepository $requests,
        private readonly UserRepository $users,
        private readonly PermissionService $permissions,
        private readonly PrivateFileService $files,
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

        $request = $this->files->transaction(function ($store) use ($data) {
            $request = $this->requests->create($data->toAttributes() + [
                'requested_by' => $data->doctor->id,
                'status' => RequestStatus::Submitted,
            ]);

            $this->activities->recordSystem($request->id, ActivityType::StatusChange, $data->doctor, 'Request submitted.', ['to' => RequestStatus::Submitted->value]);
            $this->activities->attach($request, null, $data->doctor, $data->attachments, $store);
            $this->audit->record(AuditAction::RequestCreated, $data->doctor, $request, [
                'category_id' => $data->categoryId,
                'attachments' => count($data->attachments),
            ]);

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

    /** Which fields changed is recorded; the values are not, because they identify a patient. */
    public function correctPatient(DocumentRequest $request, PatientData $patient, User $actor): void
    {
        if (! $this->permissions->has($actor, Permission::RequestsProcess)) {
            throw new BusinessRuleException('You are not allowed to do this.');
        }

        DB::transaction(function () use ($request, $patient, $actor) {
            $request = $this->requests->lock($request->id);

            if (! $this->canCorrectPatient($request)) {
                throw new BusinessRuleException('Patient details can no longer be changed for this request.');
            }

            $request->fill($patient->toAttributes());
            $fields = array_keys($request->getDirty());

            if ($fields === []) {
                return;
            }

            $this->requests->update($request, []);
            $this->audit->record(AuditAction::RequestPatientCorrected, $actor, $request, ['fields' => $fields]);
            $this->activities->recordSystem(
                $request->id,
                ActivityType::SystemEvent,
                $actor,
                'Patient details corrected: ' . implode(', ', array_map(fn (string $field) => self::PATIENT_LABELS[$field], $fields)) . '.',
            );
        });
    }

    /** Once a document went out, the details must keep describing the patient it was issued for. */
    public function canCorrectPatient(DocumentRequest $request): bool
    {
        return $request->status->isOpen() && ! $this->requests->hasEverPublished($request);
    }

    public function details(DocumentRequest $request, bool $withConversation): DocumentRequest
    {
        return $this->requests->loadDetails($request, $withConversation);
    }

    private function listedRequesterId(User $user): ?int
    {
        return $this->permissions->has($user, Permission::RequestsViewAll) ? null : $user->id;
    }
}
