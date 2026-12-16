<?php

namespace App\Repositories\Contracts;

use App\Enums\AccessView;
use App\Models\DocumentAccessExtension;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Queries behind DocumentAccessService. "Current" means usable at this moment;
 * see DocumentAccessGrant::scopeCurrent() and DocumentShare::scopeCurrent().
 * The lock* methods must be called inside a transaction.
 */
interface DocumentAccessRepository
{
    public function currentGrant(RequestDocument $document, User $user): ?DocumentAccessGrant;

    /** The grant that is still running, even while the document itself is taken down or blocked. */
    public function runningGrant(RequestDocument $document): ?DocumentAccessGrant;

    /** The user's grants that do not open a document now: ended, or the document is taken down or blocked. */
    public function unusableGrants(User $user, int $perPage = 20): LengthAwarePaginator;

    /** @param list<int> $ownerIds only shares made by these doctors count */
    public function currentShare(RequestDocument $document, User $user, array $ownerIds): ?DocumentShare;

    /** @return list<int> doctors whose current shares reach this user */
    public function currentShareOwnerIds(User $user): array;

    /**
     * Available documents the user holds a current grant or share for.
     *
     * @param list<int> $ownerIds only shares made by these doctors count
     */
    public function viewableDocuments(User $user, array $ownerIds): Builder;

    public function lockAvailableDocument(int $documentId): ?RequestDocument;

    public function lockCurrentGrant(int $grantId): ?DocumentAccessGrant;

    public function lockCurrentShare(int $shareId): ?DocumentShare;

    /**
     * Everyone's access, for staff. $soon is the moment before which an end counts as soon.
     *
     * @param list<int> $matchingDoctorIds doctors whose name matches the search
     */
    public function paginateGrants(AccessView $view, CarbonInterface $soon, ?string $search, array $matchingDoctorIds, int $perPage = 20): LengthAwarePaginator;

    public function countGrants(AccessView $view, CarbonInterface $soon): int;

    /** @return Collection<int, DocumentAccessGrant> running access that ends by this moment, first to end first */
    public function grantsEndingBy(CarbonInterface $moment, int $limit): Collection;

    /** @return Collection<int, int> ids of usable grants that end by this moment and were not announced */
    public function unremindedGrantIds(CarbonInterface $endsBy): Collection;

    /** @return Collection<int, DocumentShare> usable shares made from this grant, newest first */
    public function activeSharesOf(DocumentAccessGrant $grant): Collection;

    /** Every share this user ever received, newest first. */
    public function sharesReceivedBy(User $user, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param list<int> $shareIds
     * @param list<int> $ownerIds only shares made by these doctors count
     * @return list<int> the shares that open their document right now
     */
    public function usableShareIds(array $shareIds, array $ownerIds): array;

    /** @return Collection<int, int> ids of grants past expiry but still marked active */
    public function lapsedGrantIds(): Collection;

    /** @return Collection<int, int> ids of shares past expiry but still marked active */
    public function lapsedShareIds(): Collection;

    /** Null when it was extended, ended or already marked in the meantime. */
    public function lockLapsedGrant(int $grantId): ?DocumentAccessGrant;

    public function lockLapsedShare(int $shareId): ?DocumentShare;

    /** @return Collection<int, DocumentAccessGrant> past expiry but still marked active */
    public function lockLapsedGrants(int $documentId, int $userId): Collection;

    /** @return Collection<int, DocumentShare> past expiry but still marked active */
    public function lockLapsedShares(int $grantId, int $recipientId): Collection;

    /** @return Collection<int, DocumentShare> */
    public function lockActiveSharesOf(DocumentAccessGrant $grant): Collection;

    public function createGrant(array $attributes): DocumentAccessGrant;

    public function createShare(array $attributes): DocumentShare;

    public function createExtension(array $attributes): DocumentAccessExtension;

    public function updateGrant(DocumentAccessGrant $grant, array $attributes): DocumentAccessGrant;

    public function updateShare(DocumentShare $share, array $attributes): DocumentShare;
}
