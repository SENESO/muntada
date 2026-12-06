<?php

namespace App\Http\Controllers\Mod;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Services\ModerationService;
use Illuminate\Http\Request;

class ThreadModerationController extends Controller
{
    public function __construct(protected ModerationService $moderation) {}

    public function handle(Request $request, Thread $thread, string $action)
    {
        $user = $request->user();
        $node = $thread->node;

        switch ($action) {
            case 'lock':
            case 'unlock':
                abort_unless(node_perm($node, 'lockThread'), 403);
                $this->moderation->setLocked($user, $thread, $action === 'lock');
                break;
            case 'stick':
                abort_unless(node_perm($node, 'stickThread'), 403);
                $this->moderation->setSticky($user, $thread, ! $thread->sticky);
                break;
            case 'delete':
                abort_unless(node_perm($node, 'deleteAnyPost'), 403);
                $this->moderation->setThreadState($user, $thread, 'deleted', $request->input('reason', ''));

                return redirect($node->url())->with('success', 'Thread deleted.');
            case 'approve':
                abort_unless(node_perm($node, 'approveUnapprove') || node_perm($node, 'deleteAnyPost'), 403);
                $this->moderation->setThreadState($user, $thread, 'visible');
                break;
            case 'hard_delete':
                abort_unless(node_perm($node, 'hardDeleteAnyPost'), 403);
                $this->moderation->hardDeleteThread($user, $thread);

                return redirect($node->url())->with('success', 'Thread permanently deleted.');
            default:
                abort(404);
        }

        return back()->with('success', 'Done.');
    }

    /**
     * Inline moderation: apply one action to the posts a moderator ticked
     * on the thread page, without leaving the page.
     */
    public function inline(Request $request, Thread $thread)
    {
        $data = $request->validate([
            'action' => ['required', 'in:delete,approve'],
            'posts' => ['required', 'array', 'min:1'],
            'posts.*' => ['integer'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $node = $thread->node;
        $permission = $data['action'] === 'delete' ? 'deleteAnyPost' : 'approveUnapprove';
        abort_unless(node_perm($node, $permission), 403);

        $state = $data['action'] === 'delete' ? 'deleted' : 'visible';
        $posts = Post::where('thread_id', $thread->id)
            ->whereIn('id', $data['posts'])
            ->orderBy('position')
            ->get();

        $changed = 0;
        $skipped = 0;
        foreach ($posts as $post) {
            if ($post->position === 0) {
                $skipped++;      // the first post is the thread; that is the thread tools' job
                continue;
            }
            if ($post->message_state === $state) {
                continue;
            }
            $this->moderation->setPostState($request->user(), $post, $state, $data['reason'] ?? '');
            $changed++;
        }

        $label = $data['action'] === 'delete' ? 'deleted' : 'approved';
        $message = $changed.' post'.($changed === 1 ? '' : 's').' '.$label.'.';
        if ($skipped) {
            $message .= ' The first post was left alone; use the thread tools to change it.';
        }

        return back()->with('success', $message);
    }

    public function showMove(Thread $thread)
    {
        abort_unless(node_perm($thread->node, 'manageAnyThread'), 403);

        return view('mod.move-thread', [
            'thread' => $thread,
            'nodes' => Node::where('node_type', 'forum')->orderBy('display_order')->get(),
        ]);
    }

    public function move(Request $request, Thread $thread)
    {
        abort_unless(node_perm($thread->node, 'manageAnyThread'), 403);

        $validated = $request->validate([
            'node_id' => ['required', 'integer', 'exists:nodes,id'],
            'redirect' => ['nullable', 'boolean'],
        ]);
        $destination = Node::where('node_type', 'forum')->findOrFail($validated['node_id']);

        $this->moderation->moveThread($request->user(), $thread, $destination, $request->boolean('redirect'));

        return redirect($thread->url())->with('success', 'Thread moved to '.$destination->title.'.');
    }

    public function showMerge(Thread $thread)
    {
        abort_unless(node_perm($thread->node, 'manageAnyThread'), 403);

        return view('mod.merge-thread', ['thread' => $thread]);
    }

    public function merge(Request $request, Thread $thread)
    {
        abort_unless(node_perm($thread->node, 'manageAnyThread'), 403);

        $validated = $request->validate([
            'target' => ['required', 'string'],
        ]);

        if (! preg_match('#/threads/(\d+)#', $validated['target'], $m)) {
            return back()->withErrors(['target' => 'Paste the full URL of the destination thread.']);
        }
        $target = Thread::findOrFail((int) $m[1]);
        abort_if($target->id === $thread->id, 422, 'Cannot merge a thread into itself.');

        $this->moderation->mergeThreads($request->user(), $thread, $target);

        return redirect($target->url())->with('success', 'Threads merged.');
    }
}
