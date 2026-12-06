@extends('layouts.admin')
@section('title', 'Promotions')
@section('admin')
<div class="pageHeader">
    <h1>User group promotions</h1>
    <div style="display:flex;gap:8px;">
        <form method="POST" action="{{ route('admin.promotions.run') }}">@csrf<button class="button button--small">Run now</button></form>
        <a href="{{ route('admin.promotions.create') }}" class="button button--small button--primary">+ New promotion</a>
    </div>
</div>
<div class="block">
    @if($promotions->isEmpty())
        <div class="block-body"><p style="margin:0;color:var(--textMuted)">No promotions yet. A promotion moves members into a group automatically once they meet its criteria.</p></div>
    @else
        <table class="table">
            <thead><tr><th>Title</th><th>From</th><th>To</th><th>Criteria</th><th>Moved</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach($promotions as $promotion)
                    <tr>
                        <td>{{ $promotion->title }}</td>
                        <td>{{ $promotion->fromGroup?->title ?? 'Any group' }}</td>
                        <td>{{ $promotion->toGroup?->title }}</td>
                        <td style="font-size:13px;color:var(--textMuted)">
                            @if($promotion->min_messages){{ $promotion->min_messages }} posts @endif
                            @if($promotion->min_reaction_score) · {{ $promotion->min_reaction_score }} reaction score @endif
                            @if($promotion->min_days_registered) · {{ $promotion->min_days_registered }} days registered @endif
                            @if($promotion->require_no_warnings) · no warnings @endif
                        </td>
                        <td>{{ $promotion->applied_count }}</td>
                        <td>{{ $promotion->is_enabled ? 'Enabled' : 'Disabled' }}</td>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('admin.promotions.edit', $promotion) }}" class="button button--small">Edit</a>
                            <form method="POST" action="{{ route('admin.promotions.destroy', $promotion) }}" style="display:inline" onsubmit="return confirm('Delete this promotion?')">
                                @csrf @method('DELETE')
                                <button class="button button--small">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
