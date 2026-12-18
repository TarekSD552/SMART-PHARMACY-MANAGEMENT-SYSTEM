<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Super admin always has access
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (empty($roles) || $user->hasRole($roles)) {
            return $next($request);
        }

        abort(403, 'Unauthorized. Your role does not have access to this resource.');
    }
}
