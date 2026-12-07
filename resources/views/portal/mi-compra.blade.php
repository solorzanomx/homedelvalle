@extends('layouts.portal')
@section('title', 'Mi Proceso de Compra')

@section('styles')
.compra-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
    margin-bottom: 1.5rem;
}
.compra-stat-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 1.25rem 1rem;
    text-align: center;
}
.compra-stat-val {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0E304B;
    line-height: 1;
    margin-bottom: .35rem;
}
.compra-stat-lbl {
    font-size: .72rem;
    font-weight: 600;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: .4px;
}

.oferta-prop { display:flex; gap:1rem; align-items:center; }
.oferta-prop img { width:110px; height:80px; object-fit:cover; border-radius:10px; flex-shrink:0; }
.oferta-lin { margin:0; padding-left:1.1rem; }
.oferta-lin li { margin-bottom:.55rem; font-size:.86rem; line-height:1.45; }
.oferta-form label { display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.75rem 0 .3rem; }
.oferta-form input[type=text], .oferta-form select, .oferta-form textarea { width:100%; font-size:16px; padding:.6rem .7rem; border:1px solid var(--border); border-radius:9px; background:#fff; }
.oferta-form .fila { display:grid; grid-template-columns:1fr 1fr; gap:.7rem; }
@media (max-width: 560px) { .oferta-form .fila { grid-template-columns:1fr; } .oferta-prop img { width:84px; height:64px; } }
.oferta-total { margin-top:.75rem; padding:.7rem .85rem; background:#f1f5f9; border-radius:9px; font-size:.86rem; }
.oferta-err { color:#dc2626; font-size:.8rem; margin-top:.25rem; }
@endsection


@section('content')

@php
    $foto = $property?->cover_photo_url;
    $puedeOfertar = ! $bloqueo && in_array($stage, ['por_ofertar', 'no_aceptada', 'vencida'], true);
    $stageCopy = [
        'por_ofertar'     => ['title' => 'Haz tu oferta', 'text' => 'Lee los lineamientos y llena tu Carta Oferta. Tu asesor la revisa y se la presenta al propietario.'],
        'enviada'         => ['title' => 'Tu oferta está en revisión', 'text' => 'Tu asesor ya la tiene y se la presenta al propietario. Te avisamos en cuanto haya respuesta.'],
        'no_aceptada'     => ['title' => 'El propietario no aceptó tu oferta', 'text' => $bloqueo ? 'Habla con tu asesor: te ayuda a ver qué sigue o a buscar opciones parecidas.' : 'Si sigues interesado, puedes hacer una nueva oferta abajo. Tu asesor te puede orientar sobre qué mejorar.'],
        'vencida'         => ['title' => 'Tu oferta venció', 'text' => $bloqueo ? 'Habla con tu asesor para saber si el inmueble sigue disponible.' : 'Pasó su vigencia sin respuesta. Si sigues interesado, puedes hacer una nueva.'],
        'oferta_aceptada' => ['title' => '¡Tu oferta fue aceptada!', 'text' => 'Felicidades. El siguiente paso es verificar tu documentación.'],
        'investigacion'   => ['title' => 'Verificando tu documentación', 'text' => 'Tu asesor está confirmando tus fondos y documentación legal para continuar.'],
        'contrato'        => ['title' => 'Preparando el contrato', 'text' => 'Tu asesor está preparando el contrato de compraventa. Te avisaremos cuando esté listo para firmar.'],
        'entrega'         => ['title' => 'Preparando la entrega', 'text' => 'Ya casi: estamos coordinando la firma ante notario y la entrega de llaves.'],
        'cierre'          => ['title' => '¡Compra cerrada con éxito!', 'text' => 'Gracias por tu confianza en Home del Valle.'],
    ];
    $copy = $stageCopy[$stage] ?? ['title' => 'En proceso', 'text' => ''];
@endphp

<div class="page-header">
    <div><h2>Mi Proceso de Compra</h2></div>
</div>

@if($property)
<div class="card" style="margin-bottom:1rem;">
    <div class="card-body oferta-prop" style="padding:1rem 1.1rem;">
        @if($foto)<img src="{{ $foto }}" alt="{{ $property->title }}">@endif
        <div style="min-width:0;">
            <div style="font-weight:700; color:#0E304B; font-size:1rem;">{{ $property->title }}</div>
            <div style="font-size:.84rem; color:var(--text-muted);">{{ collect([$property->colony, 'Benito Juárez'])->filter()->unique()->implode(', ') }}</div>
            @if($property->price)<div style="font-size:.9rem; font-weight:700; margin-top:.2rem;">Precio de lista: ${{ number_format((float) $property->price) }}</div>@endif
            <a href="{{ \App\Support\PortalComprador::urlPublica($property) }}" target="_blank" rel="noopener" style="font-size:.8rem;">Ver el anuncio →</a>
        </div>
    </div>
</div>
@endif

<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1.1rem 1.25rem;">
        <div style="font-size:1.05rem; font-weight:700; color:#0E304B; margin-bottom:.3rem;">{{ $copy['title'] }}</div>
        <div style="font-size:.88rem; color:var(--text-muted);">{{ $copy['text'] }}</div>
        @if($bloqueo && $stage === 'por_ofertar')
            <div style="font-size:.85rem; margin-top:.6rem; padding:.6rem .75rem; background:#fef9c3; border-radius:8px;">{{ $bloqueo }}</div>
        @endif
    </div>
</div>

@if($offer)
<div class="compra-stats">
    <div class="compra-stat-card">
        <div class="compra-stat-val">${{ number_format($offer->precio_ofertado, 0) }}</div>
        <div class="compra-stat-lbl">Monto ofertado</div>
    </div>
    <div class="compra-stat-card">
        <div class="compra-stat-val">{{ $offer->status_label }}</div>
        <div class="compra-stat-lbl">Estatus de tu oferta</div>
    </div>
    @if($offer->status === 'pending')
    <div class="compra-stat-card">
        <div class="compra-stat-val">{{ $offer->vigente_hasta->format('d/m/Y') }}</div>
        <div class="compra-stat-lbl">Vigente hasta</div>
    </div>
    @endif
</div>
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="display:flex; flex-wrap:wrap; gap:.6rem; align-items:center;">
        <a href="{{ route('portal.mi-compra.oferta-pdf', $offer) }}" target="_blank" class="btn btn-primary btn-sm">📄 Ver mi Carta Oferta ({{ $offer->folio }})</a>
        @if(in_array($stage, ['enviada', 'oferta_aceptada', 'investigacion'], true))
            <a href="{{ route('portal.documents.index') }}" class="btn btn-sm btn-outline">Subir mi INE y {{ str_contains(mb_strtolower((string) $offer->forma_pago), 'contado') ? 'comprobante de fondos' : 'preautorización' }} →</a>
        @endif
    </div>
</div>
@endif

@if(in_array($stage, ['oferta_aceptada', 'investigacion']))
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body">
        <p style="font-size:.88rem; margin-bottom:.75rem;">Para continuar con tu compra necesitamos verificar tu documentación e información de financiamiento.</p>
        <a href="{{ route('portal.expediente') }}" class="btn btn-primary btn-sm">Completar mi expediente →</a>
    </div>
</div>
@endif

@if($puedeOfertar)
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body">
        <details {{ $stage === 'por_ofertar' && ! $errors->any() ? 'open' : '' }}>
            <summary style="font-weight:700; color:#0E304B; cursor:pointer;">Lineamientos para hacer tu oferta</summary>
            <ol class="oferta-lin" style="margin-top:.75rem;">
                @foreach(\App\Support\PortalOferta::lineamientos() as [$t, $txt])
                    <li><strong>{{ $t }}.</strong> {{ $txt }}</li>
                @endforeach
            </ol>
        </details>
    </div>
</div>

<div class="card" style="margin-bottom:1.25rem;" id="oferta">
    <div class="card-body">
        <div style="font-weight:700; color:#0E304B; font-size:1rem;">Tu Carta Oferta</div>
        @if($errors->any())
            <div class="oferta-err" style="margin-top:.5rem; padding:.55rem .7rem; background:#fef2f2; border-radius:8px;">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('portal.mi-compra.ofertar') }}" class="oferta-form" id="oferta-form">
            @csrf
            @if(! $client->first_name || ! $client->last_name_paterno)
                <div style="font-size:.8rem; color:var(--text-muted); margin-top:.6rem;">Tu nombre como aparece en tu identificación oficial:</div>
                <div class="fila">
                    @if(! $client->first_name)
                    <div><label>Nombre(s)</label><input type="text" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name"></div>
                    @endif
                    @if(! $client->last_name_paterno)
                    <div><label>Apellido paterno</label><input type="text" name="last_name_paterno" value="{{ old('last_name_paterno') }}" required autocomplete="family-name"></div>
                    @endif
                    @if(! $client->last_name_materno)
                    <div><label>Apellido materno</label><input type="text" name="last_name_materno" value="{{ old('last_name_materno') }}"></div>
                    @endif
                </div>
            @endif

            <label>Precio que ofreces</label>
            <input type="text" inputmode="numeric" name="precio_ofertado" data-monto value="{{ old('precio_ofertado') }}" placeholder="{{ $property?->price ? number_format((float) $property->price) : '' }}" required>

            <div class="fila">
                <div><label>Apartado (al aceptar tu oferta)</label><input type="text" inputmode="numeric" name="monto_apartado" data-monto value="{{ old('monto_apartado') }}" placeholder="0"></div>
                <div><label>Pago a la firma del contrato</label><input type="text" inputmode="numeric" name="pago_firma_contrato" data-monto value="{{ old('pago_firma_contrato') }}" placeholder="0"></div>
            </div>
            <div class="oferta-total">A la firma de la escritura pagarías: <strong id="oferta-escritura">—</strong></div>

            <div class="fila">
                <div>
                    <label>¿Cómo vas a pagar?</label>
                    <select name="forma_pago" required>
                        <option value="">Elige…</option>
                        @foreach(\App\Support\PortalOferta::FORMAS_PAGO as $k => $l)
                            <option value="{{ $k }}" @selected(old('forma_pago') === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div><label>Banco o detalle (opcional)</label><input type="text" name="forma_pago_detalle" value="{{ old('forma_pago_detalle') }}" placeholder="Ej. BBVA, ya tengo preautorización"></div>
            </div>

            <label>Vigencia de tu oferta</label>
            <select name="vigencia_dias" required>
                @foreach(\App\Support\PortalOferta::VIGENCIAS as $v)
                    <option value="{{ $v }}" @selected((int) old('vigencia_dias', 15) === $v)>{{ $v }} días</option>
                @endforeach
            </select>

            <label>Comentarios para el propietario (opcional)</label>
            <textarea name="comentarios" rows="2" placeholder="Ej. fecha en que te gustaría firmar, si lo quieres con muebles…">{{ old('comentarios') }}</textarea>

            @if(\App\Support\SalaDocumentos::clausulasValidadas())
                <label style="display:flex; gap:.5rem; align-items:flex-start; font-weight:500; color:inherit;"><input type="checkbox" name="revision_digital" value="1" @checked(old('revision_digital')) style="margin-top:.2rem;"> Quiero revisar los documentos del inmueble en digital (aceptas las cláusulas de confidencialidad y de no tramitar avisos en el Registro Público).</label>
            @endif

            <label style="display:flex; gap:.5rem; align-items:flex-start; font-weight:500; color:inherit; margin-top:1rem;"><input type="checkbox" name="confirmo" value="1" required style="margin-top:.2rem;"> Leí los lineamientos, mis datos son correctos y entiendo que esta Carta Oferta es una intención de compra.</label>

            <button type="submit" class="btn btn-primary" style="margin-top:1rem; width:100%;">Generar mi Carta Oferta</button>
        </form>
    </div>
</div>
<script>
(function () {
    var f = document.getElementById('oferta-form');
    if (!f) return;
    var n = function (el) { return parseFloat(String(el && el.value || '').replace(/[^0-9.]/g, '')) || 0; };
    var fmt = function (v) { return '$' + Math.round(v).toLocaleString('es-MX'); };
    var calc = function () {
        var p = n(f.precio_ofertado), r = p - n(f.monto_apartado) - n(f.pago_firma_contrato);
        var out = document.getElementById('oferta-escritura');
        out.textContent = p ? fmt(r) : '—';
        out.style.color = r < 0 ? '#dc2626' : '';
    };
    f.querySelectorAll('[data-monto]').forEach(function (el) {
        el.addEventListener('input', function () {
            var d = el.value.replace(/[^0-9]/g, '');
            el.value = d ? Number(d).toLocaleString('es-MX') : '';
            calc();
        });
    });
    calc();
})();
</script>
@endif

@if(! empty($asesor['wa']))
<div style="text-align:center; margin:1rem 0 2rem;">
    <a href="{{ $asesor['wa'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">💬 Escribirle a {{ $asesor['nombre'] }}</a>
</div>
@endif

@endsection
