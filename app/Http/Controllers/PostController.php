<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\ContentReaction;
use App\Models\Post;
use App\Models\PostEdit;
use App\Services\ModerationService;
use App\Services\ReactionService;
use App\Services\ReportService;
use App\Services\ThreadService;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(
        protected ThreadService $threads,
        protected ReactionService $reactions,
        protected ModerationService $moderation,
        protected ReportService $reports,
    ) {}

    public function show(Post $post)
    {
        abort_unless(node_perm($post->thread->node, 'viewNode'), 403);

        return redirect($post->url());
    }

    public function edit(Post $post)
    {
        $this->authorizeEdit($post);

        return view('posts.edit', ['post' => $post->load('thread.node')]);
    }

    public function update(Post $post, Request $request)
    {
        $this->authorizeEdit($post);

        $validated = $request->validate(['message' => ['required', 'string', 'max:50000']]);
        $this->threads->assertNotSpam($request->user(), $validated['message']);

        PostEdit::create([
            'post_id' => $post->id,
            'user_id' => $request->user()->id,
            'old_message' => $post->message,
        ]);

        $post->update([
            'message' => $validated['message'],
            'last_edited_at' => now(),
            'last_edit_user_id' => $request->user()->id,
        ]);

        return redirect($post->url())->with('success', 'Post updated.');
    }

    public function destroy(Post $post, Request $request)
    {
        $user = $request->user();
        $node = $post->thread->node;

        if ($request->boolean('hard')) {
            abort_unless(node_perm($node, 'hardDeleteAnyPost'), 403);
            $thread = $post->thread;
            $this->moderation->hardDeletePost($user, $post);

            return redirect($thread->exists ? $thread->url() : $node->url())->with('success', 'Post permanently deleted.');
        }

        $can = ($post->user_id === $user->id && node_perm($node, 'deleteOwnPost'))
            || node_perm($node, 'deleteAnyPost');
        abort_unless($can, 403);

        $this->moderation->setPostState($user, $post, 'deleted', $request->input('reason', ''));

        return back()->with('success', 'Post deleted.');
    }

    public function restore(Post $post, Request $request)
    {
        $node = $post->thread->node;
        abort_unless(node_perm($node, 'deleteAnyPost') || node_perm($node, 'approveUnapprove'), 403);

        $this->moderation->setPostState($request->user(), $post, 'visible');

        return back()->with('success', 'Post restored.');
    }

    public function react(Post $post, Request $request)
    {
        abort_unless(node_perm($post->thread->node, 'viewNode'), 403);
        abort_unless(node_perm($post->thread->node, 'react'), 403);
        abort_if($post->message_state !== 'visible', 404);

        $validated = $request->validate(['reaction_id' => ['required', 'integer', 'exists:reactions,id']]);

        [$current, $count] = $this->reactions->react($request->user(), 'post', $post->id, $validated['reaction_id']);

        if ($request->expectsJson()) {
            return response()->json(['current' => $current, 'count' => $count]);
        }

        return back();
    }

    public function reactions(Post $post)
    {
        abort_unless(node_perm($post->thread->node, 'viewNode'), 403);

        $reactions = ContentReaction::where('content_type', 'post')
            ->where('content_id', $post->id)
            ->with('user', 'reaction')
            ->latest()
            ->get();

        return view('posts.reactions', ['post' => $post, 'reactions' => $reactions]);
    }

    public function quote(Post $post)
    {
        abort_unless(node_perm($post->thread->node, 'viewNode'), 403);
        abort_if($post->message_state !== 'visible', 404);

        $message = preg_replace('/\[quote.*?\[\/quote\]/s', '', $post->message);

        return response()->json([
            'id' => $post->id,
            'username' => $post->username,
            'quote' => "[quote=\"{$post->username}, post: {$post->id}\"]".trim($message)."[/quote]\n",
        ]);
    }

    public function history(Post $post)
    {
        abort_unless(node_perm($post->thread->node, 'viewModerated') || user_perm('viewModLog') || node_perm($post->thread->node, 'editAnyPost'), 403);

        return view('posts.history', [
            'post' => $post,
            'edits' => $post->edits()->with('user')->latest()->get(),
        ]);
    }

    public function report(Post $post, Request $request)
    {
        abort_unless(node_perm($post->thread->node, 'viewNode'), 403);
        abort_unless(user_perm('reportContent'), 403);

        if ($request->isMethod('post')) {
            $validated = $request->validate(['message' => ['required', 'string', 'max:1000']]);
            $this->reports->report($request->user(), 'post', $post->id, $validated['message']);

            return redirect($post->url())->with('success', 'Thank you. A moderator will review your report.');
        }

        return view('posts.report', ['post' => $post->load('thread')]);
    }

    public function bookmark(Post $post, Request $request)
    {
        abort_unless(node_perm($post->thread->node, 'viewNode'), 403);

        $existing = Bookmark::where('user_id', $request->user()->id)
            ->where('content_type', 'post')
            ->where('content_id', $post->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', 'Bookmark removed.');
        }

        Bookmark::create([
            'user_id' => $request->user()->id,
            'content_type' => 'post',
            'content_id' => $post->id,
            'label' => $request->input('label'),
        ]);

        return back()->with('success', 'Post bookmarked.');
    }

    public function ip(Post $post)
    {
        abort_unless(user_perm('viewIps'), 403);

        return response()->json(['ip' => $post->ip_address ?? 'not recorded']);
    }

    protected function authorizeEdit(Post $post): void
    {
        $user = auth()->user();
        $node = $post->thread->node;
        abort_unless(node_perm($node, 'viewNode'), 403);

        $can = ($post->user_id === $user->id && node_perm($node, 'editOwnPost'))
            || node_perm($node, 'editAnyPost');
        abort_unless($can, 403);
        abort_if($post->message_state === 'deleted' && ! node_perm($node, 'editAnyPost'), 404);
    }
}
