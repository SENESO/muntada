<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Thread;
use App\Models\ThreadPrefix;
use App\Models\ThreadRedirect;
use App\Models\User;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function index()
    {
        $nodes = Node::orderBy('display_order')->get();
        $visible = $nodes->filter(fn (Node $node) => $node->node_type !== 'forum' || node_perm($node, 'viewNode'))
            ->filter(fn (Node $node) => $node->node_type !== 'category' || $nodes->where('parent_id', $node->id)->contains(fn ($child) => $child->node_type !== 'forum' || node_perm($child, 'viewNode')))
            ->values();

        $tree = $this->buildTree($visible);

        $stats = [
            'threads' => Thread::where('discussion_state', 'visible')->count(),
            'messages' => \App\Models\Post::where('message_state', 'visible')->count(),
            'members' => User::where('user_state', 'valid')->count(),
            'latest' => User::where('user_state', 'valid')->latest('id')->first(),
        ];

        $online = collect();
        if (option('showOnlineUsers')) {
            $online = User::where('last_activity_at', '>=', now()->subMinutes(15))
                ->where(fn ($q) => $q->where('show_online', true)->orWhere('id', auth()->id()))
                ->orderBy('username')
                ->limit(50)
                ->get();
        }

        return view('forums.index', [
            'tree' => $tree,
            'stats' => $stats,
            'online' => $online,
        ]);
    }

    public function show(Request $request, Node $node, ?string $slug = null)
    {
        abort_unless(node_perm($node, 'viewNode'), 403);

        if ($node->node_type === 'link') {
            return redirect()->away($node->link_url);
        }
        if ($slug !== $node->slug) {
            return redirect($node->url(), 301);
        }
        if ($node->node_type === 'category') {
            return redirect()->route('home').'#category-'.$node->id;
        }

        $perPage = (int) option('threadsPerPage');
        $query = Thread::where('node_id', $node->id)
            ->where(fn ($q) => $q->where('discussion_state', 'visible')
                ->when(user_perm('viewModerated'), fn ($q2) => $q2->orWhere('discussion_state', 'moderated'))
                ->when(user_perm('viewDeleted'), fn ($q2) => $q2->orWhere('discussion_state', 'deleted'))
                ->when(auth()->check(), fn ($q2) => $q2->orWhere('user_id', auth()->id())))
            ->with(['prefix', 'user']);

        if ($prefix = $request->integer('prefix_id')) {
            $query->where('prefix_id', $prefix);
        }

        match ($request->input('sort')) {
            'replies' => $query->orderByDesc('reply_count'),
            'views' => $query->orderByDesc('view_count'),
            'created' => $query->orderByDesc('created_at'),
            default => $query->orderByDesc('sticky')->orderByDesc('last_post_at'),
        };

        $threads = $query->paginate($perPage)->withQueryString();

        if (auth()->check()) {
            app(\App\Services\ReadStateService::class)->annotate(auth()->user(), $threads->getCollection());
        }

        $redirects = ThreadRedirect::where('node_id', $node->id)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('thread')
            ->get()
            ->filter(fn ($r) => $r->thread)
            ->when($request->integer('page', 1) > 1, fn ($c) => collect());

        $subForums = Node::where('parent_id', $node->id)->orderBy('display_order')->get()
            ->filter(fn ($child) => $child->node_type !== 'forum' || node_perm($child, 'viewNode'));

        $prefixes = $node->prefixes()->orderBy('display_order')->get();

        return view('forums.show', compact('node', 'threads', 'redirects', 'subForums', 'prefixes') + ['watching' => auth()->check() && \App\Models\NodeWatch::where('node_id', $node->id)->where('user_id', auth()->id())->exists()]);
    }

    public function watch(Request $request, Node $node)
    {
        abort_unless(node_perm($node, 'viewNode'), 403);

        \App\Models\NodeWatch::updateOrCreate(
            ['node_id' => $node->id, 'user_id' => $request->user()->id],
            ['email_notify' => $request->boolean('email')]
        );

        return back()->with('success', 'You will be notified about new threads in '.$node->title.'.');
    }

    public function unwatch(Request $request, Node $node)
    {
        \App\Models\NodeWatch::where('node_id', $node->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return back()->with('success', 'You are no longer watching '.$node->title.'.');
    }

    public function buildTree($nodes): array
    {
        $grouped = $nodes->groupBy('parent_id');
        $build = function ($parentId) use (&$build, $grouped) {
            return ($grouped[$parentId] ?? collect())->map(function ($node) use ($build) {
                return ['node' => $node, 'children' => $build($node->id)];
            })->all();
        };

        return $build(null);
    }
}
