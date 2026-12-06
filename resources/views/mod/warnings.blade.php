@extends('layouts.app')
@section('title', 'Warnings · '.$member->username)
@section('content')
<div class="pageHeader"><h1>Warnings · {{ $member->username }}</h1></div>
<div class="block">
    <div class="block-header">Active points: {{ $member->warning_points }}</div>
    @forelse($warnings as $warning)
        <div class="memberRow">
            <div class="memberRow-main">
                <div style="font-weight:600;">{{ $warning->title }} <span style="color:var(--text-secondary);font-weight:400;">({{ $warning->points }} point{{ $warning->points === 1 ? '' : 's' }})</span>
                    @if($warning->is_expired)<span class="label label--gray">Expired</span>@endif
                </div>
                <div style="color:var(--text-secondary);font-size:12.5px;">
                    Issued by {{ $warning->warnedBy->username }} · {{ $warning->created_at->diffForHumans() }}
                    @if($warning->expires_at) · expires {{ $warning->expires_at->diffForHumans() }} @endif
                </div>
                @if($canSeeNotes && $warning->notes)
                    <div style="margin-top:4px;font-size:13px;">{{ $warning->notes }}</div>
                @endif
            </div>
        </div>
    @empty
        <div class="emptyState">No warnings on record.</div>
    @endforelse
</div>
@endsection
