@extends('layouts.app-sidebar')
@section('title', 'Campaña: ' . $campaign->name)

@section('content')
@php
    $topics = collect($campaign->topics ?? []);
    $drafts = $posts->where('status', 'draft')->where('ai_generation_status', 'done');
@endphp

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $campaign->name }}</div>
            <div class="ui-franja-sub"><span class="badge {{ ['active'=>'badge-green','draft'=>'badge-yellow','paused'=>'','done'=>'badge-blue'][$campaign->status] ?? '' }}">{{ ['active'=>'Activa','draft'=>'Borrador','paused'=>'Pausada','done'=>'Terminada'][$campaign->status] ?? $campaign->status }}</span>
            · {{ \App\Models\BlogCampaign::CADENCIAS[$campaign->posts_per_week] ?? $campaign->posts_per_week.'/semana' }} desde las {{ $campaign->publish_hour }}
            · {{ $topics->where('status','pending')->count() }} temas pendientes · colchón {{ $campaign->buffer }}</div>
        </div>
        <div class="ui-acciones-franja"><div style="display:flex;gap:0.5rem;flex-wrap:wrap">
        <a href="{{ route('admin.blog-campaigns.index') }}" class="btn btn-outline">← Campañas</a>
        @if($campaign->status === 'draft')
        <form method="POST" action="{{ route('admin.blog-campaigns.activate', $campaign) }}">@csrf<button class="btn btn-primary">▶ Activar campaña</button></form>
        @else
        <form method="POST" action="{{ route('admin.blog-campaigns.pause', $campaign) }}">@csrf<button class="btn btn-outline">{{ $campaign->status === 'paused' ? '▶ Reanudar' : '⏸ Pausar' }}</button></form>
        @endif
        @if(!$campaign->produce_requested_at)
        <form method="POST" action="{{ route('admin.blog-campaigns.produce', $campaign) }}">@csrf<button class="btn btn-outline">⚡ Producir siguiente</button></form>
        @endif
    </div></div>
    </div>
</div>

@if(session('success'))<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;color:#065f46;font-size:0.85rem">{{ session('success') }}</div>@endif
@if(session('error'))<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:0.85rem">{{ session('error') }}</div>@endif

{{-- Órdenes en curso: el worker por cron las ejecuta; la página se recarga sola --}}
@if($campaign->map_requested_at || $campaign->produce_requested_at)
<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;color:#1e40af;font-size:0.85rem;display:flex;align-items:center;gap:0.6rem">
    <span style="display:inline-block;width:14px;height:14px;border:2px solid #1e40af;border-top-color:transparent;border-radius:50%;animation:hdv-spin 0.8s linear infinite"></span>
    <span>
        @if($campaign->map_requested_at)🗺 Generando el mapa de temas (~2-3 min)… @endif
        @if($campaign->produce_requested_at)⚡ Produciendo el siguiente borrador (~3-5 min, texto + imágenes)… @endif
        La página se recarga sola; también te llegará una notificación 🔔.
    </span>
</div>
<script>setTimeout(function () { window.location.reload(); }, 30000);</script>
@endif

{{-- ═══ BLOQUES (2026-12-07): cuántos borradores prepara de golpe y quién pone las imágenes ═══ --}}
<div class="card" style="margin-bottom:1rem">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.blog-campaigns.ajustes', $campaign) }}" style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap">
            @csrf
            <div class="form-group" style="margin:0">
                <label class="form-label">Publicar</label>
                <select name="posts_per_week" class="form-select">
                    @foreach(\App\Models\BlogCampaign::CADENCIAS as $n => $txt)<option value="{{ $n }}" @selected((int) $campaign->posts_per_week === $n)>{{ $txt }}</option>@endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Borradores por bloque</label>
                <select name="buffer" class="form-select">
                    @foreach([1, 3, 5, 10] as $n)<option value="{{ $n }}" @selected((int) $campaign->buffer === $n)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Imágenes</label>
                <select name="imagenes_auto" class="form-select">
                    <option value="0" @selected(! $campaign->imagenes_auto)>Las subo yo</option>
                    <option value="1" @selected($campaign->imagenes_auto)>Automáticas (API de imágenes)</option>
                </select>
            </div>
            <button class="btn btn-outline">Guardar</button>
            <p style="font-size:0.78rem;color:var(--text-muted);margin:0;flex-basis:100%">Prepara borradores hasta tener el bloque completo (uno cada ~15 min). Al llenarse te llega un aviso: Claude revisa el bloque entero y tú solo subes las imágenes y apruebas.</p>
        </form>
    </div>
