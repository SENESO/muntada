@extends('layouts.admin')
@section('title', 'Nodes')
@section('admin')
<div class="pageHeader">
    <h1>Nodes</h1>
    <div class="pageHeader-actions">
        <a href="{{ route('admin.nodes.create', ['type' => 'category']) }}" class="button button--small">+ Category</a>
        <a href="{{ route('admin.nodes.create', ['type' => 'forum']) }}" class="button button--small button--primary">+ Forum</a>
        <a href="{{ route('admin.nodes.create', ['type' => 'link']) }}" class="button button--small">+ Link</a>
    </div>
</div>
<div class="block">
    @foreach($tree as $entry)
        @include('admin.nodes._row', ['entry' => $entry, 'indent' => 0])
    @endforeach
</div>
@endsection
