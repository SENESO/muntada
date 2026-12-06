@extends('layouts.admin')
@section('title', 'Warning definitions')
@section('admin')
<div class="pageHeader">
    <h1>Warning definitions</h1>
    <a href="{{ route('admin.warning-definitions.create') }}" class="button button--small button--primary">+ New definition</a>
</div>
<div class="block">
    <table class="table">
        <thead><tr><th>Title</th><th>Points</th><th>Expiry (days)</th><th>Enabled</th><th></th></tr></thead>
        <tbody>
            @foreach($definitions as $definition)
                <tr>
                    <td>{{ $definition->title }}</td>
                    <td>{{ $definition->points_default }}</td>
                    <td>{{ $definition->expiry_days ?: 'Never' }}</td>
                    <td>{{ $definition->is_enabled ? 'Yes' : 'No' }}</td>
                    <td><a href="{{ route('admin.warning-definitions.edit', $definition) }}" class="button button--small">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
