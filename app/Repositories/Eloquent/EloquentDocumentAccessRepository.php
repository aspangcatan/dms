<?php

namespace App\Repositories\Eloquent;

use App\Enums\AccessStatus;
use App\Models\DocumentAccessExtension;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use App\Repositories\Contracts\DocumentAccessRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentDocumentAccessRepository implements DocumentAccessRepository
{
    public function currentGrant(RequestDocument $document, User $user): ?DocumentAccessGrant
    {
        return DocumentAccessGrant::current()
            ->where('request_document_id', $document->id)
            ->where('user_id', $user->id)
            ->whereHas('document', fn (Builder $query) => $query->available())
            ->first();
    }

    public function currentShare(RequestDocument $document, User $user, array $ownerIds): ?DocumentShare
    {
        // A recipient can hold shares from different grants; use the longest.
        return DocumentShare::current()
            ->where('request_document_id', $document->id)
            ->where('recipient_user_id', $user->id)
            ->whereIn('owner_user_id', $ownerIds)
            ->whereHas('document', fn (Builder $query) => $query->available())
            ->with('grant')
            ->orderByDesc('expires_at')
            ->first();
    }

    public function currentShareOwnerIds(User $user): array
    {
        return DocumentShare::current()->where('recipient_user_id', $user->id)->distinct()->pluck('owner_user_id')->all();
    }

    public function viewableDocuments(User $user, array $ownerIds): Builder
    {
        return RequestDocument::available()->where(fn (Builder $query) => $query
            ->whereHas('grants', fn (Builder $grant) => $grant->current()->where('user_id', $user->id))
            ->orWhereHas('shares', fn (Builder $share) => $share->current()->where('recipient_user_id', $user->id)->whereIn('owner_user_id', $ownerIds)));
    }

    public function lockAvailableDocument(int $documentId): ?RequestDocument
    {
        return RequestDocument::available()->lockForUpdate()->find($documentId);
    }

    public function lockCurrentGrant(int $grantId): ?DocumentAccessGrant
    {
        return DocumentAccessGrant::current()->lockForUpdate()->find($grantId);
    }

    public function lockCurrentShare(int $shareId): ?DocumentShare
    {
        return DocumentShare::current()->lockForUpdate()->find($shareId);
    }

    public function lockLapsedGrants(int $documentId, int $userId): Collection
    {
        return DocumentAccessGrant::where('request_document_id', $documentId)
            ->where('user_id', $userId)
            ->where('status', AccessStatus::Active->value)
            ->where('expires_at', '<=', now())
            ->lockForUpdate()
            ->get();
    }

    public function lockLapsedShares(int $grantId, int $recipientId): Collection
    {
        return DocumentShare::where('document_access_grant_id', $grantId)
            ->where('recipient_user_id', $recipientId)
            ->where('status', AccessStatus::Active->value)
            ->where('expires_at', '<=', now())
            ->lockForUpdate()
            ->get();
    }

    public function lockActiveSharesOf(DocumentAccessGrant $grant): Collection
    {
        return $grant->shares()->where('status', AccessStatus::Active->value)->lockForUpdate()->get();
    }

    public function createGrant(array $attributes): DocumentAccessGrant
    {
        return DocumentAccessGrant::create($attributes);
    }

    public function createShare(array $attributes): DocumentShare
    {
        return DocumentShare::create($attributes);
    }

    public function createExtension(array $attributes): DocumentAccessExtension
    {
        return DocumentAccessExtension::create($attributes);
    }

    public function updateGrant(DocumentAccessGrant $grant, array $attributes): DocumentAccessGrant
    {
        $grant->update($attributes);

        return $grant;
    }

    public function updateShare(DocumentShare $share, array $attributes): DocumentShare
    {
        $share->update($attributes);

        return $share;
    }
}
