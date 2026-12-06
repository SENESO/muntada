@extends('layouts.admin')
@section('title', 'Reactions')
@section('admin')
<div class="pageHeader">
    <h1>Reactions</h1>
    <a href="{{ route('admin.reactions.create') }}" class="button button--small button--primary">+ New reaction</a>
</div>
<div class="block">
    <table class="table">
        <thead><tr><th>Reaction</th><th>Title</th><th>Score</th><th>Order</th><th>Active</th><th></th></tr></thead>
        <tbody>
            @foreach($reactions as $reaction)
                <tr>
                    <td><span style="font-size:20px;color:{{ $reaction->color }};">{{ $reaction->emoji }}</span></td>
                    <td>{{ $reaction->title }}</td>
                    <td>{{ $reaction->score > 0 ? '+' : '' }}{{ $reaction->score }}</td>
                    <td>{{ $reaction->display_order }}</td>
                    <td>{{ $reaction->active ? 'Yes' : 'No' }}</td>
                    <td><a href="{{ route('admin.reactions.edit', $reaction) }}" class="button button--small">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
