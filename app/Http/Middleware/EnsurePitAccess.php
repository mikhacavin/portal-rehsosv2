<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePitAccess
{
    /**
     * Handle an incoming request.
     *
     * Check pit.enter for the authenticated web user.
     * Recheck current database eligibility on every request.
     * If ineligible, log out, invalidate the session,
     * regenerate the CSRF token, and redirect to pit.login.
     * Return HTTP 403 for ineligible JSON requests after
     * invalidating the session.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (!$user || !app(\App\Services\Pit\AccessControl::class)->isEligible($user)) {
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                // No authenticated user = 401 Unauthorized
                // Authenticated but ineligible = 403 Forbidden
                $status = $user ? 403 : 401;
                $message = $user ? 'Forbidden' : 'Unauthorized';

                return response()->json(['message' => $message], $status);
            }

            return redirect()->route('pit.login');
        }

        return $next($request);
    }
}