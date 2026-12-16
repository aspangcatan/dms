<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A session outlives the login check, so this ends it as soon as the account
 * is deactivated or loses its DMS role in tdh_user.
 */
class EnsureDmsAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user !== null && (! $user->is_active || $user->role === null)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Your account no longer has access to this system. Please contact the system administrator.');
        }

        return $next($request);
    }
}
