<?php

namespace App\Repositories\Contracts;

use App\Models\DocumentAccessExtension;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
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
