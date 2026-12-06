<?php

namespace App\Http\Controllers;

use App\Models\Draft;
use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Models\ThreadWatch;
use App\Services\ThreadService;
use Illuminate\Http\Request;

class ThreadController extends Controller
{
    public function __construct(protected ThreadService $threads) {}

    public function create(Node $node)
    {
        abort_unless($node->node_type === 'forum', 404);
        abort_unless(node_perm($node, 'viewNode'), 403);
        abort_unless(node_perm($node, 'postThread'), 403);

        $draft = Draft::where('user_id', auth()->id())
            ->where('content_type', 'thread')
            ->where('content_key', 'node:'.$node->id)
            ->first();

        return view('threads.create', [
            'node' => $node,
            'prefixes' => $node->prefixes()->orderBy('display_order')->get(),
            'draft' => $draft,
        ]);
    }

    public function store(Node $node, Request $request)
    {
        abort_unless($node->node_type === 'forum', 404);
        abort_unless(node_perm($node, 'postThread'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'max:50000'],
            'prefix_id' => ['nullable', 'integer', 'exists:thread_prefixes,id'],
            'tags' => ['nullable', 'string', 'max:200'],
            'temp_hash' => ['nullable', 'string', 'max:40'],
            'watch' => ['nullable', 'boolean'],
            'watch_email' => ['nullable', 'boolean'],
            'poll.question' => ['nullable', 'string', 'max:150'],
            'poll.options' => ['nullable', 'array', 'max:15'],
            'poll.options.*' => ['nullable', 'string', 'max:150'],
            'poll.max_votes' => ['nullable', 'integer', 'min:1', 'max:15'],
            'poll.close_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $thread = $this->threads->createThread($request->user(), $node, $validated);

        Draft::where('user_id', $request->user()->id)
            ->where('content_type', 'thread')
            ->where('content_key', 'node:'.$node->id)
            ->delete();

        if ($thread->discussion_state === 'moderated') {
            return redirect($node->url())->with('success', 'Your thread was submitted and is awaiting approval by a moderator.');
        }

        return redirect($thread->url())->with('success', 'Thread posted.');
    }

    public function show(Request $request, Thread $thread, ?string $slug = null)
    {
        abort_unless(node_perm($thread->node, 'viewNode'), 403);

        if ($thread->discussion_state === 'deleted' && ! user_perm('viewDeleted')) {
            abort(404);
        }
        if ($thread->discussion_state === 'moderated' && ! user_perm('viewModerated') && $thread->user_id !== auth()->id()) {
            abort(404);
        }
        if ($slug !== $thread->slug) {
            return redirect($thread->url($request->only('page')), 301);
        }

        $thread->increment('view_count');

        $posts = Post::where('thread_id', $thread->id)
            ->where(function ($q) use ($thread) {
                $q->where('message_state', 'visible')
                    ->when(user_perm('viewModerated') || $thread->user_id === auth()->id(), fn ($q2) => $q2->orWhere('message_state', 'moderated'))
                    ->when(user_perm('viewDeleted'), fn ($q2) => $q2->orWhere('message_state', 'deleted'));
                if (auth()->check()) {
                    $q->orWhere('user_id', auth()->id());
                }
            })
            ->with(['user.primaryGroup', 'user.groups'])
            ->orderBy('position')
            ->paginate((int) option('postsPerPage'))
            ->withQueryString();

        // Opening a thread marks everything on this page as read, which is what
        // clears the bold row and moves the jump-to-unread target forward.
        $reads = app(\App\Services\ReadStateService::class);
        if (auth()->check()) {
            $lastOnPage = $posts->last();
            $reads->markRead(auth()->user(), $thread, $lastOnPage?->id);
        }

        $postIds = $posts->pluck('id');
        $attachments = \App\Models\Attachment::where('content_type', 'post')
            ->whereIn('content_id', $postIds)
            ->get()
            ->groupBy('content_id');
        $reactions = \App\Models\ContentReaction::where('content_type', 'post')
            ->whereIn('content_id', $postIds)
            ->with('reaction', 'user')
            ->get()
            ->groupBy('content_id');

        $ignored = auth()->check()
            ? auth()->user()->ignoredUsers()->pluck('users.id')->all()
            : [];

        $draft = auth()->check()
            ? Draft::where('user_id', auth()->id())->where('content_type', 'post')->where('content_key', 'thread:'.$thread->id)->first()
            : null;

        return view('threads.show', [
            'thread' => $thread->load(['node', 'prefix', 'user', 'poll.options', 'tags']),
            'posts' => $posts,
            'attachments' => $attachments,
            'reactions' => $reactions,
            'ignored' => $ignored,
            'draft' => $draft,
            'watching' => auth()->check() && ThreadWatch::where('thread_id', $thread->id)->where('user_id', auth()->id())->exists(),
            'myVotes' => auth()->check() && $thread->poll
                ? \App\Models\PollVote::whereIn('poll_option_id', $thread->poll->options->pluck('id'))->where('user_id', auth()->id())->pluck('poll_option_id')->all()
                : [],
        ]);
    }

    public function markUnread(Thread $thread, Request $request)
    {
        abort_unless(node_perm($thread->node, 'viewNode'), 403);

        app(\App\Services\ReadStateService::class)->markUnread($request->user(), $thread);

        return redirect($thread->node->url())->with('success', 'Thread marked unread.');
    }

    public function reply(Thread $thread, Request $request)
    {
        abort_unless(node_perm($thread->node, 'viewNode'), 403);
        abort_if($thread->discussion_state === 'deleted', 404);
        abort_unless($thread->discussion_open || node_perm($thread->node, 'lockThread'), 403, 'This thread is locked.');
        abort_unless(node_perm($thread->node, 'postReply'), 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:50000'],
            'temp_hash' => ['nullable', 'string', 'max:40'],
            'watch' => ['nullable', 'boolean'],
            'watch_email' => ['nullable', 'boolean'],
        ]);

        $post = $this->threads->createReply($request->user(), $thread, $validated);

        Draft::where('user_id', $request->user()->id)
            ->where('content_type', 'post')
            ->where('content_key', 'thread:'.$thread->id)
            ->delete();

        if ($post->message_state === 'moderated') {
            return redirect($thread->url())->with('success', 'Your reply was submitted and is awaiting approval.');
        }

        return redirect($post->url());
    }

