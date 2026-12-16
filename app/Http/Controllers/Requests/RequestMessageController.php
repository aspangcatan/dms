<?php

namespace App\Http\Controllers\Requests;

use App\Http\Controllers\Controller;
use App\Http\Requests\Requests\PostMessageRequest;
use App\Models\DocumentRequest;
use App\Services\RequestConversationService;
use Illuminate\Http\RedirectResponse;

class RequestMessageController extends Controller
{
    public function __invoke(PostMessageRequest $request, DocumentRequest $documentRequest, RequestConversationService $conversation): RedirectResponse
    {
        $conversation->post($request->toDto());

        return back()->with('success', 'Message sent.');
    }
}
