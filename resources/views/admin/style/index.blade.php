@extends('layouts.admin')
@section('title', 'Style properties')
@section('admin')
<div class="pageHeader"><h1>Style properties</h1></div>
<div class="block"><div class="block-body">
    <form method="POST" action="{{ route('admin.style.update') }}">
        @csrf
        <div class="formRow"><label>Accent colour</label><input type="color" name="accentColor" value="{{ $accent }}" style="width:64px;height:36px;padding:2px;"></div>
        <div class="formRow"><label>Content width</label><input type="number" name="styleContentWidth" value="{{ $width }}" min="720" max="1600" style="width:120px;"> px</div>
        <div class="formRow"><label>Corner radius</label><input type="number" name="styleCornerRadius" value="{{ $radius }}" min="0" max="32" style="width:120px;"> px</div>
        <div class="formRow"><label>Heading weight</label><input type="number" name="styleHeadingWeight" value="{{ $headingWeight }}" min="400" max="800" step="100" style="width:120px;"></div>
        <div class="formRow"><label>Default theme</label>
            <select name="defaultTheme" style="width:140px;">
                @foreach(['system', 'light', 'dark'] as $option)
                    <option value="{{ $option }}" @selected($theme === $option)>{{ ucfirst($option) }}</option>
                @endforeach
            </select>
        </div>
        <button class="button button--primary">Save style</button>
    </form>
</div></div>

<div class="block">
    <div class="block-header">Preview</div>
    <div class="block-body">
        <div style="background:var(--bg);padding:20px;border-radius:var(--radius);">
            <div style="max-width:min({{ $width }}px,100%);margin:0 auto;background:var(--bg-elevated);border-radius:{{ $radius }}px;padding:20px;box-shadow:var(--shadow);">
                <h3 style="margin:0 0 8px;font-weight:{{ $headingWeight }};">A thread title looks like this</h3>
                <p style="margin:0 0 14px;color:var(--text-secondary);font-size:14px;">Body copy sits on an elevated card with the corner radius above.</p>
                <span style="display:inline-block;background:{{ $accent }};color:#fff;padding:8px 16px;border-radius:980px;font-size:13.5px;">Primary button</span>
            </div>
        </div>
    </div>
</div>
@endsection
