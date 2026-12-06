<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Services\AlertService;
use Illuminate\Http\Request;

class AccountAlertController extends Controller
{
    public function index()
    {
        $alerts = Alert::where('user_id', auth()->id())->latest()->paginate((int) option('alertsPerPage'));
        app(AlertService::class)->markAllRead(auth()->user());

        return view('account.alerts', compact('alerts'));
    }

    public function markAllRead(Request $request)
    {
        app(AlertService::class)->markAllRead($request->user());

        return back()->with('success', 'All alerts marked as read.');
    }

    public function describe(Alert $alert): string
    {
        $from = $alert->from_username ?? 'Someone';
        $extra = $alert->extra ?? [];

        return match ($alert->action) {
            'reply' => "{$from} replied to \"{$this->title($extra)}\".",
            'mention' => "{$from} mentioned you in \"{$this->title($extra)}\".",
            'quote' => "{$from} quoted you in \"{$this->title($extra)}\".",
            'reaction' => "{$from} reacted to ".match ($alert->content_type) {
                'profile_post' => 'your profile post.',
                'profile_post_comment' => 'your comment.',
                default => 'your post.',
            },
            'new_thread' => "{$from} posted \"{$this->title($extra)}\" in {$this->node($extra)}.",
            'follow' => "{$from} is now following you.",
            'warning' => "You received a warning: {$this->title($extra)}.",
            'approved' => "Your content \"{$this->title($extra)}\" was approved.",
            'profile_post' => "{$from} posted on your profile.",
            'comment' => "{$from} commented on a profile post.",
            'conversation_message' => "{$from} replied to \"{$this->title($extra)}\".",
            'conversation_invite' => "{$from} invited you to \"{$this->title($extra)}\".",
            default => "{$from} notified you.",
        };
    }

    public function url(Alert $alert): string
    {
        return match ($alert->content_type) {
            'post' => route('posts.show', ['post' => $alert->content_id]),
            'thread' => route('threads.show', ['thread' => $alert->content_id, 'slug' => 'thread']),
            'user' => route('members.show', ['user' => $alert->content_id, 'slug' => 'member']),
            'conversation' => route('conversations.show', ['conversation' => $alert->content_id]),
            'warning' => route('members.warnings', ['user' => $alert->user_id]),
            'profile_post' => route('members.show', ['user' => $alert->user_id, 'slug' => 'member']),
            'profile_post_comment' => route('members.show', ['user' => $alert->user_id, 'slug' => 'member', 'tab' => 'posts']),
            default => route('account.alerts'),
        };
    }

    protected function title(array $extra): string
    {
        return $extra['thread_title'] ?? $extra['title'] ?? 'your content';
    }

    protected function node(array $extra): string
    {
        return $extra['node_title'] ?? 'a forum';
    }
}
