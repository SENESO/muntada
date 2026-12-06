<nav class="breadcrumbs">
    <a href="{{ route('home') }}">Forums</a>
    @foreach($crumbs as $crumb)
        <span class="separator">›</span>
        @if($loop->last)
            <span>{{ $crumb['title'] }}</span>
        @else
            <a href="{{ $crumb['url'] }}">{{ $crumb['title'] }}</a>
        @endif
    @endforeach
</nav>
