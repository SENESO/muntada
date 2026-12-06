<?php

namespace App\Services;

use App\Mail\ConversationMail;
use App\Mail\MentionMail;
use App\Mail\ThreadReplyMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Sends notification email when the board is configured to and the member
 * has not opted out. Failures never break the action that triggered them.
 */
class BoardMailer
{
    public function enabled(): bool
    {
        return (bool) option('mailNotifications') && filled(option('mailHost')) || (bool) option('mailNotifications') && config('mail.default') !== 'log';
    }

    public function optedOut(User $user): bool
    {
        $optouts = $user->alert_optouts ?? [];

        return in_array('email', (array) ($optouts['optouts'] ?? []), true);
    }

    public function threadReply(User $watcher, User $from, \App\Models\Thread $thread, string $message): void
    {
        if (! $this->canSend($watcher)) {
            return;
        }

        $this->send($watcher, new ThreadReplyMail(
            threadTitle: $thread->title,
            replier: $from->username,
            excerpt: $this->excerpt($message),
            url: route('threads.show', ['thread' => $thread->id, 'slug' => $thread->slug]).'#latest',
            unsubscribeUrl: route('account.preferences'),
        ));
    }

    public function mention(User $target, User $from, \App\Models\Thread $thread, string $message): void
    {
        if (! $this->canSend($target)) {
            return;
        }

        $this->send($target, new MentionMail(
            threadTitle: $thread->title,
            author: $from->username,
            excerpt: $this->excerpt($message),
            url: route('threads.show', ['thread' => $thread->id, 'slug' => $thread->slug]),
            unsubscribeUrl: route('account.preferences'),
        ));
    }

    public function conversationMessage(User $recipient, User $from, \App\Models\Conversation $conversation, string $message): void
    {
        if (! $this->canSend($recipient)) {
            return;
        }

        $this->send($recipient, new ConversationMail(
            conversationTitle: $conversation->title,
            sender: $from->username,
            excerpt: $this->excerpt($message),
            url: route('conversations.show', $conversation),
            unsubscribeUrl: route('account.preferences'),
        ));
    }

    protected function canSend(User $user): bool
    {
        return $this->enabled() && $user->email && ! $this->optedOut($user);
    }

    protected function send(User $user, \Illuminate\Mail\Mailable $mailable): void
    {
        try {
            Mail::to($user->email, $user->username)->send($mailable);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function excerpt(string $message, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags(app(BbCodeParser::class)->toPlainText($message))));

        return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit).'…' : $text;
    }
}
