@extends('layouts.admin')
@section('title', 'Contact messages')
@section('admin')
<div class="pageHeader">
    <h1>Contact messages @if($openCount)<span class="countBadge">{{ $openCount }} open</span>@endif</h1>
    <div class="segmented">
        <a href="{{ route('admin.contact-messages.index') }}" class="segmented-item {{ $filter === 'open' ? 'is-active' : '' }}">Open</a>
        <a href="{{ route('admin.contact-messages.index', ['filter' => 'handled']) }}" class="segmented-item {{ $filter === 'handled' ? 'is-active' : '' }}">Handled</a>
    </div>
</div>
<div class="block">
    @forelse($messages as $message)
        <div class="contactMessage {{ $message->handled ? 'is-handled' : '' }}">
            <div class="contactMessage-head">
                <strong>{{ $message->subject }}</strong>
                <span class="contactMessage-meta">{{ $message->name }} &lt;{{ $message->email }}&gt; · {{ $message->created_at->format('j M Y, H:i') }}@if($message->user_id) · member #{{ $message->user_id }}@endif</span>
            </div>
            <p class="contactMessage-body">{{ $message->message }}</p>
            <div class="contactMessage-actions">
                <a class="button button--small" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.$message->subject) }}">Reply by email</a>
                <form method="POST" action="{{ route('admin.contact-messages.toggle', $message) }}">
                    @csrf
                    <button class="button button--small">{{ $message->handled ? 'Reopen' : 'Mark handled' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.contact-messages.destroy', $message) }}" onsubmit="return confirm('Delete this message?')">
                    @csrf
                    @method('DELETE')
                    <button class="button button--small button--danger">Delete</button>
                </form>
            </div>
        </div>
    @empty
        <div class="block-body adminNote">{{ $filter === 'open' ? 'No open messages. Everything has been answered.' : 'Nothing has been marked handled yet.' }}</div>
    @endforelse
</div>
{{ $messages->links('partials.pagination') }}
@endsection
