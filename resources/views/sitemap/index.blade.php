{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <sitemap>
        <loc>{{ $pagesUrl }}</loc>
        <lastmod>{{ $lastmod }}</lastmod>
    </sitemap>
@foreach ($jobSitemaps as $url)
    <sitemap>
        <loc>{{ $url }}</loc>
        <lastmod>{{ $lastmod }}</lastmod>
    </sitemap>
@endforeach
</sitemapindex>
