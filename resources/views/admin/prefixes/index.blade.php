@extends('layouts.admin')
@section('title', 'Thread prefixes')
@section('admin')
<div class="pageHeader">
    <h1>Thread prefixes</h1>
    <a href="{{ route('admin.prefixes.create') }}" class="button button--small button--primary">+ New prefix</a>
</div>
<div class="block">
    <table class="table">
        <thead><tr><th>Preview</th><th>CSS class</th><th>Order</th><th></th></tr></thead>
        <tbody>
            @foreach($prefixes as $prefix)
                <tr>
                    <td><span class="label {{ $prefix->css_class }}">{{ $prefix->title }}</span></td>
                    <td><code>{{ $prefix->css_class }}</code></td>
                    <td>{{ $prefix->display_order }}</td>
                    <td><a href="{{ route('admin.prefixes.edit', $prefix) }}" class="button button--small">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
