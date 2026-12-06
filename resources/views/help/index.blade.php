@extends('layouts.app')
@section('title', 'Help')
@section('content')
<div class="pageHeader">
    <div>
        <h1>Help</h1>
        <p class="pageHeader-meta">How this forum works, and the rules and policies that apply to it.</p>
    </div>
</div>

<div class="block">
    <div class="block-header">Guides</div>
    <div class="helpList">
        @forelse($guides as $page)
            <a class="helpList-item" href="{{ $page->url() }}">
                <span class="helpList-title">{{ $page->title }}</span>
                <span class="helpList-excerpt">{{ $page->excerpt(150) }}</span>
            </a>
        @empty
            <div class="block-body helpList-empty">No guides have been written yet.</div>
        @endforelse
    </div>
</div>

<div class="block">
    <div class="block-header">Policies</div>
    <div class="helpList">
        @foreach($policies as $page)
            <a class="helpList-item" href="{{ $page->url() }}">
                <span class="helpList-title">{{ $page->title }}</span>
                <span class="helpList-excerpt">{{ $page->excerpt(150) }}</span>
            </a>
        @endforeach
        <a class="helpList-item" href="{{ route('contact.show') }}">
            <span class="helpList-title">Contact us</span>
            <span class="helpList-excerpt">Ask a question, report a problem or make a privacy request.</span>
        </a>
    </div>
</div>
@endsection
