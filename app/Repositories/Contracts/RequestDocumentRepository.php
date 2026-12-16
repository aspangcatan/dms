<?php

namespace App\Repositories\Contracts;

use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\RequestDocumentVersion;
use Illuminate\Support\Collection;

interface RequestDocumentRepository
{
    public function create(DocumentRequest $request, array $attributes): RequestDocument;

    /** The current row, held until the transaction ends. Lock its request first, always in that order. */
    public function lock(int $id): RequestDocument;

    public function update(RequestDocument $document, array $attributes): void;

    /** Saves the next version. Call on a locked document. */
    public function addVersion(RequestDocument $document, array $attributes): RequestDocumentVersion;

    /** @return Collection<int, RequestDocument> oldest first, with category, versions, uploaders and grants */
    public function forRequest(DocumentRequest $request, bool $publishedOnly): Collection;

    /** Loads who gave, extended and revoked access, for staff. */
    public function loadAccessHistory(Collection $documents): Collection;
}
