<div class="memberRow" style="padding-left:{{ 18 + $indent * 28 }}px;">
    <div class="memberRow-main">
        <a href="{{ route('admin.nodes.edit', $entry['node']) }}" style="font-weight:600;color:var(--text);">{{ $entry['node']->title }}</a>
        <span class="label label--gray" style="margin-left:6px;">{{ $entry['node']->node_type }}</span>
        @if($entry['node']->private_node)<span class="label label--red">private</span>@endif
        <div style="color:var(--text-tertiary);font-size:12px;">order {{ $entry['node']->display_order }} · {{ $entry['node']->thread_count }} threads · {{ $entry['node']->message_count }} messages</div>
    </div>
    <a href="{{ route('admin.permissions.node', $entry['node']) }}" class="button button--small">Permissions</a>
    <form method="POST" action="{{ route('admin.nodes.destroy', $entry['node']) }}" onsubmit="return confirm('Delete this node and everything in it?')">
        @csrf @method('DELETE')
        <button class="button button--small button--danger">Delete</button>
    </form>
</div>
@foreach($entry['children'] as $child)
    @include('admin.nodes._row', ['entry' => $child, 'indent' => $indent + 1])
@endforeach
