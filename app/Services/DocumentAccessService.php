<?php

namespace App\Services;

use App\DataTransferObjects\Access\DocumentAccess;
use App\DataTransferObjects\Access\ExtendAccessData;
use App\DataTransferObjects\Access\GrantAccessData;
use App\DataTransferObjects\Access\ShareDocumentData;
use App\Enums\AccessStatus;
use App\Enums\ActivityType;
use App\Enums\AuditAction;
use App\Enums\Permission;
use App\Enums\Setting;
use App\Exceptions\BusinessRuleException;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use App\Repositories\Contracts\DocumentAccessRepository;
use App\Repositories\Contracts\UserRepository;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The only place that decides who may open a document, and the only writer of
 * grants and shares. Controllers, policies and listings must all come through
 * here rather than checking expiry or revocation themselves.
 *
 * A share is never independent: it is usable only while the exact grant it was
 * made from is usable, and only while the doctor who shared it may still open
 * documents (active account, Doctor role, documents.access).
 */
class DocumentAccessService
{
    /** Access that ends within this many days is pointed out on pages. Reminders have their own setting. */
    private const SOON_DAYS = 3;

    public function __construct(
        private readonly DocumentAccessRepository $access,
        private readonly UserRepository $users,
        private readonly PermissionService $permissions,
        private readonly SettingsService $settings,
        private readonly AuditService $audit,
        private readonly RequestActivityService $activities,
    ) {
    }

    // ------------------------------------------------------------------ reading

    /** What the doctor may do right now, or null for no access. Always read fresh. */
    public function getDocumentAccess(User $user, RequestDocument $document): ?DocumentAccess
    {
        if (! $this->permissions->has($user, Permission::DocumentsAccess)) {
            return null;
        }

        if ($grant = $this->access->currentGrant($document, $user)) {
            return DocumentAccess::throughGrant($grant, $this->mayShare($user, $grant));
        }

        $share = $this->access->currentShare($document, $user, $this->eligibleSharersFor($user));

        return $share ? DocumentAccess::throughShare($share) : null;
    }

    public function canViewDocument(User $user, RequestDocument $document): bool
    {
        return $this->getDocumentAccess($user, $document) !== null;
    }

    public function canDownloadDocument(User $user, RequestDocument $document): bool
    {
        return (bool) $this->getDocumentAccess($user, $document)?->canDownload;
    }

    public function canShareDocument(User $user, RequestDocument $document): bool
    {
        return (bool) $this->getDocumentAccess($user, $document)?->canShare;
    }

    public function getEffectiveExpiration(User $user, RequestDocument $document): ?CarbonInterface
    {
        return $this->getDocumentAccess($user, $document)?->expiresAt;
    }

    /** Whether the requesting doctor's own access is still running. Pass a published document. */
    public function hasCurrentGrant(RequestDocument $document): bool
    {
        $doctor = $document->request->requester;

        return $doctor !== null && $this->access->currentGrant($document, $doctor) !== null;
    }

    /** The access that staff can extend or revoke, even while the document is taken down or blocked. */
    public function runningGrant(RequestDocument $document): DocumentAccessGrant
    {
        return $this->access->runningGrant($document) ?? throw new BusinessRuleException('This access has already ended.');
    }

    /** The doctor's own past access, and access to documents that are taken down or blocked. */
    public function unusableGrants(User $user): LengthAwarePaginator
    {
        return $this->access->unusableGrants($user);
    }

    /** For display. The stored status lags behind the clock until the scheduler runs. */
    public function statusOf(DocumentAccessGrant $grant): AccessStatus
    {
        return $grant->status === AccessStatus::Active && $grant->expires_at->lessThanOrEqualTo(now()) ? AccessStatus::Expired : $grant->status;
    }

    /** For display, like statusOf(). A share ends with the access it came from. */
    public function statusOfShare(DocumentShare $share): AccessStatus
    {
        return match (true) {
            $share->status !== AccessStatus::Active => $share->status,
            $share->expires_at->lessThanOrEqualTo(now()) => AccessStatus::Expired,
            default => $this->statusOf($share->grant),
        };
    }

    /** @return Collection<int, DocumentShare> */
    public function activeSharesOf(DocumentAccessGrant $grant): Collection
    {
        return $this->access->activeSharesOf($grant);
    }

    /** Every share this doctor received. is_usable tells which ones open the document right now. */
    public function sharesReceivedBy(User $user): LengthAwarePaginator
    {
        $shares = $this->access->sharesReceivedBy($user);
        $usable = $this->permissions->has($user, Permission::DocumentsAccess)
            ? $this->access->usableShareIds($shares->modelKeys(), $this->eligibleSharersFor($user))
            : [];
        $shares->each(fn (DocumentShare $share) => $share->is_usable = in_array($share->id, $usable, true));

        return $shares;
    }

