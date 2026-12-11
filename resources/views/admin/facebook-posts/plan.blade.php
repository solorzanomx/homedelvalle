@extends('layouts.app-sidebar')
@section('title', 'Plan del mes · Redes')

@section('content')
@php
    use App\Support\RedesEditorial;
    $nombreMes = $inicio->copy()->locale('es')->isoFormat('MMMM YYYY');
    $antes = $inicio->copy()->subMonthNoOverflow()->format('Y-m');
    $despues = $inicio->copy()->addMonthNoOverflow()->format('Y-m');
    $primerDia = $inicio->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $ultimoDia = $inicio->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
    $estados = ['review' => ['Por aprobar', '#fef9c3', '#854d0e'], 'scheduled' => ['Programado', '#f5f3ff', '#6d28d9'], 'publishing' => ['Publicando', '#f5f3ff', '#6d28d9'],
        'published' => ['Publicado', '#f0fdf4', '#15803d'], 'failed' => ['Falló', '#fef2f2', '#b91c1c']];
    $etiqueta = RedesEditorial::FORMATOS + ['fb-foto' => 'Foto (piloto)', 'fb-split-dark' => 'Dividido (piloto)'];
@endphp

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1.25rem;">
    <div>
        <h2 style="margin:0;">📅 Redes: plan de {{ $nombreMes }}</h2>
        <p style="font-size:.83rem;color:var(--text-muted);margin-top:.25rem;max-width:720px;">
            Un post al día para Instagram y Facebook, con diseño editorial de la marca. Revisa el mes, corrige o quita lo que no te guste y
            pulsa <strong>Aprobar todo</strong>. Nada del plan se publica sin tu aprobación.
        </p>
    </div>
    <div style="display:flex;gap:.5rem;align-items:center;">
        <a href="{{ route('admin.facebook.plan', ['mes' => $antes]) }}" class="btn btn-outline" style="padding:.45rem .8rem;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--text);">←</a>
        <a href="{{ route('admin.facebook.plan', ['mes' => $despues]) }}" style="padding:.45rem .8rem;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--text);">→</a>
        <a href="{{ route('admin.facebook.index') }}" style="padding:.45rem .8rem;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:var(--text);font-size:.85rem;">Todos los posts</a>
    </div>
</div>

@if(session('error'))<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#b91c1c;">{{ session('error') }}</div>@endif
@if(session('success'))<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#15803d;">{{ session('success') }}</div>@endif

