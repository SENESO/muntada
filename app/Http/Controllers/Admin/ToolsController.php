<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Node;
use App\Models\Post;
use App\Models\Thread;
use App\Models\User;
use App\Services\PermissionService;
use App\Services\ThreadService;

class ToolsController extends Controller
{
    public function rebuildCounters(ThreadService $threads)
    {
        foreach (Thread::all() as $thread) {
            $threads->recountThread($thread);
        }
        foreach (Node::where('node_type', 'forum')->get() as $node) {
            $threads->recountNode($node);
        }
        foreach (User::all() as $user) {
            $threads->recountUser($user);
        }
        $threads->recountTags();

        return back()->with('success', 'Counters rebuilt.');
    }

    public function flushPermissions(PermissionService $permissions)
    {
        $permissions->flushCaches();

        return back()->with('success', 'Permission caches flushed.');
    }
}
