@extends('layouts.portal')
@section('title', 'Mi Proceso de Compra')

{{-- Camino del comprador (2026-12-07, docs/funcionalidades/oferta-desde-portal.md): una cosa que sigue, el camino
     completo al lado (abajo en celular) y, si no se acepta su oferta, opciones que le cuadran. Tipografía normal del
     Portal: no se agranda (mucha gente ya trae la letra grande en su teléfono). --}}
@section('styles')
.mc-grid { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:1.25rem; align-items:start; }
.mc-side { display:flex; flex-direction:column; gap:1rem; position:sticky; top:1rem; }
@media (max-width: 900px) { .mc-grid { grid-template-columns:1fr; } .mc-side { position:static; } }
.mc-card { background:var(--card,#fff); border:1px solid var(--border); border-radius:14px; }
.mc-pad { padding:1.1rem 1.2rem; }
.mc-prog { display:flex; align-items:center; gap:.75rem; margin-bottom:1rem; }
.mc-prog-bar { flex:1; height:8px; background:#E6EAF1; border-radius:99px; overflow:hidden; }
.mc-prog-bar i { display:block; height:100%; background:#1D4ED8; border-radius:99px; }
.mc-eyebrow { font-size:.72rem; font-weight:700; letter-spacing:.5px; text-transform:uppercase; color:#1D4ED8; }
.mc-next h3 { font-size:1.1rem; color:#0E304B; margin:.2rem 0 .4rem; }
.mc-next p { color:var(--text-muted); line-height:1.5; }
.mc-next.ok { border-color:#86efac; background:#f0fdf4; }
.mc-next.mal { border-color:#fecaca; }
.mc-btn { display:inline-flex; align-items:center; justify-content:center; gap:.4rem; padding:.7rem 1.1rem; border-radius:10px; font-weight:700; text-decoration:none; border:0; cursor:pointer; font:inherit; font-weight:700; }
.mc-btn.prim { background:#1D4ED8; color:#fff; }
.mc-btn.verde { background:#16a34a; color:#fff; }
.mc-btn.sec { background:#fff; color:#0E304B; border:1px solid var(--border); }
.mc-btns { display:flex; flex-wrap:wrap; gap:.5rem; margin-top:.9rem; }
@media (max-width: 560px) { .mc-btns .mc-btn { width:100%; } }
.mc-up { margin-top:.8rem; display:grid; grid-template-columns:1fr 1fr; gap:.8rem; }
@media (max-width: 560px) { .mc-up { grid-template-columns:1fr; } }
.mc-up small { display:block; color:var(--text-muted); margin-bottom:.3rem; font-weight:600; }
.mc-pasos { list-style:none; margin:0; padding:0; }
.mc-pasos li { display:flex; gap:.65rem; padding:.55rem 0; border-bottom:1px solid #EEF1F5; }
.mc-pasos li:last-child { border-bottom:0; }
.mc-ic { width:24px; height:24px; border-radius:50%; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:.72rem; font-weight:800; background:#E6EAF1; color:#64748b; }
.mc-ic.hecho { background:#16a34a; color:#fff; }
.mc-ic.ahora, .mc-ic.espera { background:#1D4ED8; color:#fff; }
.mc-ic.recomendado { background:#f59e0b; color:#fff; }
.mc-pasos .t { font-weight:700; font-size:.86rem; color:#0E304B; }
.mc-pasos .d { font-size:.78rem; color:var(--text-muted); line-height:1.4; }
.mc-pasos li.bloqueado .t, .mc-pasos li.no .t { color:#94a3b8; }
.mc-prop img { width:100%; aspect-ratio:16/10; object-fit:cover; border-radius:14px 14px 0 0; display:block; }
.mc-resumen { width:100%; border-collapse:collapse; font-size:.86rem; }
.mc-resumen td { padding:.45rem 0; border-bottom:1px solid #EEF1F5; }
.mc-resumen td:last-child { text-align:right; font-weight:700; }
.mc-lin { margin:.6rem 0 0; padding-left:1.1rem; }
.mc-lin li { margin-bottom:.5rem; font-size:.86rem; line-height:1.45; }
.oferta-form label { display:block; font-size:.8rem; font-weight:600; color:var(--text-muted); margin:.8rem 0 .3rem; }
.oferta-form input[type=text], .oferta-form select, .oferta-form textarea { width:100%; font-size:16px; padding:.6rem .7rem; border:1px solid var(--border); border-radius:9px; background:#fff; }
.oferta-form .fila { display:grid; grid-template-columns:1fr 1fr; gap:.7rem; }
@media (max-width: 560px) { .oferta-form .fila { grid-template-columns:1fr; } }
.oferta-form fieldset { border:0; margin:0; padding:0; }
.mc-wiz-head { display:flex; gap:.35rem; margin:.8rem 0 .2rem; }
.mc-wiz-head span { flex:1; height:4px; border-radius:99px; background:#E6EAF1; }
.mc-wiz-head span.on { background:#1D4ED8; }
.oferta-total { margin-top:.75rem; padding:.7rem .85rem; background:#f1f5f9; border-radius:9px; font-size:.86rem; }
.mc-err { color:#991b1b; background:#fef2f2; border-radius:8px; padding:.55rem .7rem; font-size:.85rem; margin-top:.6rem; }
.mc-opc { display:grid; grid-template-columns:repeat(auto-fill, minmax(220px,1fr)); gap:.8rem; margin-top:.8rem; }
.mc-opc .mc-card { overflow:hidden; display:flex; flex-direction:column; }
.mc-opc img { width:100%; aspect-ratio:16/10; object-fit:cover; display:block; background:#E6EAF1; }
.mc-opc .b { padding:.7rem .8rem; flex:1; display:flex; flex-direction:column; }
.mc-opc .b .mc-btn { padding:.5rem .7rem; font-size:.82rem; }
@endsection

@section('content')
@php
    $actual = $camino['actual'];
    $paso = collect($camino['pasos'])->firstWhere('key', $actual);
    $idPaso = collect($camino['pasos'])->firstWhere('key', 'propuesta');
    $puedeOfertar = ! $bloqueo && in_array($stage, ['por_ofertar', 'no_aceptada', 'vencida'], true);
    // Vista previa del asesor (2026-12-08): puede VER el paso 2 aunque el cliente no se haya identificado, para revisarlo
    // antes de darle acceso. Nunca genera nada a su nombre (el envío también se rechaza en el servidor).
    $vistaPrevia = (bool) session('impersonating_as');
    $verPaso2 = $vistaPrevia && ! $puedeOfertar && in_array($stage, ['por_ofertar', 'no_aceptada', 'vencida'], true);
    $porConfirmar = $offer && $offer->por_confirmar;
    // $soloLectura = el comprador al que ayuda este acompañante (papá…): sube documentos y llena la propuesta POR él; el comprador confirma
    $ayuda = (bool) $soloLectura;
    $nom = \Illuminate\Support\Str::before($client->name, ' ') ?: $client->name;
    $m = fn ($v) => $v ? '$' . number_format((float) $v) : '—';
    $icono = ['hecho' => '✓', 'ahora' => '●', 'espera' => '…', 'recomendado' => '★', 'bloqueado' => '', 'no' => '✕'];
    $uploader = fn ($cats, $key, $propio = false) => ['allowedCategories' => $cats, 'rentalProcessId' => null, 'forClientId' => ($ayuda && ! $propio) ? $client->id : null];
@endphp

<div class="page-header"><div><h2>{{ $soloLectura ? 'La compra de ' . (\Illuminate\Support\Str::before($client->name, ' ') ?: $client->name) : 'Mi proceso de compra' }}</h2></div></div>

@if($soloLectura)
    <div class="mc-card mc-pad" style="margin-bottom:1rem; background:#eff6ff; border-color:#bfdbfe; font-size:.88rem;">
        🤝 Estás ayudando a <strong>{{ $client->name }}</strong> con su compra. Puedes subir sus documentos, llenar la propuesta por ella y subir los tuyos como quien paga. {{ $nom }} solo tiene que <strong>confirmar la propuesta con un clic</strong> desde su Portal.
    </div>
@endif

@if($errors->any())<div class="mc-err" style="margin-bottom:1rem;">{{ $errors->first() }}</div>@endif

<div class="mc-grid">
<div>
    {{-- Avance --}}
    <div class="mc-prog">
        <span style="font-size:.8rem; font-weight:700; white-space:nowrap;">Paso {{ $camino['numero'] }} de {{ $camino['total'] }}</span>
        <div class="mc-prog-bar"><i style="width:{{ round($camino['hechos'] / $camino['total'] * 100) }}%"></i></div>
    </div>

    {{-- LO QUE SIGUE --}}
    <div class="mc-card mc-pad mc-next {{ in_array($stage, ['oferta_aceptada','investigacion','contrato','entrega','cierre'], true) ? 'ok' : '' }}">
        <div class="mc-eyebrow">Lo que sigue</div>

        @if($actual === 'identificacion')
            <h3>{{ $ayuda ? 'Identificación de ' . $nom : 'Identifícate' }}</h3>
            <p>{{ $ayuda ? 'Sube la INE de ' . $nom . ' por los dos lados (o su pasaporte o tarjeta de residente). Es lo único obligatorio para hacer la propuesta, porque la compra va a su nombre.' : 'Sube tu INE por los dos lados (o tu pasaporte o, si eres extranjero, tu tarjeta de residente). Es lo único obligatorio para hacer tu oferta, y así el propietario sabe que es una propuesta seria.' }}</p>
            <div class="mc-up">
                <div><small>INE — frente</small>@livewire('portal.document-uploader', $uploader(['ine_frente'], 'f'), key('mc-ine-frente'))</div>
                <div><small>INE — vuelta</small>@livewire('portal.document-uploader', $uploader(['ine_reverso'], 'r'), key('mc-ine-reverso'))</div>
            </div>
            <details style="margin-top:.8rem;"><summary style="cursor:pointer; font-size:.85rem;">¿No tienes INE? Pasaporte o tarjeta de residente (extranjeros)</summary>
                <div class="mc-up">
                    <div><small>Pasaporte (página con tus datos)</small>@livewire('portal.document-uploader', $uploader(['pasaporte'], 'p'), key('mc-pasaporte'))</div>
                    <div><small>Tarjeta de residente (frente y vuelta)</small>@livewire('portal.document-uploader', $uploader(['documento_migratorio'], 'm') + ['maxSlots' => 2], key('mc-residente'))</div>
                </div>
            </details>
            <div class="mc-btns">
                <a href="{{ route('portal.mi-compra') }}" class="mc-btn sec">Ya la subí: continuar →</a>
                @if($verPaso2)<button type="button" class="mc-btn prim" onclick="var f=document.getElementById('oferta');f.hidden=false;f.scrollIntoView({behavior:'smooth'});">👁 Ver el paso 2 (vista previa)</button>@endif
            </div>

        @elseif($actual === 'pago')
            <h3>{{ $ayuda ? '¿Cómo van a pagar?' : '¿Cómo vas a pagar?' }}</h3>
            @if($ayuda)
                <p>Como el pago sale de ti, sube <strong>tus</strong> documentos: quedan a tu nombre y cuentan para la propuesta de {{ $nom }}. La notaría identifica a quien aporta los recursos.</p>
                <div class="mc-up">
                    <div><small>Tu estado de cuenta (o comprobante de fondos)</small>@livewire('portal.document-uploader', $uploader(['estado_cuenta'], 'e', true), key('mc-fondos-propio'))</div>
                    <div><small>Tu INE (de quien paga)</small>@livewire('portal.document-uploader', $uploader(['ine_ambas'], 'i', true), key('mc-ine-propio'))</div>
                </div>
            @else
            <p>Un comprobante hace tu oferta más fuerte: el propietario ve que puedes pagar. Si todavía no lo tienes, puedes hacer tu oferta y subirlo después.</p>
            <div class="mc-up">
                <div><small>Con crédito: carta de preautorización</small>@livewire('portal.document-uploader', $uploader(['carta_preautorizacion'], 'c'), key('mc-preaut'))</div>
                <div><small>De contado: estado de cuenta</small>@livewire('portal.document-uploader', $uploader(['estado_cuenta'], 'e'), key('mc-fondos'))</div>
            </div>
            @endif
            <div class="mc-btns">
                <a href="{{ route('portal.mi-compra') }}" class="mc-btn sec">Ya lo subí: continuar →</a>
                @if($puedeOfertar)<button type="button" class="mc-btn prim" onclick="var f=document.getElementById('oferta');f.hidden=false;f.scrollIntoView({behavior:'smooth'});">Hacer mi oferta ahora</button>@endif
            </div>

        @elseif($actual === 'propuesta')
            <h3>{{ $stage === 'por_ofertar' ? 'Haz tu propuesta' : 'Haz una nueva propuesta' }}</h3>
            <p>{{ match($stage) { 'no_aceptada' => 'El propietario no aceptó tu oferta anterior, pero el inmueble sigue disponible. Puedes intentarlo de nuevo; tu asesor te orienta sobre qué mejorar.', 'vencida' => 'Tu oferta anterior venció sin respuesta. Si sigues interesado, haz una nueva.', default => 'Lee los lineamientos y llena tu Carta Oferta. Tu asesor la revisa y se la presenta al propietario.' } }}</p>
            <div class="mc-btns"><a href="#oferta" class="mc-btn prim">Llenar mi oferta ↓</a></div>

        @elseif($actual === 'respuesta' && $stage === 'enviada')
            <h3>{{ $porConfirmar ? ($ayuda ? 'Falta que ' . $nom . ' confirme la propuesta' : 'Confirma tu oferta') : 'Esperando la respuesta del propietario' }}</h3>
            <p>{{ $porConfirmar ? ($ayuda ? $nom . ' tiene que entrar a su Portal y tocar «Sí, estoy de acuerdo». En cuanto lo haga, tu asesor la presenta al propietario.' : ($offer->hecha_por ?: 'Tu asesor') . ' llenó tu oferta. Revísala y confírmala para presentarla.') : $paso['detalle'] . ' Te avisamos en cuanto responda.' }}</p>
            <div class="mc-btns">
                @if($porConfirmar && ! $ayuda)
                    <form method="POST" action="{{ route('portal.mi-compra.confirmar', $offer) }}">@csrf<button class="mc-btn verde">Sí, estoy de acuerdo con mi oferta</button></form>
                    <a href="{{ route('portal.mi-compra.oferta-pdf', $offer) }}" target="_blank" class="mc-btn sec">📄 Ver mi Carta Oferta</a>
                @endif
            </div>

        @elseif($actual === 'respuesta')
            <h3>{{ $stage === 'vencida' ? 'Tu oferta venció' : 'Esta vez no se aceptó tu oferta' }}</h3>
            <p>No te preocupes: pasa seguido. Tus documentos ya quedaron listos, así que la próxima oferta es más rápida. Abajo te dejamos opciones que cuadran con lo que buscas.</p>

        @elseif($actual === 'apartado')
            <h3>¡El propietario aceptó tu oferta! 🎉</h3>
            <p>Ofreciste un apartado de {{ $m($offer?->monto_apartado) }}: con él el inmueble deja de mostrarse a otros compradores. Entrégalo solo a la cuenta que tu asesor te indique por escrito; te damos un recibo por cada pago.</p>

        @elseif($actual === 'papeles')
            <h3>Revisa los papeles del inmueble</h3>
            <p>{{ $paso['detalle'] }} Si tu abogado o notario los revisa contigo, mejor.</p>
            @if($sala)<div class="mc-btns"><a href="{{ $sala }}" target="_blank" class="mc-btn prim">📂 Ver los documentos</a></div>@endif

        @elseif($actual === 'notaria')
            <h3>Contrato y notaría</h3>
            <p>{{ $paso['detalle'] }} Completa tus datos para que la notaría prepare la escritura.</p>
            <div class="mc-btns"><a href="{{ route('portal.expediente') }}" class="mc-btn prim">Completar mis datos →</a></div>

        @else
            <h3>{{ $paso['titulo'] }}</h3>
            <p>{{ $paso['detalle'] }}</p>
        @endif
    </div>

    {{-- Resumen de su oferta --}}
    @if($offer && ! in_array($actual, ['propuesta'], true))
    <div class="mc-card mc-pad" style="margin-top:1rem;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; margin-bottom:.4rem;">
            <strong style="color:#0E304B;">{{ $soloLectura ? 'Oferta' : 'Tu oferta' }} {{ $offer->folio }}</strong>
            <span style="font-size:.78rem; font-weight:700; color:{{ match($offer->status) { 'accepted' => '#16a34a', 'rejected' => '#dc2626', default => '#1D4ED8' } }};">{{ $offer->status_label }}</span>
        </div>
        <table class="mc-resumen">
            <tr><td>Precio que ofreciste</td><td>{{ $m($offer->precio_ofertado) }}</td></tr>
            @php $recAp = $offer->status === 'accepted' ? \App\Support\OfertaAceptada::recibosApartado($operation)->first() : null; @endphp
            <tr><td>Apartado</td><td>{{ $m($offer->monto_apartado) }}@if($recAp)<br><span style="color:#16a34a;font-size:.8rem;">✓ Recibido{{ ($recAp->ai_extracted_data['fecha'] ?? null) ? ' el ' . \Carbon\Carbon::parse($recAp->ai_extracted_data['fecha'])->format('d/m/Y') : '' }} · <a href="{{ route('portal.mi-compra.recibo-apartado', $operation) }}" target="_blank">ver recibo</a></span>@endif</td></tr>
            <tr><td>A la firma del contrato</td><td>{{ $m($offer->pago_firma_contrato) }}</td></tr>
            <tr><td>A la firma de la escritura</td><td>{{ $m($offer->pago_firma_escritura) }}</td></tr>
            <tr><td>Cómo pagas</td><td>{{ $offer->forma_pago ?: '—' }}</td></tr>
            @if($offer->status === 'accepted')
                @php $coms = \App\Support\PartesOperacion::compradores($operation, $offer); @endphp
                @if($coms->count() > 1)<tr><td>Compran</td><td>{{ $coms->pluck('name')->implode(' y ') }}</td></tr>@endif
                @if($offer->firmada_path)<tr><td>Firmaste la oferta</td><td>✍️ {{ $offer->firmada_at ? $offer->firmada_at->format('d/m/Y') : 'Sí' }} · {{ \App\Support\OfertaAceptada::VIAS[$offer->firmada_via] ?? '' }}</td></tr>@endif
                @if($offer->aceptacion_at)<tr><td>La aceptaron los propietarios</td><td>✍️ {{ $offer->aceptacion_at->format('d/m/Y') }}</td></tr>@endif
            @endif
            @if($offer->status === 'pending')<tr><td>Vigente hasta</td><td>{{ $offer->vigente_hasta->format('d/m/Y') }}</td></tr>@endif
        </table>
        <div class="mc-btns">
            <a href="{{ route('portal.mi-compra.oferta-pdf', $offer) }}" target="_blank" class="mc-btn sec">📄 {{ $offer->firmada_path ? 'Ver oferta firmada' : 'Ver PDF' }}</a>
            @if($offer->status === 'accepted' && $offer->aceptacion_path)<a href="{{ route('portal.mi-compra.oferta-pdf', $offer) }}?doc=aceptacion" target="_blank" class="mc-btn sec">✍️ Ver aceptación</a>@endif
            @if(\App\Support\PortalOferta::puedeCorregir($offer))
                <form method="POST" action="{{ route('portal.mi-compra.corregir', $offer) }}" onsubmit="return confirm('Tu oferta {{ $offer->folio }} se anula y llenas una nueva con estos mismos datos para corregirlos. ¿Seguimos?');">@csrf
                    <button class="mc-btn sec">✏️ Corregir mi oferta</button>
                </form>
            @endif
        </div>
        @if(\App\Support\PortalOferta::puedeCorregir($offer))
            <div style="font-size:.78rem; color:var(--text-muted); margin-top:.4rem;">¿Te equivocaste en algo? Puedes corregirla mientras sigue en revisión.</div>
        @endif
    </div>
    @endif

    {{-- Formulario de la oferta --}}
    @if($puedeOfertar || $verPaso2)
    <div class="mc-card mc-pad" style="margin-top:1rem;" id="oferta" @if(($actual !== 'propuesta' || $verPaso2) && ! $errors->any()) hidden @endif>
        @if($verPaso2)
            <div style="background:#f5f3ff; border:1px solid #ddd6fe; border-radius:10px; padding:.6rem .8rem; font-size:.82rem; margin-bottom:.7rem;">👁 <strong>Vista previa del asesor.</strong> Así verá {{ $nom }} este paso cuando se identifique. Puedes recorrer los 3 pasos; el botón final no genera nada a su nombre.</div>
        @endif
        <strong style="color:#0E304B; font-size:1rem;">{{ $ayuda ? 'La Carta Oferta de ' . $nom : 'Tu Carta Oferta' }}</strong>
        @if($ayuda)<div style="font-size:.84rem; color:var(--text-muted); margin-top:.3rem;">La llenas a nombre de {{ $nom }}. Después ella la confirma con un clic desde su Portal.</div>@endif
        <details style="margin-top:.6rem;" {{ $stage === 'por_ofertar' && ! $errors->any() ? 'open' : '' }}>
            <summary style="cursor:pointer; font-weight:600; font-size:.88rem;">Lineamientos: léelos antes de ofertar</summary>
            <ol class="mc-lin">
                @foreach(\App\Support\PortalOferta::lineamientos() as [$t, $txt])
                    <li><strong>{{ $t }}.</strong> {{ $txt }}</li>
                @endforeach
            </ol>
        </details>

        <form method="POST" action="{{ route('portal.mi-compra.ofertar') }}" class="oferta-form" id="oferta-form">
            @csrf
            <div class="mc-wiz-head" id="mc-wiz-head" hidden><span></span><span></span><span></span></div>

            <fieldset data-paso="1">
                @if(! $client->first_name || ! $client->last_name_paterno)
                    <div style="font-size:.82rem; color:var(--text-muted); margin-top:.6rem;">{{ $ayuda ? 'Nombre de ' . $nom . ' como aparece en su identificación:' : 'Tu nombre como aparece en tu identificación:' }}</div>
                    <div class="fila">
                        @if(! $client->first_name)<div><label>Nombre(s)</label><input type="text" name="first_name" value="{{ old('first_name') }}" required autocomplete="given-name"></div>@endif
                        @if(! $client->last_name_paterno)<div><label>Apellido paterno</label><input type="text" name="last_name_paterno" value="{{ old('last_name_paterno') }}" required autocomplete="family-name"></div>@endif
                        @if(! $client->last_name_materno)<div><label>Apellido materno</label><input type="text" name="last_name_materno" value="{{ old('last_name_materno') }}"></div>@endif
                    </div>
                @endif
                <label>Precio que ofreces</label>
                <input type="text" inputmode="numeric" name="precio_ofertado" data-monto value="{{ old('precio_ofertado') }}" placeholder="{{ $property?->price ? 'Precio de lista: $' . number_format((float) $property->price) : '' }}" required>
                <div class="fila">
                    <div><label>Apartado (opcional)</label><input type="text" inputmode="numeric" name="monto_apartado" data-monto value="{{ old('monto_apartado') }}" placeholder="0">
                        <div style="font-size:.78rem; color:var(--text-muted); margin-top:.25rem;">Casi no se usa. Sirve si quieres que, al aceptarse tu oferta, el inmueble deje de mostrarse para que no te lo ganen. Si no, déjalo en 0.</div></div>
                    <div><label>Pago a la firma del contrato</label><input type="text" inputmode="numeric" name="pago_firma_contrato" data-monto value="{{ old('pago_firma_contrato') }}" placeholder="0"></div>
                </div>
                <div class="oferta-total">A la firma de la escritura pagarías: <strong id="oferta-escritura">—</strong></div>
            </fieldset>

            <fieldset data-paso="2">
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
                    <div><label>Banco o institución (opcional)</label><input type="text" name="forma_pago_detalle" value="{{ old('forma_pago_detalle') }}" placeholder="Ej. BBVA, ya tengo carta de aprobación"></div>
                </div>
                {{-- Con crédito: cuánto es de contado y cuánto de crédito (deben sumar el precio) --}}
                <div class="fila" id="mc-montos" @if(! in_array(old('forma_pago'), \App\Support\PortalOferta::CON_MONTOS, true)) hidden @endif>
                    <div><label>¿Cuánto pagas con recursos propios?</label><input type="text" inputmode="numeric" name="monto_contado" data-monto value="{{ old('monto_contado') }}" placeholder="0"></div>
                    <div><label>¿Cuánto con el crédito?</label><input type="text" inputmode="numeric" name="monto_credito" data-monto value="{{ old('monto_credito') }}" placeholder="0"></div>
                </div>
                <label>¿Cuántos días vale tu oferta?</label>
                <select name="vigencia_dias" required>
                    @foreach(\App\Support\PortalOferta::VIGENCIAS as $v)
                        <option value="{{ $v }}" @selected((int) old('vigencia_dias', 15) === $v)>{{ $v }} días</option>
                    @endforeach
                </select>
                <label>Comentarios para el propietario (opcional)</label>
                <textarea name="comentarios" rows="2" placeholder="Ej. fecha en que te gustaría firmar…">{{ old('comentarios') }}</textarea>
            </fieldset>

            <fieldset data-paso="3">
                <div class="oferta-total" id="mc-repaso" hidden></div>
                @if(\App\Support\SalaDocumentos::clausulasValidadas())
                    <label style="display:flex; gap:.5rem; align-items:flex-start; font-weight:500; color:inherit;"><input type="checkbox" name="revision_digital" value="1" @checked(old('revision_digital')) style="margin-top:.2rem;"> Quiero revisar los documentos del inmueble en digital (acepto las cláusulas de confidencialidad y de no tramitar avisos en el Registro Público).</label>
                @endif
                <label style="display:flex; gap:.5rem; align-items:flex-start; font-weight:500; color:inherit;"><input type="checkbox" name="confirmo" value="1" required style="margin-top:.2rem;"> {{ $ayuda ? 'Leí los lineamientos y los datos son correctos. Entiendo que es una intención de compra a nombre de ' . $nom . ' y que ella la confirma.' : 'Leí los lineamientos, mis datos son correctos y entiendo que mi Carta Oferta es una intención de compra.' }}</label>
            </fieldset>

            <div class="mc-btns">
                <button type="button" class="mc-btn sec" data-wiz="atras" hidden>← Atrás</button>
                <button type="button" class="mc-btn prim" data-wiz="sigue" hidden>Siguiente →</button>
                <button type="submit" class="mc-btn verde" data-wiz="enviar" @if($vistaPrevia) disabled title="En la vista previa no se genera la oferta" @endif>{{ $ayuda ? 'Generar la propuesta de ' . $nom : 'Generar mi Carta Oferta' }}</button>
            </div>
        </form>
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
            return r;
        };
        f.querySelectorAll('[data-monto]').forEach(function (el) {
            el.addEventListener('input', function () {
                var d = el.value.replace(/[^0-9]/g, '');
                el.value = d ? Number(d).toLocaleString('es-MX') : '';
                calc();
            });
        });
        calc();

        // Montos de contado y crédito: solo con formas de pago que llevan crédito
        var conMontos = @json(\App\Support\PortalOferta::CON_MONTOS), montos = document.getElementById('mc-montos');
        f.forma_pago.addEventListener('change', function () {
            montos.hidden = conMontos.indexOf(f.forma_pago.value) === -1;
            if (!montos.hidden && !f.monto_contado.value && n(f.precio_ofertado)) {
                f.monto_credito.focus();
            }
        });
        f.monto_credito.addEventListener('input', function () {
            var p = n(f.precio_ofertado), c = n(f.monto_credito);
            if (p && c && c <= p) { f.monto_contado.value = Math.round(p - c).toLocaleString('es-MX'); }
        });

        // Una pregunta a la vez (sin JS se ve todo junto y funciona igual)
        var pasos = f.querySelectorAll('fieldset[data-paso]'), i = 0;
        var head = document.getElementById('mc-wiz-head'), atras = f.querySelector('[data-wiz=atras]'),
            sigue = f.querySelector('[data-wiz=sigue]'), enviar = f.querySelector('[data-wiz=enviar]');
        if ({{ $errors->any() ? 'true' : 'false' }}) return;
        var ver = function () {
            pasos.forEach(function (p, k) { p.hidden = k !== i; });
            head.hidden = false;
            head.querySelectorAll('span').forEach(function (s, k) { s.className = k <= i ? 'on' : ''; });
            atras.hidden = i === 0; sigue.hidden = i === pasos.length - 1; enviar.hidden = i !== pasos.length - 1;
            if (i === pasos.length - 1) {
                var sel = f.forma_pago, r = document.getElementById('mc-repaso');
                r.hidden = false;
                r.innerHTML = 'Ofreces <strong>' + fmt(n(f.precio_ofertado)) + '</strong> · ' + (sel.options[sel.selectedIndex] || {}).text + ' · vale ' + f.vigencia_dias.value + ' días.';
            }
        };
        sigue.addEventListener('click', function () {
            var ok = true;
            pasos[i].querySelectorAll('input,select,textarea').forEach(function (el) { if (ok && !el.checkValidity()) { el.reportValidity(); ok = false; } });
            if (ok && i === 0 && calc() < 0) { document.getElementById('oferta-escritura').textContent = 'El apartado más el pago del contrato no pueden ser mayores que el precio'; ok = false; }
            if (ok) { i++; ver(); f.scrollIntoView({behavior: 'smooth', block: 'start'}); }
        });
        atras.addEventListener('click', function () { i--; ver(); });
        ver();
    })();
    </script>
    @endif

    {{-- Documentos de quien compra con él/ella (esposa, pareja: 2026-12-14, PartesOperacion::coCompradoresPara) --}}
    @unless($soloLectura)
    @foreach(\App\Support\PartesOperacion::coCompradoresPara($client, $operation) as $co)
        @php $coNom = \Illuminate\Support\Str::before($co->name, ' ') ?: $co->name; $coUp = fn ($cats) => ['allowedCategories' => $cats, 'rentalProcessId' => null, 'forClientId' => $co->id]; @endphp
        <div class="mc-card mc-pad" style="margin-top:1rem;">
            <div class="mc-eyebrow">Documentos de {{ $coNom }}</div>
            <p style="font-size:.88rem;">{{ $coNom }} también compra, así que la notaría y el crédito piden sus documentos. Súbelos aquí: quedan a su nombre y no necesita cuenta propia.</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:.75rem;">
                {{-- Identificación: misma regla que el paso «Identifícate» (CaminoComprador::identificacion). Si ya está (INE en un
                     archivo, frente + vuelta, pasaporte o tarjeta de residente, subida aquí o en el CRM), se muestra ESA; antes
                     pedía frente y vuelta aunque ya estuviera (2026-12-20). --}}
                @php
                    $coDocs = \App\Support\CaminoComprador::docs($co);
                    $coIdCats = \App\Support\CaminoComprador::identificacion($co, $coDocs)
                        ? array_values(array_filter(['ine_ambas', 'ine_frente', 'ine_reverso', 'pasaporte', 'identificacion', 'documento_migratorio'], fn ($k) => collect($coDocs->get($k, []))->isNotEmpty()))
                        : [];
                @endphp
                @if($coIdCats)
                    @foreach($coIdCats as $cat)
                        <div><small>{{ \App\Models\Document::CATEGORIES[$cat] ?? 'Identificación' }} ✓</small>@livewire('portal.document-uploader', $coUp([$cat]), key('co-' . $co->id . '-id-' . $cat))</div>
                    @endforeach
                @else
                <div><small>INE — frente</small>@livewire('portal.document-uploader', $coUp(['ine_frente']), key('co-' . $co->id . '-ine-f'))</div>
                <div><small>INE — vuelta</small>@livewire('portal.document-uploader', $coUp(['ine_reverso']), key('co-' . $co->id . '-ine-r'))</div>
                @endif
                <div><small>CURP</small>@livewire('portal.document-uploader', $coUp(['curp']), key('co-' . $co->id . '-curp'))</div>
                <div><small>Constancia de Situación Fiscal (RFC)</small>@livewire('portal.document-uploader', $coUp(['constancia_situacion_fiscal']), key('co-' . $co->id . '-csf'))</div>
                <div><small>Comprobante de domicilio</small>@livewire('portal.document-uploader', $coUp(['comprobante_domicilio']), key('co-' . $co->id . '-dom'))</div>
                <div><small>Acta de matrimonio (si están casados)</small>@livewire('portal.document-uploader', $coUp(['acta_matrimonio']), key('co-' . $co->id . '-acta'))</div>
                <div><small>Comprobante de ingresos (nómina o estado de cuenta)</small>@livewire('portal.document-uploader', $coUp(['nomina']) + ['maxSlots' => 3], key('co-' . $co->id . '-nom'))</div>
                <div><small>Carta de preautorización o precalificación de su crédito</small>@livewire('portal.document-uploader', $coUp(['carta_preautorizacion']), key('co-' . $co->id . '-preaut'))</div>
            </div>
        </div>
    @endforeach
    @endunless

    {{-- Opciones que le cuadran (si no se aceptó su oferta) --}}
    @if($opciones->isNotEmpty())
    <div class="mc-card mc-pad" style="margin-top:1rem;">
        <strong style="color:#0E304B; font-size:1rem;">Opciones que cuadran con lo que buscas</strong>
        <div class="mc-opc">
            @foreach($opciones as $op)
                @php $pp = $op['property']; @endphp
                <div class="mc-card">
                    @if($pp->cover_photo_url)<img src="{{ $pp->cover_photo_url }}" alt="{{ $pp->title }}" loading="lazy">@else<div style="aspect-ratio:16/10; background:#E6EAF1;"></div>@endif
                    <div class="b">
                        <div style="font-weight:700; font-size:.88rem; color:#0E304B;">{{ $pp->title }}</div>
                        <div style="font-size:.8rem; color:var(--text-muted);">{{ $pp->colony }}@if($pp->price) · ${{ number_format((float) $pp->price) }}@endif</div>
                        @if($op['motivos'])<div style="font-size:.75rem; color:#16a34a; margin:.3rem 0;">{{ implode(' · ', $op['motivos']) }}</div>@endif
                        <div class="mc-btns" style="margin-top:auto; padding-top:.5rem;">
                            <form method="POST" action="{{ route('portal.mi-compra.visitar', $pp) }}" style="flex:1;">@csrf<button class="mc-btn prim" style="width:100%;">Quiero visitarlo</button></form>
                            <a href="{{ $op['url'] }}" target="_blank" rel="noopener" class="mc-btn sec">Ver</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @elseif(! $soloLectura && in_array($stage, ['no_aceptada', 'vencida'], true))
    <div class="mc-card mc-pad" style="margin-top:1rem;">
        <strong style="color:#0E304B;">Te seguimos buscando</strong>
        <p style="color:var(--text-muted); margin-top:.3rem;">Ahora mismo no hay otro inmueble que cuadre con tu búsqueda. Revisa que tu búsqueda esté al día y te avisamos en cuanto llegue algo.</p>
        <div class="mc-btns"><a href="{{ route('portal.dashboard') }}#busqueda" class="mc-btn sec">Revisar mi búsqueda</a></div>
    </div>
    @endif
</div>

{{-- Columna lateral (abajo en celular): el inmueble, el camino completo y el asesor --}}
<div class="mc-side">
    @if($property)
    <div class="mc-card mc-prop">
        @if($property->cover_photo_url)<img src="{{ $property->cover_photo_url }}" alt="{{ $property->title }}">@endif
        <div class="mc-pad" style="padding-top:.8rem;">
            <div style="font-weight:700; color:#0E304B;">{{ $property->title }}</div>
            <div style="font-size:.82rem; color:var(--text-muted);">{{ collect([$property->colony, 'Benito Juárez'])->filter()->unique()->implode(', ') }}</div>
            @if($property->price)<div style="font-weight:700; margin-top:.2rem;">${{ number_format((float) $property->price) }}</div>@endif
            <a href="{{ \App\Support\PortalComprador::urlPublica($property) }}" target="_blank" rel="noopener" style="font-size:.8rem;">Ver el anuncio →</a>
        </div>
    </div>
    @endif

    <div class="mc-card mc-pad">
        <strong style="color:#0E304B;">{{ $soloLectura ? 'El camino' : 'Tu camino' }}</strong>
        <ul class="mc-pasos" style="margin-top:.4rem;">
            @foreach($camino['pasos'] as $k => $p)
                <li class="{{ $p['estado'] }}">
                    <span class="mc-ic {{ $p['estado'] }}">{{ $icono[$p['estado']] ?: $k + 1 }}</span>
                    <div><div class="t">{{ $k + 1 }}. {{ $p['titulo'] }}</div>
                        @if(! in_array($p['estado'], ['bloqueado'], true))<div class="d">{{ $p['detalle'] }}</div>@endif</div>
                </li>
            @endforeach
        </ul>
    </div>

    @if(! empty($asesor['wa']))
    <div class="mc-card mc-pad">
        <div style="font-size:.8rem; color:var(--text-muted);">¿Dudas? Tu asesor</div>
        <div style="font-weight:700; color:#0E304B; margin:.15rem 0 .6rem;">{{ $asesor['nombre'] }}</div>
        <a href="{{ $asesor['wa'] }}" target="_blank" rel="noopener" class="mc-btn sec" style="width:100%;">💬 Escribirle por WhatsApp</a>
    </div>
    @endif
</div>
</div>
@endsection
