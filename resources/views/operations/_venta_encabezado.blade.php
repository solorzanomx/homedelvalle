{{-- Encabezado de la compraventa con el MISMO formato que el trato de renta (2026-12-30): título del inmueble,
     franja de datos (comprador · etapa · firma en notaría · precio) y «Para escriturar te falta» con las mismas piezas
     (.rr-* en hdv-ui.css + partials._trato_falta). Solo lee: VentaPendientes, la oferta aceptada y la operación.
     docs/funcionalidades/trato-venta-formato-renta.md --}}
@php
    $vCompradores = \App\Support\PartesOperacion::compradores($operation, $ofertaAceptada);
    $vFirma = $operation->expected_close_date;
    $vCerrada = $operation->status === 'completed' || $operation->stage === 'cierre';
    $vDias = $vFirma ? (int) now()->startOfDay()->diffInDays($vFirma->copy()->startOfDay(), false) : null;
    $vPrecio = (float) ($ofertaAceptada->precio_ofertado ?? 0) ?: (float) $operation->amount;
    $vApartado = (float) ($ofertaAceptada->monto_apartado ?? 0);

    // «Para escriturar te falta»: desde la oferta aceptada (antes no hay comprador y sería ruido, VentaPendientes::DESDE_ETAPA)
    $vPend = [];
    if (! empty($paraVender) && \App\Support\VentaPendientes::aplicaEnTablero($operation)) {
        $vTono = $vDias !== null && $vDias <= 15 ? 'rojo' : 'ambar';
        foreach ($paraVender as $g) {
            foreach ($g['items'] as $it) {
                if (! $it['ok']) {
                    $vPend[] = [$it['label'], $it['tab'] ? '#tab-' . $it['tab'] : '#panel-trato', $vTono, $it['detalle']];
                }
            }
        }
    }
@endphp
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $operation->property->title ?? 'Venta #' . $operation->id }}</div>
            <div class="ui-franja-sub">Proceso de compraventa · Venta #{{ $operation->id }}</div>
        </div>
        <div class="ui-acciones-franja"><div style="display:flex; gap:0.5rem; align-items:flex-start;">
            <a href="{{ route('operations.edit', $operation) }}" class="btn btn-outline">&#9998; Editar</a>
            <a href="{{ route('operations.index', ['type' => 'venta']) }}" class="btn btn-outline">&#8592; Ventas</a>
            <a href="{{ route('operations.tramites') }}" class="btn btn-outline" title="Todas las ventas en trámite">🗺 Trámites</a>
            @if($operation->status === 'active')
            <details class="hero-mas">
                <summary class="btn btn-outline">Más ▾</summary>
                <form method="POST" action="{{ route('operations.cerrar', $operation->id) }}" class="hero-mas-menu"
                      onsubmit="return confirm('¿Cerrar? Sale del tablero; no se borra.');">
                    @csrf
                    <label class="form-label" style="font-size:.75rem;">¿Por qué se cierra?</label>
                    <select name="motivo" class="form-select" style="width:100%; margin-bottom:.4rem;">
                        @foreach(\App\Http\Controllers\OperationController::MOTIVOS_CIERRE as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                    </select>
                    <input type="text" name="nota" class="form-input" maxlength="500" placeholder="Nota (opcional)" style="width:100%; margin-bottom:.5rem;">
                    <button class="btn btn-sm" style="background:#dc2626; color:#fff; width:100%;">Cerrar operación</button>
                </form>
            </details>
            @endif
        </div></div>
    </div>
</div>

<div class="rr-franja">
    <div class="rr-col">
        <div class="rr-lbl">{{ $vCompradores->count() > 1 ? 'Compradores' : 'Comprador' }}</div>
        <div class="rr-val">{{ $vCompradores->isNotEmpty() ? \App\Support\PartesOperacion::lista($vCompradores) : 'Sin comprador todavía' }}</div>
    </div>
    <div class="rr-col">
        <div class="rr-lbl">Etapa</div>
        <div class="rr-val">{{ $availableStages[$operation->stage] ?? (\App\Models\Operation::STAGES[$operation->stage] ?? $operation->stage) }}</div>
    </div>
    <div class="rr-col">
        <div class="rr-lbl">Firma en notaría</div>
        <div class="rr-val" style="{{ ! $vCerrada && $vDias !== null && $vDias <= 15 && $vPend ? 'color:#b45309;' : '' }}">
            @if($vCerrada) ✓ Firmada{{ $vFirma ? ' ' . $vFirma->format('d/m/Y') : '' }}
            @elseif($vDias === null) Sin fecha
            @elseif($vDias > 0) {{ $vFirma->format('d/m/Y') }} · en {{ $vDias }} {{ $vDias == 1 ? 'día' : 'días' }}
            @elseif($vDias === 0) Hoy
            @else {{ $vFirma->format('d/m/Y') }} · <span style="color:#dc2626;">pasó hace {{ abs($vDias) }} {{ abs($vDias) == 1 ? 'día' : 'días' }}</span>
            @endif
        </div>
    </div>
    <div class="rr-col">
        <div class="rr-lbl">Precio</div>
        <div class="rr-val">@if($vPrecio > 0)${{ number_format($vPrecio, 0) }}@if($vApartado > 0) · <span style="font-weight:500; color:var(--text-muted);">apartado ${{ number_format($vApartado, 0) }}</span>@endif @else — @endif</div>
    </div>
</div>
@include('partials._trato_falta', [
    'id' => 'para-vender',
    'titulo' => 'Para escriturar te falta:',
    'pend' => $vPend,
    'listo' => ! empty($paraVender) && \App\Support\VentaPendientes::aplicaEnTablero($operation) ? '✓ Todo listo para escriturar.' : null,
])
