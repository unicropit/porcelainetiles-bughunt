{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">
    <channel>
        <title>{{ $settings->get('site_name') }} – Blog</title>
        <link>{{ route('blog.index') }}</link>
        <atom:link href="{{ route('blog.feed') }}" rel="self" type="application/rss+xml" />
        <description>Guides on porcelain and vitrified tiles for dealers, builders and architects.</description>
        <language>en-in</language>
        @if ($posts->first())<lastBuildDate>{{ $posts->first()->updated_at?->toRssString() }}</lastBuildDate>@endif
@foreach ($posts as $post)
        <item>
            <title>{{ $post->title }}</title>
            <link>{{ $post->url() }}</link>
            <guid isPermaLink="true">{{ $post->url() }}</guid>
            @if ($post->published_at)<pubDate>{{ $post->published_at->toRssString() }}</pubDate>@endif
            <dc:creator>{{ $post->blogAuthor?->name ?? ($post->author ?: $settings->get('site_name')) }}</dc:creator>
            @if ($post->category)<category>{{ $post->category->name }}</category>@endif
            <description>{{ $post->summary(300) }}</description>
        </item>
@endforeach
    </channel>
</rss>
