<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\ConversationRecipient;
use App\Models\Draft;
use App\Models\User;
use App\Services\AlertService;
use App\Services\ThreadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ConversationController extends Controller
{
    public function __construct(protected ThreadService $threads) {}

    public function index(Request $request)
    {
        $filter = in_array($request->query('filter'), ['unread', 'starred'], true)
            ? $request->query('filter')
            : 'all';

        $all = ConversationRecipient::where('user_id', auth()->id())
            ->where('recipient_state', 'active')
            ->with(['conversation.starter', 'conversation.recipients.user'])
            ->get();

        $isUnread = fn (ConversationRecipient $r) => ! $r->last_read_at
            || ($r->conversation->last_message_at && $r->conversation->last_message_at > $r->last_read_at);

        $unreadCount = $all->filter($isUnread)->count();

        $recipients = $all
            ->when($filter === 'unread', fn ($rows) => $rows->filter($isUnread))
            ->when($filter === 'starred', fn ($rows) => $rows->filter(fn ($r) => $r->is_starred))
            ->sortByDesc(fn ($r) => $r->conversation->last_message_at)
            ->values();

        return view('conversations.index', compact('recipients', 'filter', 'unreadCount'));
    }

    public function create()
    {
        abort_unless(user_perm('startConversation'), 403);

        $draft = Draft::where('user_id', auth()->id())->where('content_type', 'conversation')->where('content_key', 'new')->first();

        return view('conversations.create', compact('draft'));
    }

    public function store(Request $request)
    {
        abort_unless(user_perm('startConversation'), 403);

        $validated = $request->validate([
            'recipients' => ['required', 'string', 'max:300'],
            'title' => ['required', 'string', 'min:2', 'max:150'],
            'message' => ['required', 'string', 'max:50000'],
            'temp_hash' => ['nullable', 'string', 'max:40'],
        ]);

        $this->threads->assertNotFlooding($request->user());
        $this->threads->assertNotSpam($request->user(), $validated['message']);

        $names = collect(explode(',', $validated['recipients']))
            ->map(fn ($n) => trim($n))
            ->filter()
            ->unique()
            ->values();

        $max = (int) user_perm('maxConversationRecipients') ?: 5;
        abort_if($names->count() > $max, 422, "You can add at most {$max} recipients.");

        $users = User::whereIn('username', $names)->where('user_state', 'valid')->get();
        $missing = $names->diff($users->pluck('username'));
        if ($missing->isNotEmpty()) {
            return back()->withErrors(['recipients' => 'Unknown members: '.$missing->join(', ')])->withInput();
        }

        $user = $request->user();
        $conversation = DB::transaction(function () use ($user, $users, $validated) {
            $conversation = Conversation::create([
                'title' => $validated['title'],
                'user_id' => $user->id,
                'username' => $user->username,
                'last_message_at' => now(),
                'last_message_user_id' => $user->id,
                'last_message_username' => $user->username,
            ]);

            $message = $conversation->messages()->create([
                'user_id' => $user->id,
                'username' => $user->username,
                'message' => $validated['message'],
            ]);

            $conversation->update([
                'first_message_id' => $message->id,
                'last_message_id' => $message->id,
                'reply_count' => 0,   // the count is messages minus the opening one
            ]);

            $all = $users->push($user)->unique('id');
            foreach ($all as $participant) {
                $conversation->recipients()->create([
                    'user_id' => $participant->id,
                    'last_read_at' => $participant->id === $user->id ? now() : null,
                ]);
            }

            if ($validated['temp_hash'] ?? null) {
                \App\Models\Attachment::where('temp_hash', $validated['temp_hash'])
                    ->where('user_id', $user->id)
                    ->whereNull('content_id')
                    ->update(['content_type' => 'conversation_message', 'content_id' => $message->id, 'temp_hash' => null]);
            }

            return $conversation;
        });

        Draft::where('user_id', $user->id)->where('content_type', 'conversation')->where('content_key', 'new')->delete();
        $this->threads->markPosted($user);

        foreach ($users as $participant) {
            app(AlertService::class)->alert($participant, $user, 'conversation', $conversation->id, 'conversation_invite', [
                'thread_title' => $conversation->title,
            ]);
        }

        return redirect()->route('conversations.show', $conversation)->with('success', 'Conversation started.');
    }

    public function show(Conversation $conversation)
    {
        $recipient = $this->recipientFor($conversation);
        $recipient->update(['last_read_at' => now()]);

        $messages = $conversation->messages()->with('user')->orderBy('created_at')->paginate(20);
        $messages->getCollection()->transform(function ($m) { return $m; });

        $attachments = \App\Models\Attachment::where('content_type', 'conversation_message')
            ->whereIn('content_id', $messages->pluck('id'))
            ->get()
            ->groupBy('content_id');

        $draft = Draft::where('user_id', auth()->id())
            ->where('content_type', 'conversation_message')
            ->where('content_key', 'conversation:'.$conversation->id)
            ->first();

        return view('conversations.show', [
            'conversation' => $conversation->load('recipients.user'),
            'messages' => $messages,
            'attachments' => $attachments,
            'draft' => $draft,
            'recipient' => $recipient,
        ]);
    }

    public function reply(Conversation $conversation, Request $request)
    {
        $recipient = $this->recipientFor($conversation);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:50000'],
            'temp_hash' => ['nullable', 'string', 'max:40'],
        ]);

        $this->threads->assertNotFlooding($request->user());
        $this->threads->assertNotSpam($request->user(), $validated['message']);

        $message = DB::transaction(function () use ($conversation, $request, $validated) {
            $message = $conversation->messages()->create([
                'user_id' => $request->user()->id,
                'username' => $request->user()->username,
                'message' => $validated['message'],
            ]);

            $conversation->update([
                'reply_count' => $conversation->messages()->count() - 1,
                'last_message_id' => $message->id,
                'last_message_at' => now(),
                'last_message_user_id' => $request->user()->id,
                'last_message_username' => $request->user()->username,
            ]);

            if ($validated['temp_hash'] ?? null) {
                \App\Models\Attachment::where('temp_hash', $validated['temp_hash'])
                    ->where('user_id', $request->user()->id)
                    ->whereNull('content_id')
                    ->update(['content_type' => 'conversation_message', 'content_id' => $message->id, 'temp_hash' => null]);
            }

            // Restore the conversation for recipients who deleted it, XenForo-style.
            $conversation->recipients()->where('recipient_state', 'deleted')->update(['recipient_state' => 'active']);
            $conversation->recipients()->where('user_id', $request->user()->id)->update(['last_read_at' => now()]);

            return $message;
        });

        Draft::where('user_id', $request->user()->id)
            ->where('content_type', 'conversation_message')
            ->where('content_key', 'conversation:'.$conversation->id)
            ->delete();

        $this->threads->markPosted($request->user());

        foreach ($conversation->recipients()->where('user_id', '!=', $request->user()->id)->get() as $other) {
            app(AlertService::class)->alert($other->user, $request->user(), 'conversation', $conversation->id, 'conversation_message', [
                'thread_title' => $conversation->title,
            ]);
            app(\App\Services\BoardMailer::class)->conversationMessage($other->user, $request->user(), $conversation, $validated['message']);
        }

        return redirect()->route('conversations.show', $conversation)->with('success', 'Message sent.');
    }

    public function leave(Conversation $conversation, Request $request)
    {
        $recipient = $this->recipientFor($conversation);
        $recipient->update(['recipient_state' => 'deleted']);

        return redirect()->route('conversations.index')->with('success', 'You left the conversation.');
    }

    public function star(Conversation $conversation, Request $request)
    {
        $recipient = $this->recipientFor($conversation);
        $recipient->update(['is_starred' => ! $recipient->is_starred]);

        return back();
    }

    protected function recipientFor(Conversation $conversation): ConversationRecipient
    {
        $recipient = ConversationRecipient::where('conversation_id', $conversation->id)
            ->where('user_id', auth()->id())
            ->first();
        abort_unless($recipient && $recipient->recipient_state !== 'deleted', 404);

        return $recipient;
    }
}
