<?php

namespace App\Http\Controllers\Json;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class MentionController extends Controller
{
    public function suggest(Request $request)
    {
        $query = trim((string) $request->input('q', ''));
        if (mb_strlen($query) < 1) {
            return response()->json([]);
        }

        $users = User::where('user_state', 'valid')
            ->where('username', 'like', $query.'%')
            ->orderBy('username')
            ->limit(8)
            ->get(['id', 'username', 'avatar_path']);

        return response()->json($users->map(fn ($u) => [
            'id' => $u->id,
            'username' => $u->username,
            'avatar' => $u->avatarUrl(),
        ]));
    }
}
