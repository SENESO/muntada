@extends('layouts.app')
@section('title', 'Moderator log')
@section('content')
<div class="pageHeader"><h1>Moderator log</h1></div>
<div class="block">
    <table class="table">
        <thead><tr><th>When</th><th>Moderator</th><th>Action</th><th>Details</th></tr></thead>
        <tbody>
            @foreach($entries as $entry)
                <tr>
                    <td style="white-space:nowrap;">{{ $entry->created_at->diffForHumans() }}</td>
                    <td>{{ $entry->username }}</td>
                    <td><span class="label label--gray">{{ $entry->action }}</span></td>
                    <td>{{ $entry->description }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
{{ $entries->links('partials.pagination') }}
@endsection
