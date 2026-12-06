@extends('layouts.admin')
@section('title', 'Email bans')
@section('admin')
<div class="pageHeader"><h1>Email bans</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('admin.email-bans.store') }}" style="display:flex;gap:8px;flex-wrap:wrap;">
        @csrf
        <input name="pattern" placeholder="Pattern, e.g. *@spammy.tld" required style="flex:1;min-width:220px;">
        <input name="reason" placeholder="Reason (optional)" style="flex:1;min-width:180px;">
        <button class="button button--primary">Add ban</button>
    </form>
</div>
    @foreach($bans as $ban)
        <div class="memberRow">
            <div class="memberRow-main">
                <code>{{ $ban->pattern }}</code>
                @if($ban->reason)<span style="color:var(--text-tertiary);font-size:12.5px;"> · {{ $ban->reason }}</span>@endif
            </div>
            <form method="POST" action="{{ route('admin.email-bans.destroy', $ban) }}">
                @csrf @method('DELETE')
                <button class="button button--small button--danger">Remove</button>
            </form>
        </div>
    @endforeach
    <div class="block-body">{{ $bans->links('partials.pagination') }}</div>
</div>
@endsection
