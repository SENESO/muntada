{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    @foreach($nodes as $node)
        <url>
            <loc>{{ $node->url() }}</loc>
            <lastmod>{{ $node->last_post_at?->toDateString() }}</lastmod>
        </url>
    @endforeach
</urlset>
