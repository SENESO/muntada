@extends('layouts.admin')
@section('title', 'Notices')
@section('admin')
<div class="pageHeader">
    <h1>Notices</h1>
    <a href="{{ route('admin.notices.create') }}" class="button button--small button--primary">+ New notice</a>
</div>
<div class="block">
    @forelse($notices as $notice)
        <div class="memberRow">
            <div class="memberRow-main">
                <span style="font-weight:600;">{{ $notice->title }}</span>
                @unless($notice->active)<span class="label label--gray" style="margin-left:6px;">inactive</span>@endunless
                <div style="color:var(--text-tertiary);font-size:12.5px;">{{ \Illuminate\Support\Str::limit(strip_tags($notice->message), 80) }}</div>
            </div>
            <a href="{{ route('admin.notices.edit', $notice) }}" class="button button--small">Edit</a>
            <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}" onsubmit="return confirm('Delete this notice?')">
                @csrf @method('DELETE')
                <button class="button button--small button--danger">Delete</button>
            </form>
        </div>
    @empty
        <div class="block-body" style="color:var(--text-secondary);">No notices.</div>
    @endforelse
</div>
@endsection
