<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->alias([
            'preventHistory' => \App\Http\Middleware\PreventHistory::class,
            'Admin' => \App\Http\Middleware\AdminMiddleware::class,
            'activeUser' => \App\Http\Middleware\ActiveUserMiddleware::class,
            'activeMembership' => \App\Http\Middleware\ActiveMembershipMiddleware::class,
            'activeTrainer' => \App\Http\Middleware\EnsureActiveTrainer::class,
            'memberAccount' => \App\Http\Middleware\EnsureMemberAccount::class,
        ]);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('trainer*')
            ? route('trainer.login')
            : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $exception, Request $request) {
            if ($request->routeIs('logout')) {
                $user = Auth::guard('web')->user();
                if ($user) {
                    $destination = in_array((int) $user->role, [1, 3], true) ? 'admin.dashboard' : 'dashboard';

                    return redirect()->route($destination)->with('error', 'The sign-out form expired. You are still signed in; please try signing out again.');
                }
                if (! Auth::guard('trainer')->check()) {
                    return redirect()->route('login')->with('error', 'Your session expired. Please sign in again.');
                }
            }
            if ($request->routeIs('trainer.logout')) {
                if (Auth::guard('trainer')->check()) {
                    return redirect()->route('trainer.dashboard')->withErrors(['email' => 'The sign-out form expired. You are still signed in; please try signing out again.']);
                }

                return redirect()->route('trainer.login')->withErrors(['email' => 'Your session expired. Please sign in again.']);
            }

            $user = Auth::guard('web')->user();
            $trainer = Auth::guard('trainer')->user();
            $loginRoute = $trainer
                ? route('trainer.dashboard')
                : ($user ? route(in_array((int) $user->role, [1, 3], true) ? 'admin.dashboard' : 'dashboard') : route('login'));

            return response()->view('errors.419', [
                'loginRoute' => $loginRoute,
                'isSignedIn' => (bool) ($user || $trainer),
            ], 419);
        });
    })->create();
