<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\FindRecipientsRequest;
use App\Http\Requests\Documents\ReportShareIssueRequest;
use App\Http\Requests\Documents\RevokeShareRequest;
use App\Http\Requests\Documents\ShareDocumentRequest;
use App\Models\DocumentShare;
use App\Models\RequestDocument;
use App\Models\User;
use App\Services\DocumentSharingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class DocumentShareController extends Controller
{
    public function __construct(private readonly DocumentSharingService $sharing)
    {
    }

    /** Suggestions while typing a name. */
    public function recipients(FindRecipientsRequest $request, RequestDocument $document): JsonResponse
    {
        return response()->json($this->sharing->findRecipients($request->user(), $request->validated('search'))->map(fn (User $doctor) => [
            'id' => $doctor->id,
            'name' => $doctor->name,
            'detail' => implode(', ', array_filter([$doctor->designation_title, $doctor->sectionRecord?->description])),
        ]));
    }

    public function store(ShareDocumentRequest $request, RequestDocument $document): RedirectResponse
    {
        $recipient = $this->sharing->recipient((int) $request->validated('recipient_id'));
        $this->sharing->share($request->toDto($recipient));

        return back()->with('success', "Shared with {$recipient->name}.");
    }

    public function revoke(RevokeShareRequest $request, DocumentShare $share): RedirectResponse
    {
        $this->sharing->stop($share, $request->user(), $request->reason());

        return back()->with('success', 'Sharing stopped. That doctor can no longer open the document through this share.');
    }

    public function report(ReportShareIssueRequest $request, DocumentShare $share): RedirectResponse
    {
        $this->sharing->reportIssue($share, $request->user(), $request->validated('problem'));

        return back()->with('success', 'Problem reported to Medical Records.');
    }
}