</div>

{{-- ═══ COLA DE REVISIÓN — borradores esperando tu OK ═══ --}}
@if($drafts->count())
<div class="card" style="border-left:4px solid #f59e0b">
    @php $revisados = $drafts->whereNotNull('revisado_at')->count(); @endphp
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem">
        <h3>📝 Esperan tu OK ({{ $drafts->count() }})</h3>
        @if($revisados)
        <form method="POST" action="{{ route('admin.blog-campaigns.aprobar-revisados', $campaign) }}" onsubmit="return confirm('Se programan los {{ $revisados }} revisados, cada uno en la fecha que muestra. ¿Seguimos?');">@csrf
            <button class="btn btn-primary" style="font-size:0.8rem">✓ Aprobar los {{ $revisados }} revisados</button>
        </form>
        @endif
    </div>
    <div class="card-body" style="padding:0">
        @foreach($drafts as $post)
        <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;gap:1rem;align-items:center;flex-wrap:wrap">
            <div style="flex:1;min-width:260px">
                <p style="font-weight:700;margin:0">{{ $post->title }}</p>
                <p style="font-size:0.8rem;color:var(--text-muted);margin:0.25rem 0 0">
                    {{ $post->category?->name ?? 'sin categoría' }} · {{ $post->reading_time }} min · SEO {{ $post->seo_score }}/100
                    @php
                        $nImg = ($post->featured_image ? 1 : 0) + substr_count($post->body ?? '', '<figure');
                    @endphp
                    · imágenes {{ min(4, $nImg) }}/4
                    · @if($post->revisado_at)<span style="color:#059669;font-weight:700">✓ revisado</span>@else<span style="color:#b45309;font-weight:700">falta revisión</span>@endif
                </p>
                {{-- Revisor automático (2026-12-09): lo que arregló solo y lo que necesita ojo humano --}}
                @php $ra = $post->revision_auto ?? null; @endphp
                @if($ra && (count($ra['avisos'] ?? []) || count($ra['arreglos'] ?? [])))
                    <details style="margin-top:.35rem;font-size:0.78rem" @if(count($ra['avisos'] ?? []) && ! $post->revisado_at) open @endif>
                        <summary style="cursor:pointer">
                            @if(count($ra['avisos'] ?? []))<span style="color:#b45309;font-weight:700">⚠ {{ count($ra['avisos']) }} por revisar</span>@else<span style="color:#059669">sin avisos</span>@endif
                            @if(count($ra['arreglos'] ?? [])) · <span style="color:var(--text-muted)">✓ {{ count($ra['arreglos']) }} arreglos automáticos</span>@endif
                        </summary>
                        <ul style="margin:.3rem 0 0 1.1rem;padding:0">
                            @foreach($ra['avisos'] ?? [] as $a)<li style="color:#92400e">{{ $a }}</li>@endforeach
                            @foreach($ra['arreglos'] ?? [] as $a)<li style="color:var(--text-muted)">✓ {{ $a }}</li>@endforeach
                        </ul>
                    </details>
                @endif
                <form method="POST" action="{{ route('admin.blog-campaigns.fecha', [$campaign, $post]) }}" style="display:flex;gap:.4rem;align-items:center;margin-top:.4rem;font-size:0.8rem">@csrf
                    <span>📅 Sale:</span>
                    @if($post->publicar_el)<strong>{{ $post->publicar_el->locale('es')->isoFormat('ddd D MMM, HH:mm') }}</strong>@else<span style="color:var(--text-muted)">la siguiente libre al aprobar</span>@endif
                    <input type="datetime-local" name="publicar_el" value="{{ $post->publicar_el?->format('Y-m-d\TH:i') }}" style="font-size:0.75rem;padding:.15rem .3rem">
                    <button class="btn btn-outline" style="padding:0.15rem 0.5rem;font-size:0.72rem" title="Vacío = la siguiente fecha libre">Guardar</button>
                </form>
            </div>
            <div style="display:flex;gap:0.4rem;flex-wrap:wrap">
                <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-outline" style="padding:0.35rem 0.8rem;font-size:0.8rem" target="_blank">👁 Revisar</a>
                <a href="{{ route('admin.blog.images', $post) }}" class="btn btn-outline" style="padding:0.35rem 0.8rem;font-size:0.8rem" target="_blank">🖼 Imágenes</a>
                <form method="POST" action="{{ route('admin.blog-campaigns.revisado', [$campaign, $post]) }}">@csrf
                    <button class="btn btn-outline" style="padding:0.35rem 0.8rem;font-size:0.8rem" title="Revisión completa hecha: texto, CTAs, SEO, año, categoría">{{ $post->revisado_at ? '↺ Quitar revisado' : '✓ Marcar revisado' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.blog-campaigns.approve-post', [$campaign, $post]) }}">@csrf
                    <button class="btn btn-primary" style="padding:0.35rem 0.8rem;font-size:0.8rem">✓ Aprobar y programar</button>
                </form>
                <form method="POST" action="{{ route('admin.blog-campaigns.discard-post', [$campaign, $post]) }}" onsubmit="const m=prompt('¿Por qué se descarta? (la IA aprende de esto)');if(m===null)return false;this.motivo.value=m">@csrf
                    <input type="hidden" name="motivo">
                    <button class="btn btn-outline" style="padding:0.35rem 0.8rem;font-size:0.8rem;color:#dc2626;border-color:#fca5a5">✕ Descartar</button>
                </form>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- ═══ CALENDARIO — programados y publicados ═══ --}}
