<?php

namespace App\Http\Controllers;

use App\Http\Resources\MonitoredAccessResource;
use App\Http\Resources\RequestListResource;
use App\Services\DashboardService;
use App\Services\DocumentRequestService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard, DocumentRequestService $requests): Response
    {
        $user = $request->user();
        $waiting = $dashboard->waitingFor($user);
        $ending = $dashboard->endingAccess($user);

        return Inertia::render('Dashboard/Index', [
            'queues' => $requests->queues($user),
            'waiting' => $waiting === null ? null : RequestListResource::collection($waiting),
            'ending' => $ending === null ? null : MonitoredAccessResource::collection($ending),
            'figures' => $dashboard->figures($user),
            'documents' => $dashboard->readyDocuments($user),
            'recent' => RequestListResource::collection($dashboard->recent($user)),
        ]);
    }
}
