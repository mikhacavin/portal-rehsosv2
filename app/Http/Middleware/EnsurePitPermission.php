<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsurePitPermission
{
    /**
     * Handle an incoming request.
     *
     * Accept a permission key as middleware argument.
     * Use the existing pit.permission Gate with explicit
     * context arguments, e.g. [$permissionKey].
     * Return HTTP 403 when permission is denied
     * for both HTML and JSON requests.
     * Do not duplicate AccessControl business logic.
     * Do not introduce a Super Admin permission bypass.
     */
    public function handle(Request $request, Closure $next, string $permissionKey): Response
    {
        if (!Gate::allows('pit.permission', [$permissionKey])) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            return response('Forbidden', 403);
        }

        return $next($request);
    }
}