    /** Base query for every list, search and count of documents shown to a doctor. */
    public function viewableDocuments(User $user): Builder
    {
        $query = $this->access->viewableDocuments($user, $this->eligibleSharersFor($user));

        return $this->permissions->has($user, Permission::DocumentsAccess) ? $query : $query->whereRaw('1 = 0');
    }

    /**
     * Doctors who shared something with this user and may still open documents
     * themselves. Accounts and roles live in tdh_user, so this is checked live.
     *
     * @return list<int>
     */
    private function eligibleSharersFor(User $user): array
    {
        return $this->users->findMany($this->access->currentShareOwnerIds($user))
            ->filter(fn (User $owner) => $this->permissions->has($owner, Permission::DocumentsAccess))
            ->modelKeys();
    }

    public static function soon(): CarbonImmutable
    {
        return CarbonImmutable::now()->addDays(self::SOON_DAYS);
    }

    /** When access given now for this many days would end. */
    public function calculateExpiration(int $days): CarbonImmutable
    {
        $end = CarbonImmutable::now()->addDays($days);

        return $this->settings->get(Setting::CountCalendarDays) ? $end->endOfDay()->startOfSecond() : $end->startOfSecond();
    }

    // ------------------------------------------------------------------ writing

    public function grantOriginalAccess(GrantAccessData $data): DocumentAccessGrant
    {
        $this->requirePermission($data->grantedBy, Permission::DocumentsManage);
        $this->requireValidDays($data->days);

        return $this->refusingDuplicates('This doctor already has active access to the document.', function () use ($data) {
            $document = $this->access->lockAvailableDocument($data->document->id)
                ?? throw new BusinessRuleException('This document is not published, or it is blocked.');

            $doctor = $document->request->requester;

            if ($doctor === null || ! $this->permissions->has($doctor, Permission::DocumentsAccess)) {
                throw new BusinessRuleException('The requesting doctor no longer has access to this system.');
            }

            // Expired but not yet marked by the scheduler: close it first.
            $this->access->lockLapsedGrants($document->id, $doctor->id)->each(fn (DocumentAccessGrant $grant) => $this->expireGrant($grant));

            $grant = $this->access->createGrant([
                'request_document_id' => $document->id,
                'user_id' => $doctor->id,
                'can_download' => $data->canDownload,
                'can_share' => $data->canShare,
                'granted_by' => $data->grantedBy->id,
                'granted_at' => now(),
                'expires_at' => $this->calculateExpiration($data->days),
                'status' => AccessStatus::Active,
                'active_key' => "{$document->id}:{$doctor->id}",
            ]);

            $this->audit->record(AuditAction::AccessGranted, $data->grantedBy, $grant, [
                'document_id' => $document->id,
                'doctor_id' => $doctor->id,
                'category_days' => $document->category->access_days,
                'days' => $data->days,
                'expires_at' => $grant->expires_at->toDateTimeString(),
                'can_download' => $data->canDownload,
                'can_share' => $data->canShare,
            ]);
            $this->activity($document, ActivityType::AccessGranted, $data->grantedBy, "Access given to \"{$document->title}\" until {$this->display($grant->expires_at)}.");

            return $grant;
        });
    }

    public function shareDocument(ShareDocumentData $data): DocumentShare
    {
        $this->requireValidDays($data->days);

        return $this->refusingDuplicates('You already share this document with that doctor.', function () use ($data) {
            $document = $this->access->lockAvailableDocument($data->document->id);
            // Same decision as opening the document, then re-read under a lock.
            $access = $document ? $this->getDocumentAccess($data->owner, $document) : null;
            $grant = $access?->canShare ? $this->access->lockCurrentGrant($access->grant->id) : null;

            if ($grant === null || ! $grant->can_share) {
                throw new BusinessRuleException('You cannot share this document.');
            }

            if ($data->recipient->is($data->owner) || ! $this->permissions->has($data->recipient, Permission::DocumentsAccess)) {
                throw new BusinessRuleException('Choose another doctor who has access to this system.');
            }

            $this->access->lockLapsedShares($grant->id, $data->recipient->id)->each(fn (DocumentShare $share) => $this->expireShare($share));

            $share = $this->access->createShare([
                'document_access_grant_id' => $grant->id,
                'request_document_id' => $document->id,
                'owner_user_id' => $data->owner->id,
                'recipient_user_id' => $data->recipient->id,
                'can_download' => $data->canDownload && $grant->can_download,
                'shared_by' => $data->owner->id,
                'shared_at' => now(),
                'expires_at' => $this->calculateExpiration($data->days)->min($grant->expires_at),
                'status' => AccessStatus::Active,
                'active_key' => "{$grant->id}:{$data->recipient->id}",
            ]);

            $this->audit->record(AuditAction::DocumentShared, $data->owner, $share, [
                'document_id' => $document->id,
                'grant_id' => $grant->id,
                'recipient_id' => $data->recipient->id,
                'days' => $data->days,
                'expires_at' => $share->expires_at->toDateTimeString(),
                'can_download' => $share->can_download,
            ]);
            $this->activity($document, ActivityType::DocumentShared, $data->owner, "\"{$document->title}\" shared with {$data->recipient->name} until {$this->display($share->expires_at)}.");

            return $share;
        });
    }

