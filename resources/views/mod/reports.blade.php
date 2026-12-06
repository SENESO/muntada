@extends('layouts.app')
@section('title', 'Report center')
@section('content')
<div class="pageHeader">
    <h1>Report center</h1>
    <a href="{{ route('mod.approval') }}" class="button button--small"><x-icon name="folder" /> Approval queue</a>
</div>
<div class="block">
    <div class="block-header">Open reports</div>
    @forelse($open as $report)
        <div class="memberRow">
            <div class="memberRow-main">
                <a href="{{ route('mod.reports.show', $report) }}" style="font-weight:600;color:var(--text);">
                    {{ class_basename($report->content_type) }} #{{ $report->content_id }} reported by {{ $report->comments->first()?->username ?? $report->content_username }}
                </a>
                <div style="color:var(--text-secondary);font-size:12.5px;">{{ $report->comment_count }} comment{{ $report->comment_count === 1 ? '' : 's' }} · updated {{ $report->last_update_at?->diffForHumans() }}</div>
            </div>
            <span class="label {{ $report->report_state === 'assigned' ? 'label--blue' : 'label--orange' }}">{{ ucfirst($report->report_state) }}</span>
        </div>
    @empty
        <div class="emptyState"><x-icon name="check" /> Nothing to review. Nice work.</div>
    @endforelse
</div>
@if($closed->isNotEmpty())
    <div class="block">
        <div class="block-header">Recently closed</div>
        @foreach($closed as $report)
            <div class="memberRow">
                <div class="memberRow-main">
                    <a href="{{ route('mod.reports.show', $report) }}" style="color:var(--text);">{{ class_basename($report->content_type) }} #{{ $report->content_id }}</a>
                </div>
                <span class="label label--gray">{{ ucfirst($report->report_state) }}</span>
            </div>
        @endforeach
    </div>
@endif
@endsection
