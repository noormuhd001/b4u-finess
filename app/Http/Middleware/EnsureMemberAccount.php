<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((int) $request->user()->role === 0, 403);

        return $next($request);
    }
}
