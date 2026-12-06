{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ $title }}</title>
        <link>{{ $link }}</link>
        <description>{{ option('boardDescription') }}</description>
        <atom:link href="{{ url()->current() }}" rel="self" type="application/rss+xml"/>
        @foreach($threads as $thread)
            <item>
                <title>{{ $thread->title }}</title>
                <link>{{ $thread->url() }}</link>
                <guid isPermaLink="true">{{ $thread->url() }}</guid>
                <pubDate>{{ $thread->created_at->toRssString() }}</pubDate>
                <author>{{ $thread->username }}</author>
                <description>{{ \Illuminate\Support\Str::limit(bbtext($thread->posts()->where('position', 0)->first()?->message ?? ''), 300) }}</description>
            </item>
        @endforeach
    </channel>
</rss>
