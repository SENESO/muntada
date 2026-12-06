@extends('layouts.app')
@section('title', $conversation->title)
@section('content')
<div class="pageHeader">
    <h1>{{ $conversation->title }}</h1>
    @php $messageCount = $messages->total(); @endphp
    <div class="pageHeader-meta">{{ $messageCount }} {{ $messageCount === 1 ? 'message' : 'messages' }} · with {{ $conversation->recipients->where('user_id', '!=', auth()->id())->map(fn ($r) => $r->user->username)->join(', ') ?: 'yourself' }}</div>
    <div class="pageHeader-actions">
        <form method="POST" action="{{ route('conversations.star', $conversation) }}">@csrf
            <button class="button button--small">@if($recipient->is_starred)<x-icon name="star" /> Starred @else<x-icon name="star-outline" /> Star @endif</button>
        </form>
        <form method="POST" action="{{ route('conversations.leave', $conversation) }}" onsubmit="return confirm('Leave this conversation?')">@csrf
            <button class="button button--small button--danger">Leave</button>
        </form>
    </div>
</div>
<p style="color:var(--text-secondary);font-size:13px;margin-top:-8px;">
    Participants: {{ $conversation->recipients->map(fn ($r) => $r->user->username)->join(', ') }}
</p>

<div class="block">
    @foreach($messages as $message)
        @php $messageAttachments = $attachments->get($message->id, collect()); @endphp
        <div class="message" style="display:flex;gap:12px;padding:14px 18px;border-bottom:1px solid var(--separator);">
            <img src="{{ $message->user?->avatarUrl() }}" class="avatar" alt="">
            <div style="flex:1;min-width:0;">
                <div class="message-header">
                    <strong>{{ $message->username }}</strong>
                    <span>{{ $message->created_at->diffForHumans() }}</span>
                </div>
                <div class="message-body">{!! bbcode($message->message, $messageAttachments->all()) !!}</div>
                @if($messageAttachments->isNotEmpty())
                    <div class="message-attachments">
                        @foreach($messageAttachments as $attachment)
                            @if($attachment->is_image)
                                <a href="{{ $attachment->url() }}" target="_blank"><img src="{{ $attachment->url() }}" style="max-width:180px;max-height:120px;border-radius:9px;" alt=""></a>
                            @else
                                <a class="attachment-file" href="{{ $attachment->url() }}"><x-icon name="paperclip" /> {{ $attachment->filename }}</a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endforeach
</div>

{{ $messages->links('partials.pagination') }}

<div class="block">
    <div class="block-body">
        <form method="POST" action="{{ route('conversations.reply', $conversation) }}">
            @csrf
            @include('partials.editor', ['textareaId' => 'conversationReply', 'value' => old('message', $draft?->message), 'draftType' => 'conversation_message', 'draftKey' => 'conversation:'.$conversation->id])
            <div style="margin-top:12px;text-align:right;"><button class="button button--primary">Send</button></div>
        </form>
    </div>
</div>
@endsection
