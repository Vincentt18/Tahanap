{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach (['home', 'listings.search', 'privacy', 'terms', 'contact'] as $routeName)
    <url><loc>{{ route($routeName) }}</loc></url>
@endforeach
@foreach ($listings as $listing)
    <url><loc>{{ route('listings.show', $listing->slug) }}</loc><lastmod>{{ $listing->updated_at->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
