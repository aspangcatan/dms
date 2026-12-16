<?php

namespace App\Services;

use App\DataTransferObjects\Requests\RequestActionData;
use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Enums\RequestAction;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Repositories\Contracts\DocumentRequestRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The only place a request changes status. It never touches document access:
 * grants and shares have their own lifecycle in DocumentAccessService.
 */
class RequestWorkflowService
{
    /** Outcomes that no longer hold once a request is reopened. The timeline keeps them. */
    private const CLEARED_ON_REOPEN = [
        'verified_by', 'verified_at', 'approved_by', 'approved_at', 'rejected_by', 'rejected_at', 'rejection_reason',
        'completed_by', 'completed_at', 'closed_by', 'closed_at',
    ];

    public function __construct(
        private readonly DocumentRequestRepository $requests,
        private readonly RequestActivityService $activities,
        private readonly RequestNotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public function perform(RequestActionData $data): DocumentRequest
    {
        $request = DB::transaction(function () use ($data) {
            $request = $this->requests->lock($data->request->id);

            if (! Gate::forUser($data->actor)->allows('act', [$request, $data->action])) {
                throw new BusinessRuleException('You are not allowed to do this.');
            }

            if ($data->action->needsReason() && blank($data->reason)) {
                throw new BusinessRuleException('Enter a reason.');
            }

            $this->move($request, $data->action, $data->actor, $data->reason);

            if ($data->action === RequestAction::RequestClarification) {
                $this->activities->recordMessage($request, $data->actor, $data->reason);
            }

            return $request;
        });

        $this->notifications->statusChanged($request, $data->action);

        return $request;
    }

    /**
     * The doctor's reply ends a clarification. Runs inside the transaction
     * that saves the reply, on a request that is already locked.
     */
    public function clarificationAnswered(DocumentRequest $request, User $doctor): void
    {
        $this->move($request, RequestAction::ResumeVerification, $doctor, null, 'Additional information submitted.');
    }

    /**
     * Publishing the first document finishes processing. Runs inside the
     * publishing transaction, on a request that is already locked.
     */
    public function documentPublished(DocumentRequest $request, User $actor): void
    {
        if ($request->status === RequestStatus::Processing) {
            $this->move($request, RequestAction::MarkPublished, $actor, null);
        }
    }

    /** @return list<RequestAction> what this person can do right now */
    public function availableActions(User $user, DocumentRequest $request): array
    {
        return array_values(array_filter(
            RequestAction::cases(),
            fn (RequestAction $action) => in_array($request->status, $action->allowedFrom(), true)
                && Gate::forUser($user)->allows('act', [$request, $action])
                && ($action !== RequestAction::MarkPublished || $this->requests->hasPublishedDocument($request)),
        ));
    }

    private function move(DocumentRequest $request, RequestAction $action, User $actor, ?string $reason, ?string $summary = null): void
    {
        $from = $request->status;
        $to = $action->to();

        if (! in_array($from, $action->allowedFrom(), true) || ! $from->canBecome($to)) {
            throw new BusinessRuleException("This cannot be done while the request is {$from->label()}. Refresh the page to see its current status.");
        }

        if ($action === RequestAction::MarkPublished && ! $this->requests->hasPublishedDocument($request)) {
            throw new BusinessRuleException('Publish a document first.');
        }

        $changes = ['status' => $to];

        if ($action === RequestAction::Reopen) {
            $changes += array_fill_keys(self::CLEARED_ON_REOPEN, null);
        }

        if ($step = $action->recordedAs()) {
            $changes += ["{$step}_by" => $actor->id, "{$step}_at" => now()];
        }

        if ($action === RequestAction::Reject) {
            $changes['rejection_reason'] = $reason;
        } elseif ($action === RequestAction::Cancel) {
            $changes['cancellation_reason'] = $reason;
        }

        $this->requests->update($request, $changes);

        // The timeline is open to administrators. It shows reasons, but never a clarification
        // question (that belongs to the conversation) or text sent with an action that takes none.
        $shown = $action === RequestAction::RequestClarification || $action->reasonLabel() === null ? null : $reason;
        $this->activities->recordSystem($request->id, ActivityType::StatusChange, $actor, $summary ?? $action->summary(), array_filter([
            'from' => $from->value,
            'to' => $to->value,
            'reason' => $shown,
        ]));
        $this->audit->record(AuditAction::RequestStatusChanged, $actor, $request, [
            'action' => $action->value,
            'from' => $from->value,
            'to' => $to->value,
        ]);
    }
}