    public function edit(Thread $thread)
    {
        abort_unless(node_perm($thread->node, 'viewNode'), 403);
        $user = auth()->user();
        $can = ($thread->user_id === $user->id && node_perm($thread->node, 'editThreadBySelf'))
            || node_perm($thread->node, 'editAnyThread');
        abort_unless($can, 403);

        return view('threads.edit', [
            'thread' => $thread->load('tags'),
            'prefixes' => $thread->node->prefixes()->orderBy('display_order')->get(),
        ]);
    }

    public function update(Thread $thread, Request $request)
    {
        abort_unless(node_perm($thread->node, 'viewNode'), 403);
        $user = $request->user();
        $can = ($thread->user_id === $user->id && node_perm($thread->node, 'editThreadBySelf'))
            || node_perm($thread->node, 'editAnyThread');
        abort_unless($can, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'prefix_id' => ['nullable', 'integer', 'exists:thread_prefixes,id'],
            'tags' => ['nullable', 'string', 'max:200'],
        ]);

        $thread->update([
            'title' => $validated['title'],
            'prefix_id' => $validated['prefix_id'] ?? null,
        ]);
        $this->threads->syncTags($thread, $validated['tags'] ?? '');
        $this->threads->recountNode($thread->node);

        app(\App\Services\ModerationService::class)->log($user, 'thread_edit', 'thread', $thread->id, "Thread \"{$thread->title}\" edited");

        return redirect($thread->url())->with('success', 'Thread updated.');
    }

    public function watch(Thread $thread, Request $request)
    {
        abort_unless(node_perm($thread->node, 'viewNode'), 403);
        ThreadWatch::updateOrCreate(
            ['thread_id' => $thread->id, 'user_id' => $request->user()->id],
            ['email_notify' => $request->boolean('email')]
        );

        return back()->with('success', 'You will be notified about new replies.');
    }

    public function unwatch(Thread $thread, Request $request)
    {
        ThreadWatch::where('thread_id', $thread->id)->where('user_id', $request->user()->id)->delete();

        return back()->with('success', 'You are no longer watching this thread.');
    }
}
