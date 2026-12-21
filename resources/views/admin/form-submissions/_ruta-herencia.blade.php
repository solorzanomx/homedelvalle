{{-- Ruta de la herencia (RutaHerencia, 2026-12-13, docs/funcionalidades/herencias-seguimiento.md). Ficha del CRM y app. --}}
@php
    $R = \App\Support\RutaHerencia::class;
    $movil = $movil ?? false;
    $paso = $R::paso($lead);
    $datosRuta = $R::datos($lead);
    $intencionRuta = $R::intencion($lead);
    $msgRuta = $R::mensaje($lead, \App\Support\LeadResumen::responsable($lead) ?? auth()->user());
    $telRuta = \App\Support\LeadResumen::tel10($lead->phone);
    $fs = $movil ? '15px' : '.8rem';
    $fsSel = $movil ? '16px' : '.78rem';
    $pasosRuta = $R::pasosPara($lead);
    $rama = $R::rama($lead);
    $alBroker = array_filter([
        $intencionRuta === 'vender' ? 'quieren vender' : null,
        ($datosRuta['de_acuerdo'] ?? null) === 'no' ? 'hay diferencias entre herederos' : null,
        ($datosRuta['discapacidad'] ?? null) === 'si' ? 'hay un heredero con discapacidad (cuidar cómo se protege su parte)' : null,
    ]);
