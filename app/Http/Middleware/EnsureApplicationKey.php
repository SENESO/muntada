<?php

namespace App\Http\Middleware;

use App\Support\Environment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarantees an application key before the session and cookie layers run.
 *
 * A freshly extracted package has an empty APP_KEY, and without one every
 * request dies with a missing key exception, the installer included. This runs
 * first in the web stack so the wizard can open a session and hold the database
 * details between steps.
 */
class EnsureApplicationKey
{
    public function handle(Request $request, Closure $next): Response
    {
        if ((string) config('app.key') === '') {
            Environment::ensureAppKey();
        }

        return $next($request);
    }
}
