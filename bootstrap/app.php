<?php

use App\Http\Middleware\ExpireClaims;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\LimitApiRequests;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // A new password, whoever sets it, signs out every other browser session of the account.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            SetLocale::class,
            ExpireClaims::class,
        ]);

        // Registered on the api group, in front of SubstituteBindings: Laravel sorts
        // authentication before that, so anything added later (for example on the
        // route group) would run after authentication, and would not see failed attempts.
        $middleware->api(prepend: [
            ForceJsonResponse::class,
            LimitApiRequests::class,
        ]);
        $middleware->api(append: [
            ExpireClaims::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
