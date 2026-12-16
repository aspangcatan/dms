<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\ExtendAccessRequest;
use App\Http\Requests\Documents\GiveAccessRequest;
use App\Http\Requests\Documents\RestrictDocumentRequest;
use App\Http\Requests\Documents\RevokeAccessRequest;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Services\DocumentAccessService;
use App\Services\DocumentSharingService;
use App\Services\RequestDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Staff changing who can open a document. The routes only find documents that belong to the request. */
class DocumentAccessController extends Controller
{
    public function __construct(
        private readonly DocumentAccessService $access,
        private readonly RequestDocumentService $documents,
        private readonly DocumentSharingService $sharing,
    ) {
    }

    public function store(GiveAccessRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->documents->giveAccess($request->toDto());

        return back()->with('success', 'New access given.');
    }

    public function extend(ExtendAccessRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->access->extendAccess($request->toDto($this->access->runningGrant($document)));

        return back()->with('success', 'Access extended.');
    }

    public function revoke(RevokeAccessRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->sharing->revokeAccess($this->access->runningGrant($document), $request->user(), $request->validated('reason'));

        return back()->with('success', 'Access revoked. The doctor can no longer open this document.');
    }

    public function restrict(RestrictDocumentRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->documents->restrict($document, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Document blocked. No doctor can open it.');
    }

    public function unrestrict(Request $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->authorize('view', $documentRequest);
        $this->authorize('restrict', $document);
        $this->documents->unrestrict($document, $request->user());

        return back()->with('success', 'Block lifted. Access that has not ended works again.');
    }
}
