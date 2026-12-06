@extends('layouts.admin')
@section('title', 'Edit '.$page->title)
@section('admin')
<div class="pageHeader">
    <h1>{{ $page->title }}</h1>
    <a href="{{ route('help.show', $page->slug) }}" class="button button--small" target="_blank" rel="noopener">View page</a>
</div>
<form method="POST" action="{{ route('admin.pages.update', $page) }}">
    @csrf
    @method('PUT')
    <div class="block">
        <div class="block-body">
            <div class="formRow">
                <label for="page-title">Title</label>
                <input id="page-title" name="title" value="{{ old('title', $page->title) }}" required maxlength="150">
                @error('title')<span class="formError">{{ $message }}</span>@enderror
            </div>
            <div class="formRow">
                <label for="page-section">Section</label>
                <select id="page-section" name="section">
                    <option value="help" @selected(old('section', $page->section) === 'help')>Guide</option>
                    <option value="legal" @selected(old('section', $page->section) === 'legal')>Policy</option>
                </select>
            </div>
            <div class="formRow">
                <label for="page-position">Order</label>
                <input id="page-position" type="number" name="position" value="{{ old('position', $page->position) }}" min="0" max="999" style="width:100px">
            </div>
            <div class="formRow">
                <label for="page-in-index">Listed in the help index</label>
                <label style="font-weight:400;"><input type="checkbox" id="page-in-index" name="in_help_index" value="1" @checked(old('in_help_index', $page->in_help_index))> Show this page on the help index</label>
            </div>
            <div class="formRow">
                <label for="page-body">Text</label>
                <textarea id="page-body" name="body" rows="26" class="adminCode" spellcheck="true">{{ old('body', $page->body) }}</textarea>
                @error('body')<span class="formError">{{ $message }}</span>@enderror
            </div>
            <p class="adminNote">Markup: [h]Heading[/h], [b]bold[/b], [i]italic[/i], [url=https://example.com]link[/url], [list][*]item[/list]. The address of this page is <code>/help/{{ $page->slug }}</code> and it does not change.</p>
        </div>
    </div>
    <div class="block"><div class="block-body"><button class="button button--primary">Save page</button></div></div>
</form>
@endsection
