<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BoardActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! option('boardActive') && ! auth()->user()?->is_admin) {
            if ($request->is('login', 'logout', 'install*', 'admin*', 'up')) {
                return $next($request);
            }

            return response()->view('board-inactive', ['message' => option('boardInactiveMessage')], 503);
        }

        return $next($request);
    }
}
