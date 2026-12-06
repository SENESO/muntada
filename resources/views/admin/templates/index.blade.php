@extends('layouts.admin')
@section('title', 'Templates')
@section('admin')
<div class="pageHeader">
    <h1>Templates</h1>
    <p class="pageHeader-sub">Every template the board renders. Edit one and your version is used on every page that shows it, until you revert it.</p>
</div>

<div class="block">
    <div class="block-body" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <form method="GET" style="display:flex;gap:8px;">
            <input name="q" value="{{ $search }}" placeholder="Filter by name, e.g. thread">
            <button class="button button--small">Filter</button>
        </form>
        <span style="font-size:13px;color:var(--text-secondary)">{{ count($keys) }} of {{ $total }} templates{{ $modified->count() ? ' · '.$modified->count().' edited' : '' }}</span>
    </div>

    <div class="tableWrap">
        <table class="table">
            <thead><tr><th>Template</th><th>State</th><th>Last edited</th><th></th></tr></thead>
            <tbody>
                @forelse($keys as $key)
                    @php($edit = $modified->get($key))
                    <tr>
                        <td><a class="templateKey" href="{{ route('admin.templates.edit', $key) }}">{{ $key }}</a></td>
                        <td>
                            @if($edit)
                                <span class="badge badge--modified">Edited</span>
                            @else
                                <span style="color:var(--text-secondary);font-size:13px;">Shipped</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap;font-size:13px;color:var(--text-secondary);">
                            {{ $edit ? $edit->updated_at->format('Y-m-d H:i') : '—' }}
                            @if($edit && $edit->editor)
                                <span>· {{ $edit->editor->username }}</span>
                            @endif
                        </td>
                        <td style="text-align:right;"><a class="button button--small" href="{{ route('admin.templates.edit', $key) }}">Edit</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="color:var(--text-secondary)">No template matches “{{ $search }}”.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
