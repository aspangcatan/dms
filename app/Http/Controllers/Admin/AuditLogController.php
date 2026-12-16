<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\ListAuditLogsRequest;
use App\Services\AuditTrailService;
use Inertia\Inertia;
use Inertia\Response;

/** Reading only: nothing in the application can change or delete an entry. */
class AuditLogController extends Controller
{
    public function __invoke(ListAuditLogsRequest $request, AuditTrailService $trail): Response
    {
        $filters = $request->toDto();

        return Inertia::render('Admin/AuditLogs', [
            'logs' => $trail->list($filters),
            'filters' => $filters->toArray(),
            'actions' => array_map(fn (AuditAction $action) => ['value' => $action->value, 'label' => $action->label()], AuditAction::cases()),
        ]);
    }
}
