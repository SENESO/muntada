<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Services\BbCodeParser;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(user_perm('search'), 403);

        $started = microtime(true);
        $query = trim((string) $request->input('q', ''));
        $results = null;
        $type = $request->input('type', 'posts');
        $nodeId = (int) $request->input('node') ?: null;
        $threadId = (int) $request->input('thread') ?: null;
        $authorName = trim((string) $request->input('author', ''));
        $author = null;
        $authorMissing = false;
        if ($authorName !== '') {
            $author = \App\Models\User::where('username', $authorName)->where('user_state', 'valid')->first();
            $authorMissing = ! $author;
        }

        $thread = null;
        if ($threadId) {
            $thread = Thread::with('node')->find($threadId);
            abort_unless($thread && $thread->discussion_state === 'visible' && node_perm($thread->node, 'viewNode'), 404);
        }

        // Only forums this member can read take part, so the count and the list agree.
        $forumNodes = Node::where('node_type', 'forum')->orderBy('title')->get();
        $viewableNodes = $forumNodes->filter(fn (Node $node) => node_perm($node, 'viewNode'));
        $viewableIds = $viewableNodes->pluck('id')->all();

        if ($request->filled('tag')) {
            $type = 'threads';
            $results = Thread::where('discussion_state', 'visible')
                ->whereIn('node_id', $viewableIds)
                ->whereHas('tags', fn ($q) => $q->where('tag', $request->input('tag')))
                ->whereHas('node', fn ($q) => $q->where('node_type', 'forum'))
                ->with('node', 'prefix', 'user')
                ->latest('last_post_at')
                ->paginate(20)
                ->withQueryString();
            $results = $this->filterVisible($results);
        } elseif ($authorMissing) {
            $results = null;
        } elseif ($query !== '') {
            if ($type === 'titles') {
                $results = Thread::where('discussion_state', 'visible')
                    ->whereIn('node_id', $viewableIds)
                    ->when($nodeId, fn ($q) => $q->where('node_id', $nodeId))
                    ->when($threadId, fn ($q) => $q->where('id', $threadId))
                    ->when($author, fn ($q) => $q->where('user_id', $author->id))
                    ->whereRaw('MATCH(title) AGAINST(? IN NATURAL LANGUAGE MODE)', [$query])
                    ->with('node', 'prefix', 'user')
                    ->paginate(20)
                    ->withQueryString();
                $results = $this->filterVisible($results);
            } else {
                $results = Post::where('message_state', 'visible')
                    ->when($author, fn ($q) => $q->where('user_id', $author->id))
                    ->whereHas('thread', fn ($t) => $t->whereIn('node_id', $viewableIds)
                        ->when($nodeId, fn ($q) => $q->where('node_id', $nodeId))
                        ->when($threadId, fn ($q) => $q->where('id', $threadId)))
                    ->whereRaw('MATCH(message) AGAINST(? IN NATURAL LANGUAGE MODE)', [$query])
                    ->whereHas('thread', fn ($q) => $q->where('discussion_state', 'visible'))
                    ->with('thread.node', 'user')
                    ->paginate(20)
                    ->withQueryString();
                $results = $this->filterVisible($results, 'thread.node');
            }
        }

        return view('search.index', [
            'query' => $request->input('tag') ? '#'.$request->input('tag') : $query,
            'results' => $results,
            'type' => $type,
            'nodeId' => $nodeId,
            'thread' => $thread,
            'authorName' => $authorName,
            'authorMissing' => $authorMissing,
            'elapsed' => round((microtime(true) - $started) * 1000),
            'nodes' => $viewableNodes->values(),
            'parser' => app(BbCodeParser::class),
        ]);
    }

    protected function filterVisible($paginator, string $nodeRelation = 'node')
    {
        $paginator->getCollection()->transform(function ($item) use ($nodeRelation) {
            $node = data_get($item, $nodeRelation);

            return $node && node_perm($node, 'viewNode') ? $item : null;
        });
        $paginator->setCollection($paginator->getCollection()->filter()->values());

        return $paginator;
    }
}
