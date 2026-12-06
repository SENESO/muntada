<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Thread;
use App\Services\ReadStateService;
use Illuminate\Http\Request;

class WhatsNewController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(user_perm('search') || user_perm('view'), 403);

        $viewableIds = Node::where('node_type', 'forum')->get()
            ->filter(fn (Node $node) => node_perm($node, 'viewNode'))
            ->pluck('id')
            ->all();

        $tab = $request->query('tab') === 'recent' ? 'recent' : 'unread';

        $base = Thread::whereIn('node_id', $viewableIds)
            ->where('discussion_state', 'visible')
            ->with(['node', 'user', 'prefix']);

        if ($tab === 'unread') {
            $threads = (clone $base)->orderByDesc('last_post_at')->paginate(25)->withQueryString();
            app(ReadStateService::class)->annotate($request->user(), $threads->getCollection());
            $threads->setCollection($threads->getCollection()->filter(fn (Thread $t) => $t->is_unread)->values());
        } else {
            $threads = (clone $base)->where('last_post_at', '>=', now()->subDays(7))
                ->orderByDesc('last_post_at')
                ->paginate(25)
                ->withQueryString();
            app(ReadStateService::class)->annotate($request->user(), $threads->getCollection());
        }

        $unreadCount = (clone $base)->orderByDesc('last_post_at')->take(300)->get()
            ->pipe(fn ($rows) => tap($rows, fn ($r) => app(ReadStateService::class)->annotate($request->user(), $r)))
            ->filter(fn (Thread $t) => $t->is_unread)
            ->count();

        return view('whats-new.index', compact('threads', 'tab', 'unreadCount'));
    }
}
