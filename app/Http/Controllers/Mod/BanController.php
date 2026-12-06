<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\Ban;
use App\Models\User;
use Illuminate\Http\Request;

class BanController extends Controller
{
    public function ban(Request $request, User $user)
    {
        abort_unless($request->user()->is_admin || user_perm('warn'), 403);
        abort_if($user->is_admin, 403, 'Administrators cannot be banned.');

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
            'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        Ban::updateOrCreate(
            ['user_id' => $user->id],
            [
                'banned_by_user_id' => $request->user()->id,
                'reason' => $validated['reason'] ?? null,
                'end_at' => ! empty($validated['days']) ? now()->addDays((int) $validated['days']) : null,
            ]
        );
        $user->update(['is_banned' => true]);

        return back()->with('success', $user->username.' has been banned.');
    }

    public function unban(Request $request, User $user)
    {
        abort_unless($request->user()->is_admin || user_perm('warn'), 403);

        Ban::where('user_id', $user->id)->delete();
        $user->update(['is_banned' => false]);

        return back()->with('success', $user->username.' has been unbanned.');
    }
}
