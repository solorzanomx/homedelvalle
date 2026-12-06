<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

    {{-- Static pages --}}
    @foreach($staticPages as $page)
    <url>
        <loc>{{ $page['url'] }}</loc>
        @isset($page['lastmod'])<lastmod>{{ $page['lastmod'] }}</lastmod>@endisset
        <changefreq>{{ $page['changefreq'] }}</changefreq>
        <priority>{{ $page['priority'] }}</priority>
    </url>
    @endforeach

    {{-- Blog posts --}}
    @foreach($posts as $post)
    <url>
        <loc>{{ url('/blog/' . $post->slug) }}</loc>
        <lastmod>{{ $post->updated_at->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

    {{-- Properties --}}
    @foreach($properties as $property)
    <url>
        <loc>{{ route('propiedades.show', ['id' => $property->id, 'slug' => $property->slug]) }}</loc>
        <lastmod>{{ $property->updated_at->toAtomString() }}</lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach

    {{-- Colonia landing pages --}}
    @foreach($colonias ?? [] as $colonia)
    <url>
        <loc>{{ url('/' . $colonia->slug) }}</loc>
        <lastmod>{{ $colonia->updated_at->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    @endforeach

    {{-- Market zones (/precios) --}}
    @foreach($marketZones ?? [] as $zone)
    <url>
        <loc>{{ url('/precios/' . $zone->slug) }}</loc>
        <lastmod>{{ $zone->updated_at->toAtomString() }}</lastmod>
        <changefreq>monthly</changefreq>
        <priority>0.85</priority>
    </url>
    @foreach($zone->publishedColonias as $colonia)
    <url>
        <loc>{{ url('/precios/' . $zone->slug . '/' . $colonia->slug) }}</loc>
        <changefreq>monthly</changefreq>
        <priority>0.7</priority>
    </url>
    @endforeach
    @endforeach

</urlset>
