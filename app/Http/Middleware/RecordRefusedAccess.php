<?php

namespace App\Http\Middleware;

use App\Enums\AuditAction;
use App\Services\AuditService;
use App\Services\RequestNotificationService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Audits every refusal by a policy, permission or form request, including those shown as "not found". */
class RecordRefusedAccess
{
    /** Administrators are told when one person reaches this many refusals within an hour. */
    private const ALERT_AT = 10;

    public function __construct(
        private readonly AuditService $audit,
        private readonly RequestNotificationService $notifications,
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (($response->exception ?? null) instanceof AuthorizationException) {
            $models = array_filter($request->route()?->parameters() ?? [], fn ($parameter) => $parameter instanceof Model);

            $this->audit->record(AuditAction::AccessRefused, $request->user(), end($models) ?: null, [
                'method' => $request->method(),
                'route' => $request->route()?->getName(),
            ]);

            if ($request->user() !== null && $this->audit->refusalsInLastHour($request->user()) === self::ALERT_AT) {
                $this->notifications->repeatedRefusals($request->user(), self::ALERT_AT);
            }
        }

        return $response;
    }
}
