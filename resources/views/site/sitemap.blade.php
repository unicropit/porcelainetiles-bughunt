{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($urls as $url)
    <url>
        <loc>{{ $url['loc'] }}</loc>
@if (!empty($url['lastmod']))
        <lastmod>{{ $url['lastmod'] }}</lastmod>
@endif
        <priority>{{ $url['priority'] }}</priority>
@foreach ($url['images'] ?? [] as $image)
        <image:image><image:loc>{{ $image['url'] }}</image:loc></image:image>
@endforeach
    </url>
@endforeach
</urlset>
