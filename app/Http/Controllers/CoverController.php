<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class CoverController extends Controller
{
    /** Serves a member's profile cover from private storage. */
    public function show(User $user)
    {
        abort_unless($user->cover_path && Storage::exists($user->cover_path), 404);

        return Storage::response($user->cover_path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
