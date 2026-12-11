@extends('layouts.app-sidebar')
@section('title', 'Láminas · ' . $post->title)

@section('content')
@php
    $imgs = $post->imagenes();
    $slides = (array) $post->slides;
    $campos = ['etiqueta' => 'Etiqueta', 'titulo' => 'Título', 'resalte' => 'Frase en azul', 'resto' => 'Resto de la frase', 'texto' => 'Texto', 'mito' => 'Mito', 'realidad' => 'Realidad (**negritas**)'];
    $mes = $post->scheduled_at?->format('Y-m');
@endphp

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
    <div>
        <a href="{{ route('admin.facebook.plan', ['mes' => $mes]) }}" style="font-size:.82rem;color:var(--text-muted);text-decoration:none;">← Plan de {{ $post->scheduled_at?->locale('es')->isoFormat('MMMM') }}</a>
        <h2 style="margin:.25rem 0 0;">{{ $post->title }}</h2>
        <div style="font-size:.83rem;color:var(--text-muted);margin-top:.2rem;">
            {{ \App\Support\RedesEditorial::FORMATOS[$post->template] ?? $post->template }} ·
            {{ $post->scheduled_at?->locale('es')->isoFormat('dddd D [de] MMMM, HH:mm') }} ·
            {{ ['review' => 'Por aprobar', 'scheduled' => 'Programado', 'published' => 'Publicado', 'failed' => 'Falló'][$post->status] ?? $post->status }}
        </div>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        @if($post->status === 'review' && $post->render_status === 'done')
            <form method="POST" action="{{ route('admin.facebook.aprobar', $post) }}">@csrf <button style="padding:.5rem 1rem;border-radius:8px;border:none;background:var(--primary);color:#fff;font-weight:700;cursor:pointer;">✓ Aprobar</button></form>
        @endif
        @if($post->status !== 'published')
            <form method="POST" action="{{ route('admin.facebook.rehacer', $post) }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerText='Rehaciendo… (1 min)';">@csrf <button style="padding:.5rem 1rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">↻ Rehacer con otro enfoque</button></form>
            <form method="POST" action="{{ route('admin.facebook.quitar-plan', $post) }}" onsubmit="return confirm('¿Quitar este post del plan? El día queda libre.');">@csrf <button style="padding:.5rem 1rem;border-radius:8px;border:1px solid #fca5a5;background:#fef2f2;color:#dc2626;font-weight:600;cursor:pointer;">Quitar</button></form>
        @endif
    </div>
</div>

@if(session('error'))<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#b91c1c;">{{ session('error') }}</div>@endif
@if(session('success'))<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#15803d;">{{ session('success') }}</div>@endif
@if($post->publish_error)<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#92400e;">⚠ {{ $post->publish_error }}</div>@endif

