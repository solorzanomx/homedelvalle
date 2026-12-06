@props([
    'title' => null,
    'description' => null,
    'canonical' => null,
    'ogImage' => null,
    'ogType' => 'website',
])

@php
    $siteName = $siteSettings?->site_name ?? 'Home del Valle';
    // Evita duplicar el sufijo si el title ya termina con el nombre del sitio
    if ($title) {
        $fullTitle = str_ends_with(trim($title), $siteName) ? trim($title) : "$title | $siteName";
    } else {
        $fullTitle = $siteName;
    }
    $metaDescription = $description ?? $siteSettings?->site_tagline ?? '';
    // 2026-12-06: toda página pública lleva canonical (7 landings de captación no tenían): la URL limpia, sin
    // filtros ni utm; solo conserva ?page= de los listados paginados.
    $canonical = $canonical ?: (url()->current() . (request()->filled('page') && (int) request('page') > 1 ? '?page=' . (int) request('page') : ''));
@endphp

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
@if($canonical)
<link rel="canonical" href="{{ $canonical }}">
@endif

{{-- Open Graph --}}
<meta property="og:title" content="{{ $fullTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:url" content="{{ $canonical ?? request()->url() }}">
<meta property="og:site_name" content="{{ $siteName }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
@endif

{{-- Twitter Card --}}
<meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $fullTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
@if($ogImage)
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
