<?php

namespace App\Http\Controllers\Requests;

use App\Http\Controllers\Controller;
use App\Http\Requests\Requests\PerformActionRequest;
use App\Models\DocumentRequest;
use App\Services\RequestWorkflowService;
use Illuminate\Http\RedirectResponse;

class RequestActionController extends Controller
{
    public function __invoke(PerformActionRequest $request, DocumentRequest $documentRequest, RequestWorkflowService $workflow): RedirectResponse
    {
        $data = $request->toDto();
        $workflow->perform($data);

        return back()->with('success', $data->action->summary());
    }
}
