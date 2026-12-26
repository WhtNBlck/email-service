<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session gate for the read-only status dashboard.
 * Independent of consuming-application credentials.
 */
final class EnsureDashboardAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('dashboard_admin') === true) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('admin/status')) {
            abort(401);
        }

        return redirect()->guest(route('admin.login'));
    }
}
