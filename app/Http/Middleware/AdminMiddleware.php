<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Access denied.');
        }

        $user = Auth::user();
        if ((int) $user->role === 1) {
            return $next($request);
        }

        $frontDeskReadRoutes = ['admin.dashboard', 'admin.attendance.index', 'admin.renewals.index', 'admin.user-management.index', 'admin.user-management.show'];
        if ((int) $user->role === 3 && $request->isMethod('post') && $request->routeIs('admin.user-management.check-in')) {
            return $next($request);
        }
        if ((int) $user->role === 3 && $request->isMethod('get') && $request->routeIs(...$frontDeskReadRoutes)) {
            return $next($request);
        }

        abort(403, 'Access denied.');
    }
}