    /** Shares keep their own expiry: extending the original never lengthens them. */
    public function extendAccess(ExtendAccessData $data): DocumentAccessGrant
    {
        $this->requirePermission($data->extendedBy, Permission::AccessExtend);
        $this->requireValidDays($data->days);

        if (! $this->settings->get(Setting::AllowExtension)) {
            throw new BusinessRuleException('Extending access is turned off in the system settings.');
        }

        return DB::transaction(function () use ($data) {
            $grant = $this->lockGrantOrFail($data->grant);
            $previous = $grant->expires_at;
            $new = $this->calculateExpiration($data->days);

            if ($new->lessThanOrEqualTo($previous)) {
                throw new BusinessRuleException("Choose a date later than the current expiry, {$this->display($previous)}.");
            }

            $this->access->updateGrant($grant, ['expires_at' => $new, 'expiry_reminded_at' => null]);
            $this->access->createExtension([
                'document_access_grant_id' => $grant->id,
                'previous_expires_at' => $previous,
                'new_expires_at' => $new,
                'reason' => $data->reason,
                'extended_by' => $data->extendedBy->id,
            ]);

            $this->audit->record(AuditAction::AccessExtended, $data->extendedBy, $grant, [
                'document_id' => $grant->request_document_id,
                'previous_expires_at' => $previous->toDateTimeString(),
                'new_expires_at' => $new->toDateTimeString(),
            ]);
            $this->activity($grant->document, ActivityType::AccessExtended, $data->extendedBy, "Access to \"{$grant->document->title}\" extended to {$this->display($new)}.");

            return $grant;
        });
    }

    /**
     * Ends the doctor's access and every share made from it.
     *
     * @return Collection<int, DocumentShare> the shares that ended
     */
    public function revokeGrant(DocumentAccessGrant $grant, User $actor, string $reason): Collection
    {
        $this->requirePermission($actor, Permission::AccessRevoke);

        return DB::transaction(function () use ($grant, $actor, $reason) {
            $grant = $this->lockGrantOrFail($grant);
            $this->access->updateGrant($grant, $this->revocation($actor, $reason));
            $this->audit->record(AuditAction::AccessRevoked, $actor, $grant, ['document_id' => $grant->request_document_id]);
            $this->activity($grant->document, ActivityType::AccessRevoked, $actor, "Access to \"{$grant->document->title}\" revoked.");

            return $this->access->lockActiveSharesOf($grant)->each(fn (DocumentShare $share) => $this->endShare($share, $actor, 'The original access was revoked.'));
        });
    }

    /** Ends one recipient's access only. Allowed for the doctor who shared it and for Medical Records. */
    public function revokeShare(DocumentShare $share, User $actor, string $reason): void
    {
        $isOwner = $share->owner_user_id === $actor->id && $this->permissions->has($actor, Permission::DocumentsAccess);

        if (! $isOwner) {
            $this->requirePermission($actor, Permission::AccessRevoke);
        }

        DB::transaction(function () use ($share, $actor, $reason) {
            $share = $this->access->lockCurrentShare($share->id)
                ?? throw new BusinessRuleException('This share has already ended.');

            $this->endShare($share, $actor, $reason);
        });
    }

    /**
     * Grants whose doctor should now hear that they end soon. Each one is marked,
     * so it is returned once; extending the access clears the mark. Access that
     * was given for no longer than the reminder period is left out, because the
     * doctor was told moments ago.
     *
     * @return Collection<int, DocumentAccessGrant>
     */
    public function claimDueReminders(): Collection
    {
        $days = $this->settings->get(Setting::ExpiryReminderDays);

        if ($days < 1) {
            return collect();
        }

        return $this->access->unremindedGrantIds(now()->addDays($days))
            ->map(fn (int $id) => DB::transaction(function () use ($id, $days) {
                $grant = $this->access->lockCurrentGrant($id);
                $isDue = $grant !== null
                    && $grant->expiry_reminded_at === null
                    && $grant->expires_at->lessThanOrEqualTo(now()->addDays($days))
                    && $grant->granted_at->lessThan($grant->expires_at->copy()->subDays($days));

                return $isDue ? $this->access->updateGrant($grant, ['expiry_reminded_at' => now()]) : null;
            }))
            ->filter()
            ->values();
    }