@php $programados = $posts->whereIn('status', ['scheduled', 'published']); @endphp
@if($programados->count())
<div class="card">
    <div class="card-header"><h3>📅 Calendario ({{ $programados->count() }})</h3></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Fecha</th><th>Post</th><th>Estado</th><th>Vistas</th><th>Leads</th><th></th></tr></thead>
            <tbody>
                @foreach($programados->sortBy('published_at') as $post)
                <tr>
                    <td style="white-space:nowrap">{{ $post->published_at?->format('d/m H:i') ?? '—' }}</td>
                    <td>{{ $post->title }}</td>
                    <td><span class="badge {{ $post->status === 'published' ? 'badge-green' : 'badge-yellow' }}">{{ $post->status === 'published' ? 'Publicado' : 'Programado' }}</span></td>
                    <td>{{ number_format($post->views_count ?? 0) }}</td>
                    <td style="font-weight:700;color:{{ ($leadsPorPost[$post->id] ?? 0) > 0 ? '#059669' : 'var(--text-muted)' }}">{{ $leadsPorPost[$post->id] ?? 0 }}</td>
                    <td>
                        @if($post->status === 'published')
                        <a href="{{ url('/blog/' . $post->slug) }}" target="_blank" class="btn btn-outline" style="padding:0.25rem 0.6rem;font-size:0.75rem">Ver ↗</a>
                        @else
                        <a href="{{ route('admin.posts.edit', $post) }}" class="btn btn-outline" style="padding:0.25rem 0.6rem;font-size:0.75rem">Editar</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- ═══ MAPA DE TEMAS ═══ --}}
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem">
        <h3>🗺 Mapa de temas ({{ $topics->count() }})</h3>
        @if(!$campaign->map_requested_at)
        <form method="POST" action="{{ route('admin.blog-campaigns.generate-map', $campaign) }}">@csrf
            <input type="hidden" name="count" value="{{ session('generate_map_count', 30) }}">
            <button class="btn btn-outline" style="font-size:0.8rem">
                {{ $topics->count() ? '➕ Generar más temas' : '🤖 Generar mapa de temas' }}
            </button>
        </form>
        @endif
    </div>
    <details style="padding:0.6rem 1.25rem;border-bottom:1px solid var(--border)">
        <summary style="cursor:pointer;font-size:0.82rem;font-weight:600">✍ Agregar temas a mano (se producen primero)</summary>
        <form method="POST" action="{{ route('admin.blog-campaigns.add-topics', $campaign) }}" style="margin-top:0.6rem">@csrf
            <textarea name="temas" rows="5" class="form-control" style="width:100%;font-size:0.8rem" placeholder="Un tema por línea: Título | búsqueda objetivo | enfoque (para quién, qué CTA, qué evitar)&#10;¿Cuánto tarda un juicio intestamentario en la CDMX? | cuánto tarda un juicio intestamentario | herederos con un inmueble en CDMX; cerrar con la calculadora de sucesión"></textarea>
            <button class="btn btn-outline" style="font-size:0.8rem;margin-top:0.4rem">Agregar al mapa</button>
        </form>
    </details>
    <div class="card-body" style="padding:0">
        @forelse($topics as $i => $topic)
        <div style="padding:0.8rem 1.25rem;border-bottom:1px solid var(--border);display:flex;gap:1rem;align-items:flex-start;{{ ($topic['status'] ?? '') === 'discarded' ? 'opacity:0.45' : '' }}">
            <span style="font-size:0.7rem;font-weight:700;color:var(--text-muted);padding-top:0.2rem">{{ $i + 1 }}</span>
            <div style="flex:1;min-width:220px">
                <p style="font-weight:600;margin:0;font-size:0.9rem">{{ $topic['title'] }}</p>
                <p style="font-size:0.78rem;color:var(--text-muted);margin:0.2rem 0 0">
                    @if(! empty($topic['manual']))<strong>✍ a mano</strong> · @endif {{ $topic['categoria'] ?? '—' }} · {{ implode(', ', array_slice($topic['keywords'] ?? [], 0, 2)) }}
                    @if(($topic['status'] ?? '') === 'generated') · <strong style="color:#059669">generado</strong>
                    @elseif(($topic['status'] ?? '') === 'discarded') · descartado @endif
                </p>
            </div>
            @if(($topic['status'] ?? '') === 'pending')
            <form method="POST" action="{{ route('admin.blog-campaigns.discard-topic', $campaign) }}" onsubmit="const m=prompt('¿Por qué se descarta este tema? (opcional, la IA aprende)');if(m===null)return false;this.motivo.value=m">@csrf
                <input type="hidden" name="index" value="{{ $i }}">
                <input type="hidden" name="motivo">
                <button class="btn btn-outline" style="padding:0.25rem 0.6rem;font-size:0.75rem;color:#dc2626;border-color:#fca5a5">✕</button>
            </form>
            @endif
        </div>
        @empty
        <div style="padding:2rem;text-align:center;color:var(--text-muted)">Genera el mapa de temas para arrancar la campaña.</div>
        @endforelse
    </div>