@endphp
<div style="background:#fff;border:1px solid #c7d2fe;border-radius:10px;padding:{{ $movil ? '12px' : '.65rem .8rem' }};font-size:{{ $fs }};color:#1e3a5f;{{ $movil ? 'margin-bottom:10px;' : 'flex-basis:100%;order:2;' }}">
    <div style="font-weight:700;color:#3730a3;margin-bottom:.35rem;">🧭 Ruta de la herencia @if($paso <= 5)<span style="font-weight:600;color:#4f46e5;">· paso {{ $paso }} de 5</span>@else<span style="font-weight:600;color:#15803d;">· {{ $R::marca($lead, 'contrato') ? 'contrató la regularización ✓' : ($R::hayOportunidad($lead) ? 'completa' : 'acompañar') }}</span>@endif
        @if($rama)<span style="font-weight:600;color:#64748b;"> · rama {{ $rama === 'venta' ? 'venta' : 'regularización (no quieren vender)' }}</span>@endif</div>

    <div style="display:flex;gap:.3rem;flex-wrap:wrap;margin-bottom:.45rem;">
        @foreach($pasosRuta as $n => $p)
            @php $omitido = false; @endphp
            <span style="padding:.15rem .5rem;border-radius:999px;font-size:{{ $movil ? '13px' : '.72rem' }};{{ $n === $paso ? 'background:#3B82C4;color:#fff;font-weight:700;' : ($n < $paso && ! $omitido ? 'background:#dcfce7;color:#166534;' : 'background:#f1f5f9;color:#64748b;') }}{{ $omitido ? 'text-decoration:line-through;' : '' }}">{{ $n < $paso && ! $omitido ? '✓' : $n }} {{ $p['titulo'] }}</span>
        @endforeach
    </div>

    @if($paso <= 5)
        <div style="margin-bottom:.4rem;"><strong>Ahora:</strong> {{ $pasosRuta[$paso]['objetivo'] }}</div>
    @endif
    @if($alBroker)
        <div style="margin-bottom:.4rem;color:#b91c1c;"><strong>Pásalo al broker:</strong> {{ implode(' y ', $alBroker) }}.</div>
    @endif

    @if(\App\Support\ConversacionLead::sugerenciaVigente($lead))
        {{-- Ya hay respuesta a lo que contestó (💬 Conversación): no mostrar otro mensaje distinto aquí --}}
        <div style="background:#F0F7FF;border-radius:8px;padding:.5rem .6rem;margin-bottom:.55rem;">✨ La respuesta a lo que contestó ya sigue esta ruta: está en <strong>💬 {{ $movil ? 'Conversación' : 'Respuesta sugerida' }}</strong>.</div>
    @else
    <div style="background:#F0F7FF;border-radius:8px;padding:.5rem .6rem;margin-bottom:.45rem;white-space:pre-line;line-height:1.45;">{{ $msgRuta }}</div>
    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.55rem;">
        <button type="button" class="btn btn-sm btn-outline {{ $movil ? 'blanco' : '' }}" style="{{ $movil ? 'font-size:15px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;' : '' }}" onclick="navigator.clipboard.writeText({{ json_encode($msgRuta) }});this.textContent='✓ Copiado'">Copiar mensaje</button>
        @if($telRuta)
            <a href="https://wa.me/52{{ $telRuta }}?text={{ rawurlencode($msgRuta) }}" target="_blank" rel="noopener" class="btn btn-sm" style="background:#16a34a;color:#fff;{{ $movil ? 'font-size:15px;padding:8px 12px;border-radius:10px;text-decoration:none;' : '' }}">💬 Abrir en WhatsApp</a>
        @endif
    </div>
    @endif

    <form method="POST" action="{{ route('admin.form-submissions.ruta-herencia', $lead) }}" style="display:grid;grid-template-columns:{{ $movil ? '1fr' : 'repeat(auto-fit,minmax(190px,1fr))' }};gap:.4rem;align-items:end;">
        @csrf
        <label style="display:block;">1. ¿Qué quieren hacer?
            <select name="intencion" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
                <option value="">— sin saber —</option>
                @foreach($R::INTENCIONES as $k => $t)<option value="{{ $k }}" @selected($intencionRuta === $k)>{{ $t }}</option>@endforeach
            </select>
        </label>
        @foreach($R::DATOS as $k => $def)
            <label style="display:block;">{{ ($def['pregunta'] ?? true) ? '2.' : '👪' }} {{ $def['dato'] }}
                <select name="datos[{{ $k }}]" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
                    <option value="">— sin saber —</option>
                    @foreach($def['opciones'] as $v => $t)<option value="{{ $v }}" @selected(isset($datosRuta[$k]) && (string) $datosRuta[$k] === (string) $v)>{{ $t }}</option>@endforeach
                </select>
            </label>
        @endforeach
        @if($rama === 'regularizacion')
            <label style="display:block;">Propuesta de regularización (costo de su caso)
                <input type="number" name="monto" min="0" step="100" value="{{ ($lead->payload ?? [])['ruta_herencia']['monto_regularizacion'] ?? '' }}" placeholder="lo que le cotizaste" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
            </label>
        @endif
        @php $inmR = \App\Support\InmuebleLead::get($lead); @endphp
        <label style="display:block;">🏠 Dirección del inmueble <span style="color:#64748b;">(calle y número)</span>
            <input type="text" name="inmueble[calle_numero]" value="{{ $inmR['calle_numero'] ?? '' }}" placeholder="Ej. Av. Cuitláhuac 123" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
        </label>
        <label style="display:block;">Alcaldía
            <select name="inmueble[alcaldia]" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
                <option value="">— sin saber —</option>
                @foreach(\App\Support\InmuebleLead::ALCALDIAS as $a)<option value="{{ $a }}" @selected(($inmR['alcaldia'] ?? '') === $a)>{{ $a }}</option>@endforeach
            </select>
        </label>
        <label style="display:block;">Cuenta catastral <span style="color:#64748b;">(boleta del predial)</span>
            <input type="text" name="inmueble[cuenta]" value="{{ $inmR['cuenta'] ?? '' }}" placeholder="000_000_00" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
        </label>
        <label style="display:block;">¿Cuándo esperan terminar la sucesión?
            <input type="date" name="fin_estimado" value="{{ $R::finEstimado($lead) }}" style="width:100%;font-size:{{ $fsSel }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
        </label>
        <button type="submit" class="btn btn-sm btn-primary" style="{{ $movil ? 'font-size:16px;padding:10px;border-radius:10px;background:#1E3A5F;color:#fff;border:none;' : '' }}">Guardar lo que me dijo</button>
    </form>

    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.5rem;">
        @foreach($R::marcasPara($lead) as $k => $t)
            <form method="POST" action="{{ route('admin.form-submissions.ruta-herencia', $lead) }}">@csrf
                @if($R::marca($lead, $k))
                    <button name="quitar" value="{{ $k }}" class="btn btn-sm btn-outline" style="color:#15803d;{{ $movil ? 'font-size:14px;padding:6px 10px;border:1px solid #bbf7d0;border-radius:10px;background:#f0fdf4;' : '' }}" title="Deshacer">✓ {{ $t }}</button>
                @else
                    <button name="marca" value="{{ $k }}" class="btn btn-sm btn-outline" style="{{ $movil ? 'font-size:14px;padding:6px 10px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;' : '' }}">{{ $t }}</button>
                @endif
            </form>
        @endforeach
    </div>
</div>