    /**
     * Marks everything past its end date, one at a time so that one failure
     * does not hold back the rest. A grant takes its remaining shares with it.
     *
     * @return array{expired: int, failed: int}
     */
    public function expireLapsedAccess(): array
    {
        $count = ['expired' => 0, 'failed' => 0];
        $mark = function (callable $work) use (&$count) {
            try {
                $count['expired'] += DB::transaction($work) ? 1 : 0;
            } catch (Throwable $exception) {
                report($exception);
                $count['failed']++;
            }
        };

        foreach ($this->access->lapsedGrantIds() as $id) {
            $mark(function () use ($id) {
                // Read again under a lock: it may have been extended a moment ago.
                $grant = $this->access->lockLapsedGrant($id);
                $grant && $this->expireGrant($grant);

                return $grant !== null;
            });
        }

        foreach ($this->access->lapsedShareIds() as $id) {
            $mark(function () use ($id) {
                $share = $this->access->lockLapsedShare($id);
                $share && $this->expireShare($share);

                return $share !== null;
            });
        }

        return $count;
    }

    // ------------------------------------------------------------------ helpers

    private function mayShare(User $user, DocumentAccessGrant $grant): bool
    {
        return $grant->can_share
            && $this->settings->get(Setting::SharingEnabled)
            && $this->permissions->has($user, Permission::DocumentsShare);
    }

    private function requirePermission(User $user, Permission $permission): void
    {
        if (! $this->permissions->has($user, $permission)) {
            throw new BusinessRuleException('You are not allowed to do this.');
        }
    }

    private function requireValidDays(int $days): void
    {
        $max = $this->settings->get(Setting::MaxAccessDays);

        if ($days < 1 || $days > $max) {
            throw new BusinessRuleException("Choose between 1 and {$max} days.");
        }

        if (! $this->settings->get(Setting::AllowCustomDuration) && ! $this->isListedDuration($days)) {
            throw new BusinessRuleException('Choose one of the listed durations.');
        }
    }

    private function isListedDuration(int $days): bool
    {
        return in_array($days, $this->settings->get(Setting::DurationChoices), true);
    }

    private function lockGrantOrFail(DocumentAccessGrant $grant): DocumentAccessGrant
    {
        return $this->access->lockCurrentGrant($grant->id)
            ?? throw new BusinessRuleException('This access has already ended.');
    }

    private function revocation(User $actor, string $reason): array
    {
        return [
            'status' => AccessStatus::Revoked,
            'active_key' => null,
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ];
    }

    private function endShare(DocumentShare $share, User $actor, string $reason): void
    {
        $this->access->updateShare($share, $this->revocation($actor, $reason));
        $this->audit->record(AuditAction::ShareRevoked, $actor, $share, [
            'document_id' => $share->request_document_id,
            'grant_id' => $share->document_access_grant_id,
            'recipient_id' => $share->recipient_user_id,
        ]);
        $this->activity($share->document, ActivityType::ShareRevoked, $actor, "{$share->recipient?->name} no longer has shared access to \"{$share->document->title}\".");
    }

    private function expireGrant(DocumentAccessGrant $grant): void
    {
        $this->access->updateGrant($grant, ['status' => AccessStatus::Expired, 'active_key' => null]);
        $this->audit->record(AuditAction::AccessExpired, null, $grant, ['document_id' => $grant->request_document_id]);
        $this->activity($grant->document, ActivityType::AccessExpired, null, "Access to \"{$grant->document->title}\" expired.");

        $this->access->lockActiveSharesOf($grant)->each(fn (DocumentShare $share) => $this->expireShare($share));
    }

    private function expireShare(DocumentShare $share): void
    {
        $this->access->updateShare($share, ['status' => AccessStatus::Expired, 'active_key' => null]);
        $this->audit->record(AuditAction::ShareExpired, null, $share, [
            'document_id' => $share->request_document_id,
            'grant_id' => $share->document_access_grant_id,
        ]);
    }

    private function activity(RequestDocument $document, ActivityType $type, ?User $actor, string $message): void
    {
        $this->activities->recordSystem($document->document_request_id, $type, $actor, $message, ['document' => $document->public_id]);
    }

    private function display(CarbonInterface $moment): string
    {
        return $moment->format('M j, Y g:i A');
    }

    /** Runs in a transaction; the unique active_key index decides between simultaneous requests. */
    private function refusingDuplicates(string $message, callable $work): mixed
    {
        try {
            return DB::transaction($work);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000' && str_contains($exception->getMessage(), 'active_key')) {
                throw new BusinessRuleException($message, previous: $exception);
            }

            throw $exception;
        }
    }
}
