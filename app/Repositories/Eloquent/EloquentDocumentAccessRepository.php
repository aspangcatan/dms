<?php

namespace App\Repositories\Eloquent;

use App\Enums\AccessStatus;
use App\Enums\AccessView;
use App\Models\DocumentAccessExtension;
use App\Models\DocumentAccessGrant;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use App\Repositories\Contracts\DocumentAccessRepository;
use App\Repositories\Eloquent\Concerns\MatchesWords;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EloquentDocumentAccessRepository implements DocumentAccessRepository
{
    use MatchesWords;

    public function currentGrant(RequestDocument $document, User $user): ?DocumentAccessGrant
    {
        return DocumentAccessGrant::current()
            ->where('request_document_id', $document->id)
            ->where('user_id', $user->id)
            ->whereHas('document', fn (Builder $query) => $query->available())
            ->first();
    }

    public function runningGrant(RequestDocument $document): ?DocumentAccessGrant
    {
        return $document->grants()->current()->latest('id')->first();
    }

    public function unusableGrants(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return DocumentAccessGrant::where('user_id', $user->id)
            ->whereNot(fn (Builder $usable) => $usable->current()->whereHas('document', fn (Builder $document) => $document->available()))
            ->with(['document.category', 'document.request'])
            ->latest('id')
            ->paginate($perPage);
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

    public function paginateGrants(AccessView $view, CarbonInterface $soon, ?string $search, array $matchingDoctorIds, int $perPage = 20): LengthAwarePaginator
    {
        return $this->forStaff($this->inView($view, $soon))
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $match) => $match
                ->whereIn('user_id', $matchingDoctorIds)
                ->orWhereHas('document', fn (Builder $document) => $this->matchEveryWord($document, $search, ['title']))
                ->orWhereHas('document.request', fn (Builder $request) => $this->matchEveryWord($request, $search, ['reference_number', 'title']))))
            ->when($view === AccessView::Ended, fn (Builder $query) => $query->latest('expires_at'), fn (Builder $query) => $query->oldest('expires_at'))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function countGrants(AccessView $view, CarbonInterface $soon): int
    {
        return $this->inView($view, $soon)->count();
    }

    public function grantsEndingBy(CarbonInterface $moment, int $limit): Collection
    {
        return $this->forStaff($this->inView(AccessView::Ending, $moment))->oldest('expires_at')->orderBy('id')->limit($limit)->get();
    }

    private function inView(AccessView $view, CarbonInterface $soon): Builder
    {
        return match ($view) {
            AccessView::Open => DocumentAccessGrant::current(),
            AccessView::Ending => DocumentAccessGrant::current()->where('expires_at', '<=', $soon),
            AccessView::Ended => DocumentAccessGrant::whereNot(fn (Builder $running) => $running->current()),
        };
    }

    private function forStaff(Builder $grants): Builder
    {
        return $grants->with(['document.category', 'document.request', 'user'])->withCount(['shares' => fn (Builder $shares) => $shares->current()]);
    }

    public function unremindedGrantIds(CarbonInterface $endsBy): Collection
    {
        return DocumentAccessGrant::current()
            ->whereNull('expiry_reminded_at')
            ->where('expires_at', '<=', $endsBy)
            ->whereHas('document', fn (Builder $document) => $document->available())
            ->orderBy('id')
            ->pluck('id');
    }

    public function activeSharesOf(DocumentAccessGrant $grant): Collection
    {
        return $grant->shares()->current()->with('recipient')->latest('id')->get();
    }

    public function sharesReceivedBy(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return DocumentShare::where('recipient_user_id', $user->id)
            ->with(['document.category', 'grant', 'owner'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function usableShareIds(array $shareIds, array $ownerIds): array
    {
        return DocumentShare::current()
            ->whereKey($shareIds)
            ->whereIn('owner_user_id', $ownerIds)
            ->whereHas('document', fn (Builder $document) => $document->available())
            ->pluck('id')
            ->all();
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

    public function lapsedGrantIds(): Collection
    {
        return $this->lapsed(DocumentAccessGrant::query())->orderBy('id')->pluck('id');
    }

    public function lapsedShareIds(): Collection
    {
        return $this->lapsed(DocumentShare::query())->orderBy('id')->pluck('id');
    }

    public function lockLapsedGrant(int $grantId): ?DocumentAccessGrant
    {
        return $this->lapsed(DocumentAccessGrant::query())->lockForUpdate()->find($grantId);
    }

    public function lockLapsedShare(int $shareId): ?DocumentShare
    {
        return $this->lapsed(DocumentShare::query())->lockForUpdate()->find($shareId);
    }

    private function lapsed(Builder $query): Builder
    {
        return $query->where('status', AccessStatus::Active->value)->where('expires_at', '<=', now());
    }

    public function lockLapsedGrants(int $documentId, int $userId): Collection
    {
        return $this->lapsed(DocumentAccessGrant::query())
            ->where('request_document_id', $documentId)
            ->where('user_id', $userId)
            ->lockForUpdate()
            ->get();
    }

    public function lockLapsedShares(int $grantId, int $recipientId): Collection
    {
        return $this->lapsed(DocumentShare::query())
            ->where('document_access_grant_id', $grantId)
            ->where('recipient_user_id', $recipientId)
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
