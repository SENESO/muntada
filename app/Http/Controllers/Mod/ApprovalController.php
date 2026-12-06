<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Thread;
use App\Services\ModerationService;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function __construct(protected ModerationService $moderation) {}

    public function index()
    {
        abort_unless(user_perm('approveUnapprove'), 403);

        return view('mod.approval', [
            'threads' => Thread::where('discussion_state', 'moderated')->with('node', 'user')->oldest()->get(),
            'posts' => Post::where('message_state', 'moderated')
                ->whereHas('thread', fn ($q) => $q->where('discussion_state', 'visible'))
                ->with('thread', 'user')
                ->oldest()
                ->get(),
        ]);
    }

    public function handle(Request $request)
    {
        abort_unless(user_perm('approveUnapprove'), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:approve,delete'],
            'threads' => ['nullable', 'array'],
            'threads.*' => ['integer'],
            'posts' => ['nullable', 'array'],
            'posts.*' => ['integer'],
        ]);

        $state = $validated['action'] === 'approve' ? 'visible' : 'deleted';
        $handled = 0;

        foreach (Thread::whereIn('id', $validated['threads'] ?? [])->where('discussion_state', 'moderated')->get() as $thread) {
            $this->moderation->setThreadState($request->user(), $thread, $state);
            $handled++;
        }

        foreach (Post::whereIn('id', $validated['posts'] ?? [])->where('message_state', 'moderated')->get() as $post) {
            $this->moderation->setPostState($request->user(), $post, $state);
            $handled++;
        }

        if ($handled === 0) {
            return back()->with('success', 'Nothing was selected.');
        }

        return back()->with('success', $handled.' item(s) '.($state === 'visible' ? 'approved.' : 'deleted.'));
    }

    public function approveThread(Request $request, Thread $thread)
    {
        abort_unless(user_perm('approveUnapprove'), 403);
        $this->moderation->setThreadState($request->user(), $thread, 'visible');

        return back()->with('success', 'Thread approved.');
    }

    public function deleteThread(Request $request, Thread $thread)
    {
        abort_unless(user_perm('approveUnapprove'), 403);
        $this->moderation->setThreadState($request->user(), $thread, 'deleted');

        return back()->with('success', 'Thread deleted.');
    }

    public function approvePost(Request $request, Post $post)
    {
        abort_unless(user_perm('approveUnapprove'), 403);
        $this->moderation->setPostState($request->user(), $post, 'visible');

        return back()->with('success', 'Post approved.');
    }

    public function deletePost(Request $request, Post $post)
    {
        abort_unless(user_perm('approveUnapprove'), 403);
        $this->moderation->setPostState($request->user(), $post, 'deleted');

        return back()->with('success', 'Post deleted.');
    }
}
