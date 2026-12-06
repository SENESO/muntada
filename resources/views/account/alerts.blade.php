@extends('layouts.app')
@section('title', 'Alerts')
@section('content')
<div class="pageHeader">
    <h1>Alerts</h1>
    <form method="POST" action="{{ route('account.alerts.read-all') }}">@csrf<button class="button button--small">Mark all read</button></form>
</div>
<div class="block">
    @forelse($alerts as $alert)
        <div class="alertRow {{ $alert->read_at ? '' : 'is-unread' }}">
            @php $alertReaction = $alert->action === 'reaction' ? \App\Models\Reaction::where('title', $alert->extra['reaction'] ?? '')->first() : null; @endphp
            <div class="alertRow-text">
                <a href="{{ app(\App\Http\Controllers\AccountAlertController::class)->url($alert) }}">
                    @if($alertReaction)<span class="alertRow-reaction"><x-reaction :reaction="$alertReaction" :size="16" /></span>@endif
                    {{ app(\App\Http\Controllers\AccountAlertController::class)->describe($alert) }}
                </a>
            </div>
            <div class="alertRow-time">{{ $alert->created_at->diffForHumans() }}</div>
        </div>
    @empty
        <div class="emptyState">No alerts yet.</div>
    @endforelse
</div>
{{ $alerts->links('partials.pagination') }}
@endsection
