<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\Ban;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use App\Services\ThreadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpamController extends Controller
{
    /**
     * One-click spam cleanup: removes the account's visible content and bans
     * it. Destructive, so it is limited to recent, low-activity accounts.
     */
    public function clean(Request $request, User $user, ThreadService $threads)
    {
        abort_unless(user_perm('spamClean'), 403);
        abort_if($user->is_admin || $user->is_staff, 403);
        abort_if($user->created_at->lt(now()->subDays(30)) && $user->message_count > 50, 403, 'This account is too established to spam-clean.');

        DB::transaction(function () use ($user, $threads, $request) {
            foreach (Post::where('user_id', $user->id)->get() as $post) {
                $post->update(['message_state' => 'deleted']);
                $threads->recountThread($post->thread);
            }
            $affectedNodes = Thread::where('user_id', $user->id)->pluck('node_id')->unique();
            Thread::where('user_id', $user->id)->update(['discussion_state' => 'deleted']);
            foreach ($affectedNodes as $nodeId) {
                $threads->recountNode(\App\Models\Node::find($nodeId));
            }

            Ban::updateOrCreate(
                ['user_id' => $user->id],
                ['banned_by_user_id' => $request->user()->id, 'reason' => 'Spam', 'triggered' => false]
            );
            $user->update(['is_banned' => true]);
        });

        return back()->with('success', $user->username.' was spam-cleaned and banned.');
    }
}
