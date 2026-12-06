@extends('layouts.admin')
@section('title', 'Statistics')
@section('admin')
<div class="pageHeader"><h1>Statistics · last 30 days</h1></div>
@php
    $metrics = ['threads' => 'New threads', 'posts' => 'New posts', 'users' => 'Registrations', 'reactions' => 'Reactions'];
    $max = 1;
    foreach ($series as $counters) { foreach ($metrics as $k => $label) { $max = max($max, $counters[$k] ?? 0); } }
@endphp
<div class="block"><div class="block-body">
    @foreach($metrics as $key => $label)
        <div style="margin-bottom:18px;">
            <div style="font-size:13px;font-weight:600;margin-bottom:6px;">{{ $label }} <span style="color:var(--text-tertiary);font-weight:400;">(total {{ array_sum(array_column($series, $key)) }})</span></div>
            <div style="display:flex;align-items:flex-end;gap:2px;height:70px;">
                @foreach($series as $date => $counters)
                    @php $v = $counters[$key] ?? 0; @endphp
                    <div title="{{ $date }}: {{ $v }}" style="flex:1;background:var(--accent);opacity:{{ $v ? 0.35 + 0.65 * $v / $max : 0.08 }};height:{{ max(2, round(66 * $v / $max)) }}px;border-radius:2px;"></div>
                @endforeach
            </div>
        </div>
    @endforeach
    <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-tertiary);"><span>{{ array_key_first($series) }}</span><span>{{ array_key_last($series) }}</span></div>
</div></div>
@endsection
