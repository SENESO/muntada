@extends('layouts.admin')
@section('title', $node->exists ? 'Edit node' : 'Create node')
@section('admin')
<div class="pageHeader"><h1>{{ $node->exists ? 'Edit node' : 'Create node' }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ $node->exists ? route('admin.nodes.update', $node) : route('admin.nodes.store') }}">
        @csrf
        @if($node->exists)@method('PUT')@endif
        <div class="formRow">
            <label>Title</label>
            <input name="title" value="{{ old('title', $node->title) }}" required>
        </div>
        <div class="formRow">
            <label>Type</label>
            <select name="node_type">
                @foreach(['category', 'forum', 'link'] as $type)
                    <option value="{{ $type }}" @selected(old('node_type', $node->node_type) === $type)>{{ ucfirst($type) }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow">
            <label>Parent</label>
            <select name="parent_id">
                <option value="">None (top level)</option>
                @foreach($parents as $parent)
                    <option value="{{ $parent->id }}" @selected(old('parent_id', $node->parent_id) == $parent->id)>{{ str_repeat('— ', $parent->depth) }}{{ $parent->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="formRow">
            <label>Description</label>
            <textarea name="description" style="min-height:70px;">{{ old('description', $node->description) }}</textarea>
        </div>
        <div class="formRow">
            <label>Link URL (link nodes only)</label>
            <input name="link_url" type="url" value="{{ old('link_url', $node->link_url) }}">
        </div>
        <div class="formRow">
            <label>Display order</label>
            <input type="number" name="display_order" value="{{ old('display_order', $node->display_order ?? 10) }}" style="width:100px;">
        </div>
        <div class="formRow">
            <label style="font-weight:400;"><input type="checkbox" name="private_node" value="1" @checked(old('private_node', $node->private_node))> Private node (only groups with an explicit allow can see it)</label>
            <label style="font-weight:400;"><input type="checkbox" name="moderate_threads" value="1" @checked(old('moderate_threads', $node->moderate_threads))> Moderate new threads</label>
            <label style="font-weight:400;"><input type="checkbox" name="moderate_posts" value="1" @checked(old('moderate_posts', $node->moderate_posts))> Moderate new replies</label>
        </div>
        <div class="formRow">
            <label>Available prefixes</label>
            @foreach($prefixes as $prefix)
                <label style="font-weight:400;display:block;"><input type="checkbox" name="prefix_ids[]" value="{{ $prefix->id }}" @checked(in_array($prefix->id, old('prefix_ids', $node->exists ? $node->prefixes->pluck('id')->all() : [])))> <span class="label {{ $prefix->css_class }}">{{ $prefix->title }}</span></label>
            @endforeach
        </div>
        <button class="button button--primary">{{ $node->exists ? 'Save changes' : 'Create node' }}</button>
    </form>
</div></div>
@endsection
