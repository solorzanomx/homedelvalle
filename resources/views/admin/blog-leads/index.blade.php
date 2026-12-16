@extends('layouts.app-sidebar')
@section('title', 'Blog → Leads')

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
@php $waTot = collect($waClics)->sum('clics'); $waLeads = collect($waClics)->sum('leads'); @endphp
<x-ui.franja titulo="Blog → Leads" :sub="'Qué artículos traen gente que deja sus datos · últimos ' . $rangeDays . ' días'">
    <x-slot:derecha>
        <div style="display:flex;gap:.35rem">
            @foreach([7, 30, 90] as $r)
                <a href="{{ route('admin.blog-leads.index', ['range' => $r]) }}" class="ui-pildora" style="text-decoration:none;padding:.4rem .8rem;font-size:.78rem;color:#fff;background:{{ $rangeDays === $r ? 'var(--ui-acento)' : 'rgba(255,255,255,.1)' }}">{{ $r }} días</a>
            @endforeach
        </div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Leads del blog</div><div class="ui-num sm" style="color:#6ee7b7">{{ $totalLeads }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Artículos que dieron leads</div><div class="ui-num sm">{{ collect($byPost)->where('conversions', '>', 0)->count() }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Clics a WhatsApp</div><div class="ui-num sm" style="color:#93c5fd">{{ $waTot }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ $waLeads }} ya registrados como lead</div></div>
    </div>
</x-ui.franja>

<div class="ui-ficha">
<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><h3>Leads por post</h3></div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead><tr><th>Post</th><th>Vistas totales</th><th>Leads ({{ $rangeDays }}d)</th><th>Conversión aprox.</th></tr></thead>
            <tbody>
                @forelse($byPost as $row)
                <tr>
                    <td><a href="{{ route('blog.show', $row['slug']) }}" target="_blank">{{ $row['title'] }}</a></td>
                    <td>{{ number_format($row['views_count']) }}</td>
                    <td>{{ $row['conversions'] }}</td>
                    <td>{{ $row['rate'] !== null ? $row['rate'].'%' : '—' }}</td>
                </tr>
                @empty
                <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:2rem;">Sin leads atribuidos al blog en este rango.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p style="font-size:.72rem;color:var(--text-muted);padding:.6rem 1rem;">"Conversión aprox." compara los leads del rango contra las vistas TOTALES históricas del post — no es una tasa periodo a periodo estrictamente comparable, es una referencia rápida de qué tan bien convierte cada artículo.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><h3>Clics a WhatsApp sin formulario ({{ $rangeDays }}d)</h3></div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead><tr><th>Post</th><th>Clics a WhatsApp</th><th>Ya registrados como lead</th></tr></thead>
            <tbody>
                @forelse($waClics as $w)
                <tr><td><a href="{{ route('blog.show', $w['post']->slug) }}" target="_blank">{{ $w['post']->title }}</a></td><td>{{ $w['clics'] }}</td><td>{{ $w['leads'] }}</td></tr>
                @empty
                <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Sin clics a WhatsApp en este rango.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p style="font-size:.72rem;color:var(--text-muted);padding:.6rem 1rem;">Botones de WhatsApp del artículo (barra fija y recuadro). Cada clic lleva un código en el mensaje ("ref: p32-K7Q"); cuando te escribe, regístralo en la app → 📥 Me escribieron por WhatsApp y queda ligado aquí.</p>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><h3>Compartidos ({{ $rangeDays }}d)</h3></div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead><tr><th>Post</th><th>Compartido</th><th>WhatsApp</th><th>Facebook</th><th>Copiar liga</th><th>Celular</th><th>Leads que llegaron por un compartido</th></tr></thead>
            <tbody>
                @forelse($compartidos as $c)
                <tr><td><a href="{{ route('blog.show', $c['post']->slug) }}" target="_blank">{{ $c['post']->title }}</a></td><td><strong>{{ $c['total'] }}</strong></td>
                    <td>{{ $c['redes']['whatsapp'] ?? 0 }}</td><td>{{ $c['redes']['facebook'] ?? 0 }}</td><td>{{ $c['redes']['copiar'] ?? 0 }}</td><td>{{ $c['redes']['nativo'] ?? 0 }}</td><td>{{ $c['leads'] }}</td></tr>
                @empty
                <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Nadie ha compartido un artículo en este rango (se mide desde el 13-dic-2026).</td></tr>
                @endforelse
            </tbody>
        </table>
        <p style="font-size:.72rem;color:var(--text-muted);padding:.6rem 1rem;">Clics en los botones «Compartir» del artículo. La liga compartida lleva su marca (utm_campaign=compartido-p{id}): si quien la recibe deja sus datos, cuenta en la última columna. En GA4 llega como evento «share».</p>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
    <div class="card">
        <div class="card-header"><h3>Leads por cluster</h3></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Cluster</th><th>Leads</th></tr></thead>
                <tbody>
                    @forelse($byCluster as $row)
                    <tr><td>{{ $row['label'] }}</td><td>{{ $row['count'] }}</td></tr>
                    @empty
                    <tr><td colspan="2" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Sin datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3>Leads por variante de CTA</h3></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Variante</th><th>Leads</th></tr></thead>
                <tbody>
                    @forelse($byCtaVariant as $row)
                    <tr><td>{{ $row['variant'] }}</td><td>{{ $row['count'] }}</td></tr>
                    @empty
                    <tr><td colspan="2" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Solo los leads de los CTAs por cluster (Fase 3/4) traen variante.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
    <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
            <h3>Redirects con más tráfico</h3>
            <a href="{{ route('admin.blog-redirects.index') }}" class="btn btn-sm btn-outline">Administrar</a>
        </div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Desde</th><th>Hacia</th><th>Hits</th><th></th></tr></thead>
                <tbody>
                    @forelse($redirectHits as $r)
                    <tr>
                        <td style="font-size:.76rem;">{{ $r->from_path }}</td>
                        <td style="font-size:.76rem;">{{ (int) $r->status === 410 ? '410 · ya no existe' : $r->to_path }}</td>
                        <td>{{ $r->hits }}</td>
                        <td>@unless($r->active)<span class="badge badge-yellow">inactivo</span>@endunless</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Sin redirects todavía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3>404 más frecuentes</h3></div>
        <div class="card-body" style="padding:0;">
            <table class="data-table">
                <thead><tr><th>Slug buscado</th><th>Hits</th><th>Último</th></tr></thead>
                <tbody>
                    @forelse($notFoundHits as $h)
                    <tr>
                        <td style="font-size:.76rem;">/blog/{{ $h->slug }}</td>
                        <td>{{ $h->hits }}</td>
                        <td style="font-size:.75rem;color:var(--text-muted);">{{ $h->last_hit_at?->format('d/m/Y') }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Sin 404 registrados — buena señal.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <p style="font-size:.72rem;color:var(--text-muted);padding:.6rem 1rem;">Si uno de estos se repite mucho, créale un redirect manual en <a href="{{ route('admin.blog-redirects.index') }}">Redirects</a>.</p>
        </div>
    </div>
</div>
</div>
@endsection
