<?php

namespace App\Http\Controllers\Documents;

use App\Http\Controllers\Controller;
use App\Http\Requests\Documents\ListAccessRequest;
use App\Http\Resources\MonitoredAccessResource;
use App\Models\DocumentAccessGrant;
use App\Services\AccessMonitorService;
use Inertia\Inertia;
use Inertia\Response;

class AccessMonitorController extends Controller
{
    public function __invoke(ListAccessRequest $request, AccessMonitorService $monitor): Response
    {
        return Inertia::render('Documents/Access', [
            'access' => $monitor->list($request->view(), $request->validated('search'))->through(fn (DocumentAccessGrant $grant) => (new MonitoredAccessResource($grant))->resolve()),
            'tabs' => $monitor->tabs(),
            'filters' => ['show' => $request->view()->value, 'search' => $request->validated('search') ?? ''],
        ]);
    }
}
