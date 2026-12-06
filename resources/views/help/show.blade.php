@extends('layouts.app')
@section('title', $page->title)
@section('content')
@include('partials.breadcrumbs', ['crumbs' => [['title' => 'Help', 'url' => route('help.index')], ['title' => $page->title, 'url' => '#']]])

<div class="pageHeader">
    <div>
        <h1>{{ $page->title }}</h1>
        <p class="pageHeader-meta">Last updated {{ $page->updated_at?->format('j F Y') }}</p>
    </div>
</div>

<div class="block">
    <div class="block-body pageBody">
        {!! $page->html() !!}
    </div>
</div>

@if($related->isNotEmpty())
    <div class="block">
        <div class="block-header">{{ $page->section === 'legal' ? 'Other policies' : 'Related guides' }}</div>
        <div class="helpList">
            @foreach($related as $other)
                <a class="helpList-item" href="{{ $other->url() }}">
                    <span class="helpList-title">{{ $other->title }}</span>
                    <span class="helpList-excerpt">{{ $other->excerpt(120) }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endif

<p class="helpFoot"><a href="{{ route('help.index') }}">All help pages</a> · <a href="{{ route('contact.show') }}">Contact us</a></p>
@endsection
