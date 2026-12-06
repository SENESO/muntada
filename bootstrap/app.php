<?php

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\BoardActive;
use App\Http\Middleware\EnsureApplicationKey;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureNotBanned;
use App\Http\Middleware\TrackActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(prepend: [
            EnsureApplicationKey::class,
            EnsureInstalled::class,
        ]);
        $middleware->web(append: [
            BoardActive::class,
            EnsureNotBanned::class,
            TrackActivity::class,
        ]);
        $middleware->alias([
            'admin' => AdminOnly::class,
        ]);
        // The trusted-device token is a random bearer value that is stored
        // hashed on the server, so it does not need encrypting on the way out;
        // leaving it readable also keeps it usable from a command line.
        $middleware->encryptCookies(except: ['muntada_2fa']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