</div>

{{-- ═══ QUÉ ESTÁ FUNCIONANDO (2026-12-09) ═══ --}}
<div class="card">
    <div class="card-header"><h3>📊 Qué está funcionando</h3></div>
    <div class="card-body">
        <p style="font-size:0.78rem;color:var(--text-muted);margin:0 0 .6rem">
            Puntos por mes de cada artículo: lead que avanzó ×50 · lead ×20 · contestó ×10 · clic de WhatsApp ×5 · clic de Google ×1 · 100 impresiones ×1 · 100 vistas ×1.
            «Generar más temas» recibe esto: ~70 % en lo que funciona, 20 % variaciones, 10 % exploración (cuando haya {{ \App\Support\BlogDesempeno::MINIMO_POSTS }}+ artículos con 3 semanas publicados).
            @unless($hayBuscador)<br><strong style="color:#b45309">Search Console aún no está conectado:</strong> por ahora solo cuenta leads, WhatsApp y vistas.@endunless
        </p>
        @if($porTipo->isNotEmpty())
        <table style="width:100%;font-size:0.8rem;border-collapse:collapse">
            <tr style="text-align:left;color:var(--text-muted)"><th>Tipo</th><th>Artículos</th><th>Leads</th><th>Avanzaron</th><th>Clics Google</th><th>Pts/mes prom.</th></tr>
            @foreach($porTipo as $t)
                <tr style="border-top:1px solid var(--border)"><td style="padding:.3rem 0">{{ $t['nombre'] }}</td><td>{{ $t['posts'] }}</td><td>{{ $t['leads'] }}</td><td>{{ $t['avanzaron'] }}</td><td>{{ $hayBuscador ? $t['clics'] : '—' }}</td><td><strong>{{ $t['puntaje'] }}</strong></td></tr>
            @endforeach
        </table>
        @if($sinLeads->isNotEmpty())
        <div style="margin-top:.8rem;padding:.6rem .8rem;border-radius:8px;background:#fef2f2;font-size:0.78rem">
            <strong style="color:#b91c1c">🚨 Tráfico sin leads (90 días)</strong> — Google sí los manda, pero nadie deja sus datos (la IA recibe esta lista como «no imitar tal cual»). Revisa que la intro prometa la herramienta (calculadora / Analiza tu predio) y que el formulario responda lo que buscaron.
            <ul style="margin:.3rem 0 0 1.1rem;padding:0">@foreach($sinLeads->take(8) as $r)<li><a href="{{ url('/blog/' . $r['post']->slug) }}" target="_blank">{{ \Illuminate\Support\Str::limit($r['post']->title, 75) }}</a> — {{ number_format($r['clics']) }} clics, 0 leads @if($r['ctr'] !== null) · CTR {{ $r['ctr'] }} % @endif</li>@endforeach</ul>
        </div>
        @endif
        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-top:.8rem;font-size:0.78rem">
            <div style="flex:1;min-width:260px"><strong>🏆 Los que dan leads</strong> <span style="color:var(--text-muted)">(lo que la IA imita)</span>
                <ol style="margin:.3rem 0 0 1.1rem;padding:0">@foreach(\App\Support\BlogDesempeno::ganadores($desempeno) as $r)<li>{{ \Illuminate\Support\Str::limit($r['post']->title, 70) }} — {{ $r['leads'] }} leads · {{ $r['puntaje'] }} pts @if($r['conversion'] !== null) · <strong>{{ $r['conversion'] }}</strong> leads por 100 clics @endif</li>@endforeach</ol>
            </div>
            @php $flojos = $desempeno->filter(fn ($r) => $r['dias'] >= 30 && $r['leads'] === 0)->sortBy('puntaje')->take(6); @endphp
            @if($flojos->isNotEmpty())
            <div style="flex:1;min-width:260px"><strong>💤 30+ días sin leads</strong>
                <ul style="margin:.3rem 0 0 1.1rem;padding:0">@foreach($flojos as $r)<li>{{ \Illuminate\Support\Str::limit($r['post']->title, 70) }}@if($r['impresiones']) — {{ number_format($r['impresiones']) }} impresiones, {{ $r['clics'] }} clics @endif</li>@endforeach</ul>
            </div>
            @endif
            @if($huecos->isNotEmpty())
            <div style="flex:1;min-width:260px"><strong>🔎 Te buscan y no tienes artículo</strong>
                <ul style="margin:.3rem 0 0 1.1rem;padding:0">@foreach($huecos as $h)<li>«{{ $h->consulta }}» — {{ number_format($h->impresiones) }} impresiones</li>@endforeach</ul>
            </div>
            @endif
        </div>
        @endif
    </div>
