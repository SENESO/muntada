@extends('layouts.admin')
@section('title', 'User permissions · '.$member->username)
@section('admin')
<div class="pageHeader"><h1>Permissions · {{ $member->username }}</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('admin.permissions.user', $member) }}">
        @csrf
        @foreach($definitions as $section)
            <h3 style="font-size:13px;text-transform:uppercase;letter-spacing:0.04em;color:var(--text-secondary);margin:14px 0 8px;">{{ $section['label'] }}</h3>
            @foreach($section['permissions'] as $permissionId => $definition)
                @php $entry = $entries[$permissionId] ?? null; $value = $entry?->permission_value ?? 'unset'; @endphp
                <div style="display:flex;justify-content:space-between;align-items:center;padding:5px 0;border-bottom:1px solid var(--separator);font-size:13.5px;">
                    <span>{{ $definition['label'] }}</span>
                    @if($definition['type'] === 'int')
                        <input type="number" name="permissions[{{ $permissionId }}]" value="{{ $entry?->permission_value === 'use_int' ? $entry->int_value : '' }}" placeholder="default ({{ $definition['default'] }})" style="width:130px;" min="0">
                    @else
                        <select name="permissions[{{ $permissionId }}]" style="width:130px;">
                            <option value="unset" @selected($value === 'unset')>Default ({{ $definition['default'] ? 'allow' : 'deny' }})</option>
                            <option value="allow" @selected($value === 'allow')>Allow</option>
                            <option value="deny" @selected($value === 'deny')>Deny</option>
                            <option value="never" @selected($value === 'never')>Never</option>
                        </select>
                    @endif
                </div>
            @endforeach
        @endforeach
        <div style="margin-top:12px;"><button class="button button--primary">Save permissions</button></div>
    </form>
</div></div>
@endsection