@if($post->esEditorial() && $post->status !== 'published')
@foreach($slides as $i => $s0)
@continue(! \App\Support\RedesEditorial::admiteImagen($post, $s0))
@php $promptTema = $s0['prompt_imagen'] ?? ''; @endphp
<div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem 1.25rem;margin-bottom:1rem;">
    <div style="font-weight:700;margin-bottom:.3rem;">🖼 Imagen de la lámina {{ $i + 1 }} <span style="font-weight:400;color:var(--text-muted);font-size:.82rem;">({{ ['portada' => 'portada', 'foto_texto' => 'idea con foto', 'fecha' => 'fecha'][$s0['tipo']] ?? $s0['tipo'] }})</span></div>
    <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:.6rem;">
        {{ !empty($s0['foto']) ? 'Tiene foto.' : 'Hoy no tiene foto.' }}
        Corrige la escena y genérala otra vez, o créala tú en ChatGPT o Gemini con «Copiar prompt» y súbela. Sin rostros ni texto en la imagen.
    </div>
    @if(!empty($s0['imagen_error']) && empty($s0['foto']))<div style="font-size:.8rem;color:#92400e;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.5rem .7rem;margin-bottom:.6rem;">No se pudo generar sola: {{ \Illuminate\Support\Str::limit($s0['imagen_error'], 200) }}</div>@endif
    <form method="POST" action="{{ route('admin.facebook.imagen-tema', $post) }}" onsubmit="this.querySelectorAll('button').forEach(b=>b.disabled=true);">
        @csrf <input type="hidden" name="accion" value="generar"><input type="hidden" name="i" value="{{ $i }}">
        <textarea id="prompt-tema-{{ $i }}" name="prompt" rows="2" style="width:100%;font-size:.82rem;border:1px solid var(--border);border-radius:8px;padding:.5rem;" placeholder="Escena (en inglés o español): piñata en el patio de un edificio de Del Valle al anochecer, luces cálidas…">{{ $promptTema }}</textarea>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;">
            <button style="padding:.45rem .9rem;border-radius:8px;border:none;background:var(--primary);color:#fff;font-weight:600;cursor:pointer;">✨ Generar imagen (1 min)</button>
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('prompt-tema-{{ $i }}').value + ' Vertical 4:5, photorealistic, natural light, no faces, no text.'); this.innerText='✓ Copiado';" style="padding:.45rem .9rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">Copiar prompt</button>
        </div>
    </form>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;align-items:center;">
        <form method="POST" action="{{ route('admin.facebook.imagen-tema', $post) }}" enctype="multipart/form-data" style="display:flex;gap:.4rem;align-items:center;">
            @csrf <input type="hidden" name="accion" value="subir"><input type="hidden" name="i" value="{{ $i }}">
            <input type="file" name="imagen" accept="image/*" required style="font-size:.8rem;">
            <button style="padding:.4rem .8rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">Subir imagen</button>
        </form>
        @if(!empty($s0['foto']))
        <form method="POST" action="{{ route('admin.facebook.imagen-tema', $post) }}">@csrf <input type="hidden" name="accion" value="quitar"><input type="hidden" name="i" value="{{ $i }}"><button style="padding:.4rem .8rem;border-radius:8px;border:1px solid #fca5a5;background:#fef2f2;color:#dc2626;font-weight:600;cursor:pointer;">Quitar imagen</button></form>
        @endif
    </div>
</div>
@endforeach
@endif
    <form method="POST" action="{{ route('admin.facebook.imagen-tema', $post) }}" onsubmit="this.querySelectorAll('button').forEach(b=>b.disabled=true);">
        @csrf <input type="hidden" name="accion" value="generar">
        <textarea id="prompt-tema" name="prompt" rows="3" style="width:100%;font-size:.82rem;border:1px solid var(--border);border-radius:8px;padding:.5rem;" placeholder="Escena (en inglés o español): piñata en el patio de un edificio de Del Valle al anochecer, luces cálidas…">{{ $promptTema }}</textarea>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;">
            <button style="padding:.45rem .9rem;border-radius:8px;border:none;background:var(--primary);color:#fff;font-weight:600;cursor:pointer;">✨ Generar imagen (1 min)</button>
            <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('prompt-tema').value + ' Vertical 4:5, photorealistic, natural light, no faces, no text.'); this.innerText='✓ Copiado';" style="padding:.45rem .9rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">Copiar prompt</button>
        </div>
    </form>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem;align-items:center;">
        <form method="POST" action="{{ route('admin.facebook.imagen-tema', $post) }}" enctype="multipart/form-data" style="display:flex;gap:.4rem;align-items:center;">
            @csrf <input type="hidden" name="accion" value="subir">
            <input type="file" name="imagen" accept="image/*" required style="font-size:.8rem;">
            <button style="padding:.4rem .8rem;border-radius:8px;border:1px solid var(--border);background:#fff;font-weight:600;cursor:pointer;">Subir imagen</button>
        </form>
        @if(!empty($s0['foto']))
        <form method="POST" action="{{ route('admin.facebook.imagen-tema', $post) }}">@csrf <input type="hidden" name="accion" value="quitar"><button style="padding:.4rem .8rem;border-radius:8px;border:1px solid #fca5a5;background:#fef2f2;color:#dc2626;font-weight:600;cursor:pointer;">Quitar imagen</button></form>
        @endif
    </div>
