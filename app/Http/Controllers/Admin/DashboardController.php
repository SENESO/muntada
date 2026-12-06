<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Report;
use App\Models\Thread;
use App\Models\User;
use App\Models\Warning;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'counts' => [
                'users' => User::count(),
                'threads' => Thread::where('discussion_state', 'visible')->count(),
                'posts' => Post::where('message_state', 'visible')->count(),
                'openReports' => Report::whereIn('report_state', ['open', 'assigned'])->count(),
                'pendingApproval' => Thread::where('discussion_state', 'moderated')->count() + Post::where('message_state', 'moderated')->count(),
                'activeWarnings' => Warning::where('is_expired', false)->count(),
                'banned' => User::where('is_banned', true)->count(),
            ],
            'recentUsers' => User::latest()->limit(8)->get(),
            'recentReports' => Report::whereIn('report_state', ['open', 'assigned'])->latest('last_update_at')->limit(8)->get(),
            'phpVersion' => PHP_VERSION,
            'mysqlVersion' => \Illuminate\Support\Facades\DB::selectOne('SELECT VERSION() v')->v,
        ]);
    }
}
