@extends('layouts.admin')
@section('title', 'Trophies')
@section('admin')
<div class="pageHeader">
    <h1>Trophies</h1>
    <form method="POST" action="{{ route('admin.trophies.run') }}">@csrf<button class="button button--small">Run awards now</button></form>
</div>
<div class="block">
    <div class="block-header">New trophy</div>
    <div class="block-body">
        <form method="POST" action="{{ route('admin.trophies.store') }}" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:14px;align-items:end;">
            @csrf
            <label style="display:grid;gap:6px;font-size:13px;">Title<input name="title" required placeholder="First hundred posts" style="width:100%;"></label>
            <label style="display:grid;gap:6px;font-size:13px;">Points<input type="number" name="points" value="10" min="0" style="width:100%;"></label>
            <label style="display:grid;gap:6px;font-size:13px;">Min posts<input type="number" name="min_messages" value="100" min="0" style="width:100%;"></label>
            <label style="display:grid;gap:6px;font-size:13px;">Min reactions<input type="number" name="min_reaction_score" value="0" min="0" style="width:100%;"></label>
            <button class="button button--primary">Add</button>
        </form>
    </div>
</div>
<div class="block">
    <table class="table">
        <thead><tr><th>Trophy</th><th>Points</th><th>Min posts</th><th>Min reactions</th><th>Awarded</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @forelse($trophies as $trophy)
                <tr>
                    <td>{{ $trophy->title }}</td>
                    <td>{{ $trophy->points }}</td>
                    <td>{{ $trophy->min_messages }}</td>
                    <td>{{ $trophy->min_reaction_score }}</td>
                    <td>{{ $trophy->awards_count }}</td>
                    <td>{{ $trophy->is_enabled ? 'Enabled' : 'Disabled' }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.trophies.destroy', $trophy) }}" onsubmit="return confirm('Delete this trophy?')">
                            @csrf @method('DELETE')
                            <button class="button button--small">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="color:var(--textMuted)">No trophies yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