<div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
    <div style="font-size:.88rem;display:flex;gap:1.25rem;flex-wrap:wrap;">
        <span>Del plan: <strong>{{ $resumen['total'] }}</strong></span>
        @if($resumen['preparando'])<span style="color:#1d4ed8;">⏳ Preparando: <strong>{{ $resumen['preparando'] }}</strong> <span style="color:var(--text-muted);">(cada 5 min; recarga)</span></span>@endif
        <span style="color:#854d0e;">Por aprobar: <strong>{{ $resumen['por_aprobar'] }}</strong></span>
        <span style="color:#6d28d9;">Programados: <strong>{{ $resumen['programados'] }}</strong></span>
        <span style="color:#15803d;">Publicados: <strong>{{ $resumen['publicados'] }}</strong></span>
        @if($resumen['imagenes'])<span>🖼 Imágenes generadas: <strong>{{ $resumen['imagenes'] }}</strong></span>@endif
        @if($resumen['sin_imagen'])<span style="color:#92400e;">⚠ Sin poder generar imagen: <strong>{{ $resumen['sin_imagen'] }}</strong> (ábrelos: Copiar prompt / Subir imagen)</span>@endif
    </div>
    <div style="display:flex;gap:.5rem;">
        @if($inicio->copy()->endOfMonth()->isFuture())
        <form method="POST" action="{{ route('admin.facebook.plan.planear') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerText='Armando el mes…';">
            @csrf <input type="hidden" name="mes" value="{{ $mes }}">
            <button style="padding:.55rem 1.1rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">{{ $resumen['total'] ? 'Llenar los días libres' : 'Planear el mes' }}</button>
        </form>
        @endif
        <form method="POST" action="{{ route('admin.facebook.plan.planear') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerText='Armando la semana…';">
            @csrf <input type="hidden" name="rango" value="semana"><input type="hidden" name="mes" value="{{ $mes }}">
            <button style="padding:.55rem 1.1rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">Planear la semana</button>
        </form>
        @if($resumen['por_aprobar'])
        <form method="POST" action="{{ route('admin.facebook.plan.aprobar') }}">
            @csrf <input type="hidden" name="mes" value="{{ $mes }}">
            <button style="padding:.55rem 1.1rem;border-radius:8px;border:none;background:var(--primary);color:#fff;font-weight:700;cursor:pointer;">✓ Aprobar todo ({{ $resumen['por_aprobar'] }})</button>
        </form>
        @endif
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:.5rem;">
    @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d)
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);padding:0 .25rem;">{{ $d }}</div>
    @endforeach
    @for($dia = $primerDia->copy(); $dia->lte($ultimoDia); $dia->addDay())
        @php $delMes = $dia->month === $inicio->month; $suyos = $posts[$dia->toDateString()] ?? collect(); @endphp
        <div style="min-height:150px;background:{{ $delMes ? '#fff' : '#f8fafc' }};border:1px solid var(--border);border-radius:10px;padding:.4rem;opacity:{{ $delMes ? 1 : .5 }};">
            <div style="font-size:.75rem;font-weight:700;color:{{ $dia->isToday() ? 'var(--primary)' : 'var(--text-muted)' }};margin-bottom:.3rem;">{{ $dia->day }}
                @if($delMes && ($fe = \App\Support\FechasRedes::paraDia($dia)))<span style="font-weight:600;color:#3B82C4;"> · {{ $fe['nombre'] }}</span>@endif
            </div>
            @if($delMes)
                @foreach($suyos as $p)
                    @php $e = $estados[$p->status] ?? [$p->status, '#f1f5f9', '#475569']; $n = count($p->imagenes()); @endphp
                    <a href="{{ $p->esEditorial() ? route('admin.facebook.laminas', $p) : route('admin.facebook.show', $p) }}" style="display:block;text-decoration:none;color:inherit;margin-bottom:.35rem;">
                        <div style="position:relative;aspect-ratio:4/5;border-radius:7px;overflow:hidden;background:#F0F7FF;border:1px solid var(--border);">
                            @if($p->rendered_image_path && $p->render_status === 'done')
                                <img src="{{ asset('storage/' . $p->rendered_image_path) }}?v={{ $p->updated_at?->timestamp }}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;" loading="lazy">
                                @if($n > 1)<span style="position:absolute;top:5px;right:5px;background:rgba(12,26,46,.75);color:#fff;font-size:.65rem;font-weight:700;padding:.1rem .4rem;border-radius:999px;">1/{{ $n }}</span>@endif
                            @else
                                <div style="display:flex;align-items:center;justify-content:center;height:100%;font-size:.7rem;color:#1d4ed8;text-align:center;padding:.4rem;">{{ $p->publish_error ? '⚠ ' . \Illuminate\Support\Str::limit($p->publish_error, 60) : '⏳ Preparando…' }}</div>
                            @endif
                        </div>
                        <div style="font-size:.7rem;margin-top:.25rem;line-height:1.25;">
                            <span style="background:{{ $e[1] }};color:{{ $e[2] }};padding:.05rem .4rem;border-radius:999px;font-weight:600;">{{ $e[0] }}</span>
                            <span style="color:var(--text-muted);">{{ $p->scheduled_at->format('H:i') }}</span>
                            <div style="color:var(--text-muted);margin-top:.15rem;">{{ $etiqueta[$p->template] ?? $p->template }}</div>
                            <div style="font-weight:600;">{{ \Illuminate\Support\Str::limit($p->title, 48) }}</div>
                        </div>
                    </a>
                @endforeach
            @endif
        </div>
    @endfor
</div>

<div style="margin-top:1.25rem;font-size:.8rem;color:var(--text-muted);line-height:1.6;max-width:820px;">
    <strong>La semana:</strong> lunes y jueves carrusel educativo (de un artículo del blog) · martes y sábado una propiedad disponible en fotos ·
    miércoles mito / realidad · viernes el precio por m² de una zona (del Observatorio) · domingo lo que mejor ha funcionado.
    <strong>Fechas importantes</strong> (Reyes, predial, Día de las Madres, 19 de septiembre, Día de Muertos, Navidad…): ese día sale un post de la fecha, cálido y sin vender
    (o un recordatorio útil, como el predial); el 19 de septiembre, con respeto y sin nada comercial.
    <strong>Imágenes:</strong> al preparar cada día se generan las que falten para el tema (fechas, y carruseles cuyo artículo no trae portada o fotos); las propiedades usan solo sus fotos reales.
    Si no hay material para un formato, se usa el siguiente. En Facebook la liga va en el primer comentario (llega a más gente); en Instagram, «liga en el perfil».
</div>
@endsection
