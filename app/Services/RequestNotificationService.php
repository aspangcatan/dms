<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\RequestAction;
use App\Enums\Role;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentRequest;
use App\Models\DocumentShare;
use App\Models\User;
use App\Notifications\RequestNotification;
use App\Repositories\Contracts\RequestActivityRepository;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Decides who hears about what. Called after the change is committed, and a
 * failure here is logged without undoing or hiding the change.
 * Texts never contain patient details, reasons or message text.
 */
class RequestNotificationService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly RequestActivityRepository $activities,
        private readonly PermissionService $permissions,
    ) {
    }

    public function submitted(DocumentRequest $request): void
    {
        $this->send(fn () => $this->processingStaff(), $request, 'New document request', 'A doctor submitted a new request.');
    }

    public function statusChanged(DocumentRequest $request, RequestAction $action): void
    {
        $text = match ($action) {
            RequestAction::Receive => ['Request received', 'Medical Records received your request.'],
            RequestAction::RequestClarification => ['Clarification needed', 'Medical Records asked for more information about your request.'],
            RequestAction::Approve => ['Request approved', 'Your request was approved.'],
            RequestAction::Reject => ['Request rejected', 'Your request was rejected. Open it to see the reason.'],
            default => null,
        };

        if ($text !== null) {
            $this->send(fn () => collect([$request->requester])->filter(), $request, ...$text);
        } elseif ($action === RequestAction::Cancel) {
            $this->send(fn () => $this->processingStaff(), $request, 'Request cancelled', 'The doctor cancelled this request.');
        }
    }

    public function documentPublished(DocumentRequest $request): void
    {
        $this->send(fn () => collect([$request->requester])->filter(), $request, 'Document available', 'A document you requested is ready to view.');
    }

    public function messagePosted(DocumentRequest $request, User $sender): void
    {
        $fromDoctor = $request->requested_by === $sender->id;

        $this->send(
            fn () => $fromDoctor ? $this->staffHandling($request) : collect([$request->requester])->filter(),
            $request,
            'New message',
            $fromDoctor ? 'The requesting doctor sent a message.' : 'Medical Records sent you a message.',
        );
    }

    public function accessEnding(DocumentAccessGrant $grant): void
    {
        $this->send(fn () => collect([$grant->user])->filter(), $grant->document->request, 'Access ends soon', "Your access to a document ends on {$grant->expires_at->format('M j, Y g:i A')}.");
    }

    /** Tells administrators that someone keeps trying to open what they may not. */
    public function repeatedRefusals(User $person, int $count): void
    {
        rescue(fn () => Notification::send(
            $this->users->withRole(Role::Admin)->filter(fn (User $admin) => $this->permissions->has($admin, Permission::AuditView)),
            new RequestNotification(null, 'Repeated refused access', "{$person->name} was refused access {$count} times in the last hour.", '/admin/audit-logs?' . http_build_query(['action' => AuditAction::AccessRefused->value, 'person' => $person->username])),
        ));
    }

    public function documentShared(DocumentShare $share): void
    {
        $this->sendToRecipient($share, 'Document shared with you', "{$share->owner->name} shared a document with you.");
    }

    /** One share was stopped, by the doctor who made it or by Medical Records. */
    public function shareStopped(DocumentShare $share, User $actor): void
    {
        $this->sharesEnded(collect([$share]));

        if ($actor->id !== $share->owner_user_id) {
            $this->send(fn () => collect([$share->owner])->filter(), $share->document->request, 'Sharing stopped', 'Medical Records stopped one of your shared documents.');
        }
    }

    /** @param Collection<int, DocumentShare> $shares */
    public function sharesEnded(Collection $shares): void
    {
        $shares->each(fn (DocumentShare $share) => $this->sendToRecipient($share, 'Shared access ended', 'You can no longer open a document that was shared with you.'));
    }

    public function shareIssueReported(DocumentShare $share): void
    {
        $this->send(fn () => $this->staffHandling($share->document->request), $share->document->request, 'Problem with a document', 'A doctor reported a problem with a shared document. See the history of the request.');
    }

    /** The recipient cannot open the request, so this has no reference number and links to their own list. */
    private function sendToRecipient(DocumentShare $share, string $title, string $message): void
    {
        rescue(fn () => Notification::send(collect([$share->recipient])->filter(), new RequestNotification(null, $title, $message, '/shared-with-me')));
    }

    /** Staff who already worked on the request, or everyone when nobody has yet. */
    private function staffHandling(DocumentRequest $request): Collection
    {
        $staff = $this->processingStaff();
        $handling = $staff->whereIn('id', $this->activities->participantIds($request));

        return $handling->isNotEmpty() ? $handling : $staff;
    }

    private function processingStaff(): Collection
    {
        return $this->users->withRole(Role::MedicalRecords)
            ->filter(fn (User $user) => $this->permissions->has($user, Permission::RequestsProcess));
    }

    private function send(callable $recipients, DocumentRequest $request, string $title, string $message): void
    {
        rescue(fn () => Notification::send($recipients(), new RequestNotification($request->reference_number, $title, $message)));
    }
}
