<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->is_banned) {
            if ($request->is('logout', 'banned', 'up')) {
                return $next($request);
            }

            $ban = $user->ban;

            // A temporary ban ends on its own, whether or not the cron ran.
            if ($ban && $ban->end_at && $ban->end_at->isPast()) {
                $ban->delete();
                $user->update(['is_banned' => false]);

                return $next($request);
            }

            return response()->view('banned', ['ban' => $ban], 403);
        }

        return $next($request);
    }
}
