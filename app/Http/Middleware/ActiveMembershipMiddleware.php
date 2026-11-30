<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActiveMembershipMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && (int) Auth::user()->role === 0 && ! Auth::user()->hasActiveMembership()) {
            return redirect()->route('membership.index')
                ->with('error', 'Workout, progress, and attendance access is available after the gym confirms your cash payment.');
        }

        return $next($request);
    }
}
