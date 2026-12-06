{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    @foreach($threads as $thread)
        <url>
            <loc>{{ $thread->url() }}</loc>
            <lastmod>{{ $thread->last_post_at?->toDateString() }}</lastmod>
        </url>
    @endforeach
</urlset>
