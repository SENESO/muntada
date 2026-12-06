@extends('layouts.admin')
@section('title', 'Help pages')
@section('admin')
<div class="pageHeader">
    <h1>Help pages</h1>
    <a href="{{ route('admin.contact-messages.index') }}" class="button button--small">Contact messages @if($messageCount)<span class="countBadge">{{ $messageCount }}</span>@endif</a>
</div>
<p class="adminNote">These pages are what the Help link in the footer opens: the guides, the terms of service and the privacy policy. Write them in the same markup as forum posts, with [h] for a heading, [b] for bold and [list] for a list. Review the terms and the privacy policy with your own adviser before you go live; they are a starting point, not legal advice.</p>
<div class="block">
    <table class="table">
        <thead><tr><th>Title</th><th>Address</th><th>Section</th><th>Order</th><th>Listed</th><th>Updated</th><th></th></tr></thead>
        <tbody>
            @foreach($pages as $page)
                <tr>
                    <td>{{ $page->title }}</td>
                    <td><code>/help/{{ $page->slug }}</code></td>
                    <td>{{ $page->section === 'legal' ? 'Policy' : 'Guide' }}</td>
                    <td>{{ $page->position }}</td>
                    <td>{{ $page->in_help_index ? 'Yes' : 'No' }}</td>
                    <td>{{ $page->updated_at?->format('j M Y') }}</td>
                    <td><a href="{{ route('admin.pages.edit', $page) }}" class="button button--small">Edit</a></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
