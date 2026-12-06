<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every visitor to the installer while the board is not installed yet.
 * Without this a fresh upload answers with a database error, which reads as a
 * broken package rather than an uninstalled one.
 */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (File::exists(storage_path('installed.lock'))) {
            return $next($request);
        }

        if ($request->is('install', 'install/*', 'assets/*', 'storage/*', 'up', 'favicon.ico')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'This board is not installed yet.'], 503);
        }

        return redirect()->route('install.show');
    }
}
