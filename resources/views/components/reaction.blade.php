@props(['reaction', 'size' => 18, 'class' => ''])
@php $file = $reaction->asset(); @endphp
@if($file)
    <img src="{{ asset('assets/reactions/'.$file) }}" alt="" class="reactionArt {{ $class }}"
         width="{{ $size }}" height="{{ $size }}" style="width:{{ $size }}px;height:{{ $size }}px;" decoding="async">
@else
    <span class="reactionEmoji">{{ $reaction->emoji }}</span>
@endif
