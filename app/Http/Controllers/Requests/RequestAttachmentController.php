<?php

namespace App\Http\Controllers\Requests;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\RequestAttachment;
use App\Services\RequestConversationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RequestAttachmentController extends Controller
{
    /** The route only finds files that belong to this request. */
    public function __invoke(Request $request, DocumentRequest $documentRequest, RequestAttachment $attachment, RequestConversationService $conversation): StreamedResponse
    {
        $this->authorize('converse', $documentRequest);

        return $conversation->openAttachment($attachment, $request->user());
    }
}