</div>

{{-- ═══ TÍTULOS PARA GOOGLE (2026-12-09) ═══ --}}
@if($titulos->isNotEmpty())
<div class="card">
    <div class="card-header"><h3>✏️ Títulos para Google</h3></div>
    <div class="card-body" style="font-size:0.8rem">
        <p style="color:var(--text-muted);margin:0 0 .6rem">Artículos que Google muestra mucho y casi nadie abre. La IA leyó las búsquedas reales y propone 2 títulos. Solo cambia lo que se ve en Google (nunca la dirección del artículo). Cada lunes salen nuevos.</p>
        @foreach($titulos as $t)
            <div style="border-top:1px solid var(--border);padding:.7rem 0">
                <strong>{{ $t->title }}</strong>
                @if(! empty($t->propuesta_titulos['opciones']))
                    <div style="color:var(--text-muted);margin:.2rem 0 .4rem">Hoy: «{{ $t->meta_title ?: $t->title }}» · {{ number_format($t->propuesta_titulos['impresiones'] ?? 0) }} impresiones en 90 días · CTR {{ $t->propuesta_titulos['ctr'] ?? '—' }} % · posición {{ $t->propuesta_titulos['posicion'] ?? '—' }}</div>
                    @foreach($t->propuesta_titulos['opciones'] as $i => $o)
                        <form method="POST" action="{{ route('admin.blog-campaigns.titulo', [$campaign, $t]) }}" style="display:flex;gap:.6rem;align-items:flex-start;margin:.3rem 0;padding:.5rem .6rem;border:1px solid var(--border);border-radius:8px">@csrf
                            <input type="hidden" name="opcion" value="{{ $i }}">
                            <div style="flex:1">
                                <div style="color:#1a0dab;font-size:.9rem">{{ $o['meta_title'] }} <span style="color:var(--text-muted);font-size:.7rem">({{ mb_strlen($o['meta_title']) }})</span></div>
                                <div style="color:#4d5156">{{ $o['meta_description'] }} <span style="font-size:.7rem">({{ mb_strlen($o['meta_description']) }})</span></div>
                                @if($o['por_que'])<div style="color:var(--text-muted);font-size:.72rem;margin-top:.15rem">💡 {{ $o['por_que'] }}</div>@endif
                            </div>
                            <button class="btn btn-primary" style="padding:.3rem .7rem;font-size:.75rem;white-space:nowrap">Usar esta</button>
                        </form>
                    @endforeach
                    <form method="POST" action="{{ route('admin.blog-campaigns.titulo', [$campaign, $t]) }}">@csrf<input type="hidden" name="opcion" value="descartar"><button class="btn btn-outline" style="padding:.2rem .6rem;font-size:.72rem">Ninguna, dejar el actual</button></form>
                @elseif($t->titulo_anterior)
                    @php
                        $antes = $t->titulo_anterior['ctr'] ?? null;
                        $despues = \App\Support\BlogDesempeno::ctr($t->id, $t->titulo_aplicado_at->copy()->addDays(3));
                    @endphp
                    <div style="color:var(--text-muted);margin-top:.2rem">
                        Cambiado el {{ $t->titulo_aplicado_at->format('d/m') }}: «{{ $t->titulo_anterior['meta_title'] ?? '—' }}» → «{{ $t->meta_title }}».
                        CTR antes: <strong>{{ $antes ?? '—' }} %</strong> ·
                        después: @if($despues && $despues['impresiones'] >= 200)<strong style="color:{{ $antes !== null && $despues['ctr'] > $antes ? '#059669' : '#b45309' }}">{{ $despues['ctr'] }} %</strong> ({{ number_format($despues['impresiones']) }} impresiones)@else<span>midiendo… (necesita ~2 semanas)</span>@endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- ═══ MEMORIA EDITORIAL ═══ --}}
@if($campaign->lecciones)
<div class="card">
    <div class="card-header"><h3>🧠 Memoria editorial</h3></div>
    <div class="card-body">
        <p style="font-size:0.82rem;color:var(--text-muted);white-space:pre-line;margin:0">{{ $campaign->lecciones }}</p>
        <p style="font-size:0.72rem;color:var(--text-muted);margin-top:0.75rem">Estas lecciones se inyectan en cada generación futura. Salen de los motivos de descarte y, desde 2026-12-09, también de comparar cada borrador de la IA con su versión revisada (se agregan solas al marcarlo «✓ revisado»).</p>
    </div>
</div>
@endif
@endsection

@section('styles')
@keyframes hdv-spin { to { transform: rotate(360deg); } }
@endsection
