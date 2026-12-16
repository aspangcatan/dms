<?php

namespace App\Services;

use App\Models\DocumentAccessGrant;
use App\Models\RequestDocument;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** Lists of documents for a doctor. DocumentAccessService decides what is in them. */
class DoctorDocumentService
{
    public function __construct(private readonly DocumentAccessService $access)
    {
    }

    /** @return list<array> documents this doctor can open right now, newest first */
    public function ready(User $doctor, ?int $limit = null): array
    {
        return $this->access->viewableDocuments($doctor)
            ->with('category')
            ->latest('published_at')->latest('id')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(function (RequestDocument $document) use ($doctor) {
                $access = $this->access->getDocumentAccess($doctor, $document);

                return [
                    'id' => $document->public_id,
                    'title' => $document->title,
                    'category' => $document->category->name,
                    'shared_by' => $access?->share?->owner?->name,
                    'expires_at' => $access?->expiresAt->toIso8601String(),
                    'ends_soon' => (bool) $access?->expiresAt->lessThanOrEqualTo(DocumentAccessService::soon()),
                ];
            })->all();
    }

    /** @return LengthAwarePaginator<DocumentAccessGrant> */
    public function ended(User $doctor): LengthAwarePaginator
    {
        return $this->access->unusableGrants($doctor);
    }
}
