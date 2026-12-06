@extends('layouts.admin')
@section('title', 'Node permissions · '.$node->title)
@section('admin')
<div class="pageHeader"><h1>Permissions · {{ $node->title }}</h1></div>
@foreach($groups as $group)
    <div class="block">
        <div class="block-header">{{ $group->title }}</div>
        <div class="block-body">
            <form method="POST" action="{{ route('admin.permissions.node', $node) }}">
                @csrf
                @foreach($definitions as $section)
                    @if(empty($section['node'])) @continue @endif
                    @foreach($section['permissions'] as $permissionId => $definition)
                        @php $entry = $entries[$group->id][$permissionId][0] ?? null; $value = $entry?->permission_value ?? 'inherit'; @endphp
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid var(--separator);font-size:13.5px;">
                            <span>{{ $definition['label'] }}</span>
                            @if($definition['type'] === 'int')
                                <input type="number" name="permissions[{{ $group->id }}][{{ $permissionId }}]" value="{{ $entry?->int_value ?? '' }}" placeholder="inherit" style="width:110px;" min="0">
                            @else
                                <select name="permissions[{{ $group->id }}][{{ $permissionId }}]" style="width:110px;">
                                    <option value="inherit" @selected($value === 'inherit')>Inherit</option>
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
@endsection