</div>
@endif

@if(! $post->esEditorial())
    <div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1.25rem;">⏳ Este día todavía se está preparando (se hace solo cada 5 minutos). Recarga en un rato.</div>
@else
<form method="POST" action="{{ route('admin.facebook.laminas.guardar', $post) }}" onsubmit="this.querySelector('[type=submit]').disabled=true;this.querySelector('[type=submit]').innerText='Guardando y generando…';">
    @csrf
    <div style="display:flex;gap:.75rem;overflow-x:auto;padding-bottom:.75rem;scroll-snap-type:x mandatory;">
        @foreach($slides as $i => $s)
            <div style="flex:0 0 270px;scroll-snap-align:start;background:#fff;border:1px solid var(--border);border-radius:12px;padding:.6rem;">
                @if(!empty($imgs[$i]))
                    <img src="{{ asset('storage/' . $imgs[$i]) }}?v={{ $post->updated_at?->timestamp }}" alt="Lámina {{ $i + 1 }}" style="width:100%;aspect-ratio:4/5;object-fit:cover;border-radius:8px;display:block;">
                @endif
                <div style="font-size:.7rem;font-weight:700;color:var(--text-muted);margin:.5rem 0 .3rem;">LÁMINA {{ $i + 1 }} de {{ count($slides) }}</div>
                @foreach($campos as $k => $label)
                    @if(array_key_exists($k, $s) && ! in_array($s['tipo'] ?? '', ['dato'], true) || ($k === 'texto' && ($s['tipo'] ?? '') === 'dato'))
                        <label style="display:block;font-size:.7rem;color:var(--text-muted);margin-top:.3rem;">{{ $label }}</label>
                        <textarea name="slides[{{ $i }}][{{ $k }}]" rows="{{ in_array($k, ['texto', 'realidad'], true) ? 3 : 1 }}" style="width:100%;font-size:.8rem;border:1px solid var(--border);border-radius:6px;padding:.3rem .4rem;resize:vertical;">{{ $s[$k] ?? '' }}</textarea>
                    @endif
                @endforeach
                @if(($s['tipo'] ?? '') === 'dato')
                    <div style="font-size:.72rem;color:var(--text-muted);margin-top:.35rem;">La cifra viene del Observatorio (lo publicado en /precios); no se edita aquí.</div>
                @endif
            </div>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem;margin-top:.5rem;">
        <div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem;">
            <div style="font-weight:700;margin-bottom:.4rem;">Texto de Instagram</div>
            <textarea name="caption" rows="9" style="width:100%;font-size:.85rem;border:1px solid var(--border);border-radius:8px;padding:.5rem;">{{ $post->caption }}</textarea>
            <div style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem;">Se agrega solo: «liga en nuestro perfil» y {{ $post->hashtagsString() ?: 'los hashtags' }}.</div>
        </div>
        <div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem;">
            <div style="font-weight:700;margin-bottom:.4rem;">Texto de Facebook</div>
            <textarea name="caption_fb" rows="6" style="width:100%;font-size:.85rem;border:1px solid var(--border);border-radius:8px;padding:.5rem;">{{ $post->caption_fb }}</textarea>
            <div style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem;">Primer comentario (con la liga): {{ $post->comentarioFacebook() ?? '—' }}</div>
        </div>
    </div>
    <div style="margin-top:1rem;"><button type="submit" style="padding:.6rem 1.2rem;border-radius:8px;border:none;background:var(--primary);color:#fff;font-weight:700;cursor:pointer;">Guardar y regenerar diseños</button></div>
</form>
@endif
@endsection
