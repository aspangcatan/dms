<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Services\DocumentAccessService;
use App\Services\DocumentSharingService;
use App\Services\RequestDocumentService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A doctor opening a document. Access is checked again on every single request. */
class DocumentViewController extends Controller
{
    public function __construct(
        private readonly DocumentAccessService $access,
        private readonly RequestDocumentService $documents,
    ) {
    }

    public function show(Request $request, RequestDocument $document, DocumentSharingService $sharing, SettingsService $settings): Response
    {
        $this->authorize('view', $document);
        $access = $this->access->getDocumentAccess($request->user(), $document);
        abort_if($access === null, 404);

        return Inertia::render('Documents/Show', [
            'document' => [
                'id' => $document->public_id,
                'title' => $document->title,
                'description' => $document->description,
                'category' => $document->category->name,
                'is_image' => str_starts_with($document->currentVersion->mime_type, 'image/'),
                'version' => $document->currentVersion->version,
                'expires_at' => $access->expiresAt->toIso8601String(),
                'can_download' => $access->canDownload,
                'shared_by' => $access->share ? ($access->share->owner?->name ?? 'Former user') : null,
                'request_url' => $request->user()->can('view', $document->request) ? route('requests.show', $document->request, false) : null,
            ],
            // null = this person may not share it. Existing shares can still be stopped.
            'sharing' => $access->canShare ? ['durations' => $settings->durationOptions()] : null,
            'shares' => $sharing->activeSharesFrom($access)->map(fn (DocumentShare $share) => [
                'id' => $share->public_id,
                'recipient' => $share->recipient?->name ?? 'Former user',
                'shared_at' => $share->shared_at->toIso8601String(),
                'expires_at' => $share->expires_at->toIso8601String(),
                'can_download' => $share->can_download && $access->canDownload,
            ])->all(),
        ]);
    }

    public function file(Request $request, RequestDocument $document): StreamedResponse
    {
        $this->authorize('view', $document);

        return $this->serve($request, $document, download: false);
    }

    public function download(Request $request, RequestDocument $document): StreamedResponse
    {
        $this->authorize('download', $document);

        return $this->serve($request, $document, download: true);
    }

    private function serve(Request $request, RequestDocument $document, bool $download): StreamedResponse
    {
        $access = $this->access->getDocumentAccess($request->user(), $document);
        abort_if($access === null || ($download && ! $access->canDownload), 404);

        return $this->documents->open($document, $request->user(), $access, $download);
    }
}
