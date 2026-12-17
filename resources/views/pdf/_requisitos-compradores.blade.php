{{--
    Hoja «¿Qué compradores acepta?» (2026-12-11, docs/funcionalidades/compradores-que-acepta.md). Solo el contenido:
    la incluyen la Presentación Inicial (tú), el Paquete de entrega (usted) y el PDF suelto (usted).
    Variables: $rcProp (Property|null), $rcUsted (bool), $rcPresentacion (bool, 2026-12-17: en la Presentación Inicial —primer
    contacto— sin «Falta» junto a cada documento, el bloque de extranjero solo si aplica, sin casillas, y por precio: arriba de
    $4M primero contado y bancario). Fuente única: App\Support\RequisitosCompradores.
--}}
@php
    use App\Support\RequisitosCompradores as RC;
    $rcU = fn (string $t) => ($rcUsted ?? false) ? RC::usted($t) : $t;
    $rcAcepta = $rcProp ? RC::aceptadas($rcProp) : null;
    $rcChk = $rcProp ? RC::checklist($rcProp, array_keys(RC::FORMAS)) : null;
    $rcExt = (bool) ($rcProp?->vendedor_extranjero);
    $rcPres = (bool) ($rcPresentacion ?? false);
    $rcAlto = $rcPres && (float) ($rcProp?->price ?? 0) >= 4000000;   // a este precio, Infonavit/Fovissste solos casi no alcanzan
    $rcFormas = $rcAlto ? array_replace(array_flip(['contado', 'credito_bancario', 'cofinavit']), RC::FORMAS) : RC::FORMAS;
    $rcFormas = array_filter($rcFormas, 'is_array');
    $rcMarca = fn (?bool $ok) => $rcPres || $ok === null ? '' : ($ok ? '<span style="color:#15803d;font-weight:700">✓</span>' : '<span style="color:#b45309;font-weight:700">Falta</span>');
@endphp
<style>
    .rc-t { width:100%; border-collapse:collapse; font-size:8pt; line-height:1.3; margin:2mm 0 2.5mm; }
    .rc-t th { text-align:left; font-size:7.4pt; text-transform:uppercase; letter-spacing:.4px; color:#6b7280; border-bottom:1.5px solid #1e3a5f; padding:1.5mm 2mm; }
    .rc-t td { vertical-align:top; border-bottom:1px solid #e5e7eb; padding:1.4mm 2mm; }
    .rc-t td.rc-n { font-weight:700; color:#1e3a5f; width:22%; }
    .rc-t ul { margin:0; padding-left:3.5mm; }
    .rc-ojo { color:#92400e; font-weight:600; }
    .rc-box { border:1px solid #e5e7eb; border-radius:2.5mm; padding:2.2mm 3.5mm; font-size:8pt; line-height:1.35; margin-bottom:2.2mm; }
    .rc-box.rc-alerta { border:2px solid #b45309; background:#fffbeb; }
    .rc-emb { background:#eff6ff; border-left:3px solid #3b82c4; padding:2.2mm 3.5mm; font-size:8.5pt; line-height:1.4; margin:0 0 2mm; }
    .rc-acepto { font-size:8.5pt; margin-top:2mm; }
    .rc-acepto span { display:inline-block; margin-right:4mm; }
</style>
<p class="rc-emb">{{ $rcAlto ? 'En este rango de precio, la mayoría de los compradores paga de contado o con crédito bancario; Infonavit y Fovissste normalmente entran combinados con un banco (Cofinavit). Aceptar crédito y tener tus papeles listos te abre a la mayor parte de ellos.' : $rcU(RC::EMBUDO) }}</p>
<table class="rc-t">
    <tr><th>Comprador que paga con…</th><th>Cómo le pagan {{ ($rcUsted ?? false) ? 'a usted' : 'a ti' }}</th><th>Qué necesita{{ ($rcUsted ?? false) ? '' : 's' }} tener listo</th></tr>
    @foreach($rcFormas as $rcK => $rcF)
    <tr>
        <td class="rc-n">{{ $rcF['nombre'] }}<div style="font-weight:400;color:#6b7280;font-size:7.2pt;margin-top:.5mm">{{ $rcF['comprador'] }}</div></td>
        @php $rcOjo = $rcAlto && $rcK === 'contado' ? 'Es el cierre más rápido.' : $rcF['ojo']; @endphp
        <td>{{ $rcU($rcF['como_paga']) }}@if($rcOjo)<div class="rc-ojo" style="margin-top:1mm">{{ $rcU($rcOjo) }}</div>@endif</td>
        <td><ul>@foreach(($rcChk['formas'][$rcK]['items'] ?? array_map(fn ($i) => ['texto' => $i[1], 'ok' => null], $rcF['necesitas'])) as $rcI)<li>{{ $rcU($rcI['texto']) }} {!! $rcMarca($rcI['ok']) !!}</li>@endforeach</ul></td>
    </tr>
    @endforeach
</table>
<div class="rc-box">
    <strong style="color:#1e3a5f">Siempre, pague como pague el comprador:</strong>
    @foreach(($rcChk['comunes'] ?? array_map(fn ($i) => ['texto' => $i[1], 'ok' => null], RC::COMUNES)) as $rcI)
        {{ $rcI['texto'] }} {!! $rcMarca($rcI['ok']) !!}@if(! $loop->last) · @endif
    @endforeach
</div>
@if(! $rcPres || $rcExt)
<div class="rc-box {{ $rcExt ? 'rc-alerta' : '' }}">
    <strong style="color:{{ $rcExt ? '#92400e' : '#1e3a5f' }}">{{ $rcExt ? (($rcUsted ?? false) ? '⚠ Usted vive fuera de México:' : '⚠ Vives fuera de México:') : 'Si vive' . (($rcUsted ?? false) ? '' : 's') . ' fuera de México o no tiene' . (($rcUsted ?? false) ? '' : 's') . ' cuenta bancaria en México:' }}</strong>
    para aceptar compradores con Infonavit, Fovissste o Cofinavit necesita{{ ($rcUsted ?? false) ? '' : 's' }}:
    <ul style="margin:1mm 0 0;padding-left:4mm">@foreach(RC::EXTRANJERO as $rcE)<li>{{ $rcU($rcE) }}</li>@endforeach</ul>
</div>
@endif
@if($rcPres)
<p class="rc-acepto">Lo definimos juntos en la visita: con qué compradores quieres trabajar y qué papeles conviene tener listos desde hoy.</p>
@else
<div class="rc-acepto">
    <strong style="color:#1e3a5f">{{ ($rcUsted ?? false) ? 'Acepto compradores con:' : 'Aceptas compradores con:' }}</strong>
    @foreach(RC::FORMAS as $rcK => $rcF)
        <span>{{ $rcAcepta !== null && in_array($rcK, $rcAcepta, true) ? '☑' : '☐' }} {{ $rcF['nombre'] }}</span>
    @endforeach
</div>
@endif
