<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\PublishDocumentRequest;
use App\Http\Requests\Documents\ReplaceDocumentRequest;
use App\Http\Requests\Documents\UnpublishDocumentRequest;
use App\Http\Requests\Documents\UpdateDocumentRequest;
use App\Http\Requests\Documents\UploadDocumentRequest;
use App\Models\DocumentRequest;
use App\Models\RequestDocument;
use App\Models\RequestDocumentVersion;
use App\Services\RequestDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Medical Records' side. The routes only find documents that belong to the request. */
class RequestDocumentController extends Controller
{
    public function __construct(private readonly RequestDocumentService $documents)
    {
    }

    public function store(UploadDocumentRequest $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $this->documents->upload($request->toDto());

        return back()->with('success', 'Document uploaded. Check it, then publish it.');
    }

    public function update(UpdateDocumentRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->documents->updateDetails($document, $request->details(), $request->user());

        return back()->with('success', 'Document details saved.');
    }

    public function replace(ReplaceDocumentRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->documents->replace($request->toDto());

        return back()->with('success', 'File replaced.');
    }

    public function publish(PublishDocumentRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->documents->publish($request->toDto());

        return back()->with('success', 'Document published.');
    }

    public function unpublish(UnpublishDocumentRequest $request, DocumentRequest $documentRequest, RequestDocument $document): RedirectResponse
    {
        $this->documents->unpublish($document, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Document unpublished. The doctor can no longer open it.');
    }

    public function preview(Request $request, DocumentRequest $documentRequest, RequestDocument $document, RequestDocumentVersion $version): StreamedResponse
    {
        $this->authorize('preview', $document);

        return $this->documents->preview($document, $version, $request->user());
    }
}
