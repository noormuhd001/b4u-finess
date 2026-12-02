<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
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
        //
    })->create();
