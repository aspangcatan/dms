<?php

namespace App\Services;

use App\DataTransferObjects\Access\DocumentAccess;
use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\User;
use App\Repositories\Contracts\UserRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Sharing as people use it: finding a doctor, telling them, and listing. DocumentAccessService holds the rules. */
class DocumentSharingService
{
    private const RECIPIENTS_SHOWN = 10;

    public function __construct(
        private readonly DocumentAccessService $access,
        private readonly UserRepository $users,
        private readonly PermissionService $permissions,
        private readonly RequestActivityService $activities,
        private readonly RequestNotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    /** @return Collection<int, User> doctors who could receive a document from this one */
    public function findRecipients(User $owner, string $search): Collection
    {
        return $this->users->searchDoctors($search, exceptId: $owner->id)
            ->filter(fn (User $doctor) => $this->permissions->has($doctor, Permission::DocumentsAccess))
            ->take(self::RECIPIENTS_SHOWN)
            ->values();
    }

    /** The id comes from the browser, so the access service checks who it belongs to. */
    public function recipient(int $id): User
    {
        return $this->users->findMany([$id])->first() ?? throw new BusinessRuleException('Choose another doctor who has access to this system.');
    }

    public function share(ShareDocumentData $data): DocumentShare
    {
        $share = $this->access->shareDocument($data);
        $this->notifications->documentShared($share);

        return $share;
    }

    public function stop(DocumentShare $share, User $actor, string $reason): void
    {
        $this->access->revokeShare($share, $actor, $reason);
        $this->notifications->shareStopped($share, $actor);
    }

    /** Ends the doctor's own access, which takes every share with it. */
    public function revokeAccess(DocumentAccessGrant $grant, User $actor, string $reason): void
    {
        $this->notifications->sharesEnded($this->access->revokeGrant($grant, $actor, $reason));
    }

    /** @return Collection<int, DocumentShare> shares that work now, made from this doctor's own access */
    public function activeSharesFrom(DocumentAccess $access): Collection
    {
        return $access->grant ? $this->access->activeSharesOf($access->grant) : collect();
    }

    /** @return LengthAwarePaginator<DocumentShare> everything ever shared with this doctor, with is_usable set */
    public function sharedWith(User $doctor): LengthAwarePaginator
    {
        return $this->access->sharesReceivedBy($doctor);
    }

    /** Puts the problem in the history of the request, where Medical Records and the sharing doctor see it. */
    public function reportIssue(DocumentShare $share, User $recipient, string $problem): void
    {
        DB::transaction(function () use ($share, $recipient, $problem) {
            $this->activities->recordSystem(
                $share->document->document_request_id,
                ActivityType::SystemEvent,
                $recipient,
                "{$recipient->name} reported a problem with \"{$share->document->title}\".",
                ['document' => $share->document->public_id, 'reason' => $problem],
            );
            $this->audit->record(AuditAction::ShareIssueReported, $recipient, $share, ['document_id' => $share->request_document_id]);
        });

        $this->notifications->shareIssueReported($share);
    }
}
