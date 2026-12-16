<?php

namespace App\Repositories\Eloquent;

use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\RequestDocumentVersion;
use App\Repositories\Contracts\RequestDocumentRepository;
use Illuminate\Support\Collection;

class EloquentRequestDocumentRepository implements RequestDocumentRepository
{
    public function create(DocumentRequest $request, array $attributes): RequestDocument
    {
        return $request->documents()->create($attributes);
    }

    public function lock(int $id): RequestDocument
    {
        return RequestDocument::lockForUpdate()->findOrFail($id);
    }

    public function update(RequestDocument $document, array $attributes): void
    {
        $document->forceFill($attributes)->save();
    }

    public function addVersion(RequestDocument $document, array $attributes): RequestDocumentVersion
    {
        return $document->versions()->create($attributes + ['version' => (int) $document->versions()->max('version') + 1]);
    }

    public function forRequest(DocumentRequest $request, bool $publishedOnly): Collection
    {
        return $request->documents()
            ->when($publishedOnly, fn ($query) => $query->available())
            ->with(['category', 'versions' => fn ($versions) => $versions->with('uploader')->orderByDesc('version'), 'grants' => fn ($grants) => $grants->orderByDesc('id')])
            ->orderBy('id')
            ->get();
    }

    public function loadAccessHistory(Collection $documents): Collection
    {
        // loadMissing keeps the grants that are already there, newest first.
        return $documents->loadMissing(['grants.granter', 'grants.revoker', 'grants.shares.recipient', 'grants.shares.revoker', 'grants.extensions' => fn ($extensions) => $extensions->with('extender')->orderBy('id')]);
    }
}
