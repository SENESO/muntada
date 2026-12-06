<?php

namespace App\Http\Controllers;

use App\Models\Node;
use App\Models\Thread;

class FeedController extends Controller
{
    public function global()
    {
        $threads = Thread::where('discussion_state', 'visible')
            ->with('node')
            ->latest('last_post_at')
            ->limit(30)
            ->get()
            ->filter(fn ($t) => node_perm($t->node, 'viewNode'));

        return response()->view('feeds.rss', [
            'threads' => $threads,
            'title' => option('boardTitle'),
            'link' => route('home'),
        ])->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function node(Node $node)
    {
        abort_unless(node_perm($node, 'viewNode'), 403);

        $threads = Thread::where('node_id', $node->id)
            ->where('discussion_state', 'visible')
            ->latest('last_post_at')
            ->limit(30)
            ->get();

        return response()->view('feeds.rss', [
            'threads' => $threads,
            'title' => option('boardTitle').' - '.$node->title,
            'link' => $node->url(),
        ])->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function sitemapIndex()
    {
        $threadCount = Thread::where('discussion_state', 'visible')->count();
        $pages = max(1, (int) ceil($threadCount / 5000));

        return response()->view('feeds.sitemap-index', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function sitemapThreads(int $page)
    {
        $threads = Thread::where('discussion_state', 'visible')
            ->with('node')
            ->orderBy('id')
            ->forPage($page, 5000)
            ->get()
            ->filter(fn ($t) => ! $t->node->private_node && node_perm($t->node, 'viewNode'));

        return response()->view('feeds.sitemap-threads', ['threads' => $threads])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function sitemapNodes()
    {
        $nodes = Node::where('node_type', 'forum')->get()->filter(fn ($n) => ! $n->private_node && node_perm($n, 'viewNode'));

        return response()->view('feeds.sitemap-nodes', ['nodes' => $nodes])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
