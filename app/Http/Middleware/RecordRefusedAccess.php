<?php

namespace App\Http\Middleware;

use App\Enums\AuditAction;
use App\Services\AuditService;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Audits every refusal by a policy, permission or form request, including those shown as "not found". */
class RecordRefusedAccess
{
    public function __construct(private readonly AuditService $audit)
    {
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
        }

        return $response;
    }
}
