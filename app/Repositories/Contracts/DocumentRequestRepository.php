<?php

namespace App\Repositories\Contracts;

use App\DataTransferObjects\Requests\RequestFilters;
use App\Models\DocumentRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DocumentRequestRepository
{
    /** Saves a new request and gives it its reference number. */
    public function create(array $attributes): DocumentRequest;

    /** The current row, held until the transaction ends. */
    public function lock(int $id): DocumentRequest;

    public function update(DocumentRequest $request, array $attributes): void;

    /** Whether a document was ever published, even if it was taken down later. */
    public function hasEverPublished(DocumentRequest $request): bool;

    public function hasPublishedDocument(DocumentRequest $request): bool;

    /**
     * @param int|null $requesterId only this doctor's requests; null = everyone's
     * @param list<int> $matchingDoctorIds doctors whose name matches the search
     */
    public function paginate(RequestFilters $filters, ?int $requesterId, array $matchingDoctorIds, int $perPage = 20): LengthAwarePaginator;

    /** @return array<string, int> number of requests by status value */
    public function countByStatus(?int $requesterId): array;

    /** Loads what the details page shows. */
    public function loadDetails(DocumentRequest $request, bool $withConversation): DocumentRequest;
}
