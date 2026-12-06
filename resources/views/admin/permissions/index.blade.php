@extends('layouts.admin')
@section('title', 'Permissions')
@section('admin')
<div class="pageHeader"><h1>Group permissions</h1></div>
@foreach($groups as $group)
    <div class="block">
        <div class="block-header">{{ $group->title }}</div>
        <div class="block-body">
            <form method="POST" action="{{ route('admin.permissions.group', $group) }}">
                @csrf
                @foreach($definitions as $section)
                    <h3 style="font-size:13px;text-transform:uppercase;letter-spacing:0.04em;color:var(--text-secondary);margin:14px 0 8px;">{{ $section['label'] }}</h3>
                    @foreach($section['permissions'] as $permissionId => $definition)
                        @php $entry = $entries[$group->id][$permissionId][0] ?? null; $value = $entry?->permission_value ?? 'unset'; @endphp
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid var(--separator);font-size:13.5px;">
                            <span>{{ $definition['label'] }}</span>
                            @if($definition['type'] === 'int')
                                <input type="number" name="permissions[{{ $permissionId }}]" value="{{ $entry?->permission_value === 'use_int' ? $entry->int_value : $definition['default'] }}" style="width:90px;" min="0">
                                <input type="hidden" name="_int_{{ $permissionId }}" value="1">
                            @else
                                <select name="permissions[{{ $permissionId }}]" style="width:110px;">
                                    <option value="unset" @selected($value === 'unset')>Default ({{ $definition['default'] ? 'allow' : 'deny' }})</option>
                                    <option value="allow" @selected($value === 'allow')>Allow</option>
                                    <option value="deny" @selected($value === 'deny')>Deny</option>
                                    <option value="never" @selected($value === 'never')>Never</option>
                                </select>
                            @endif
                        </div>
                    @endforeach
                @endforeach
                <div style="margin-top:12px;"><button class="button button--primary">Save {{ $group->title }}</button></div>
            </form>
        </div>
    </div>
@endforeach
<div class="block">
    <div class="block-header">Node permissions</div>
    @foreach($nodes as $node)
        <div class="memberRow" style="padding-left:{{ 18 + $node->depth * 24 }}px;">
            <div class="memberRow-main" style="font-weight:600;">{{ $node->title }} <span class="label label--gray">{{ $node->node_type }}</span></div>
            <a href="{{ route('admin.permissions.node', $node) }}" class="button button--small">Set permissions</a>
        </div>
    @endforeach
</div>
@endsection
