@extends('layouts.app-sidebar')
@section('title', 'Renta #' . $rental->id)

@section('styles')
.rr-franja { display:grid; grid-template-columns: 1.6fr 1fr 1fr 1.3fr; gap:0; background:var(--card); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:.75rem; }
.rr-col { padding:.65rem .9rem; border-right:1px solid var(--border); }
.rr-col:last-child { border-right:none; }
.rr-lbl { font-size:.66rem; text-transform:uppercase; letter-spacing:.05em; color:var(--text-muted); font-weight:700; }
.rr-val { font-size:.86rem; font-weight:600; margin-top:.1rem; }
.rr-falta { display:flex; flex-wrap:wrap; gap:.4rem; align-items:center; background:#fffbeb; border:1px solid #fde68a; border-radius:var(--radius); padding:.6rem .8rem; margin-bottom:1rem; font-size:.82rem; }
.rr-chip { font-size:.76rem; font-weight:600; padding:.2rem .6rem; border-radius:999px; text-decoration:none; }
.rr-chip.rojo { background:#fee2e2; color:#991b1b; }
.rr-chip.ambar { background:#fef3c7; color:#92400e; }
@media (max-width: 900px) { .rr-franja { grid-template-columns: 1fr 1fr; } .rr-col:nth-child(2) { border-right:none; } }
.rental-layout { display: grid; grid-template-columns: 320px 1fr; gap: 1.5rem; }
.rental-sidebar .card { position: sticky; top: 72px; }

/* Stage progress */
.stage-progress { padding: 1rem 0; }
.stage-progress-bar {
    display: flex; gap: 3px; margin-bottom: 0.5rem;
}
.stage-segment {
    flex: 1; height: 6px; border-radius: 3px; background: var(--border);
    transition: background 0.3s;
}
.stage-segment.completed { background: var(--primary); }
.stage-segment.current { background: var(--primary); opacity: 0.6; }
.stage-current-label {
    font-size: 0.82rem; font-weight: 600; color: var(--text);
    display: flex; align-items: center; gap: 0.4rem;
}
.stage-dot { width: 10px; height: 10px; border-radius: 50%; }

/* Detail rows */
.detail-rows { padding: 0.75rem 0; }
.detail-row { display: flex; justify-content: space-between; padding: 0.4rem 0; font-size: 0.82rem; }
.detail-row .label { color: var(--text-muted); }
.detail-row .value { font-weight: 500; text-align: right; max-width: 60%; }

/* Quick actions */
.quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 0.75rem; }
.quick-actions .btn { justify-content: center; font-size: 0.8rem; padding: 0.5rem 0.75rem; }

/* Timeline */
.timeline { position: relative; padding-left: 24px; }
.timeline::before { content: ''; position: absolute; left: 8px; top: 0; bottom: 0; width: 2px; background: var(--border); }
.timeline-item { position: relative; margin-bottom: 1.25rem; }
.timeline-dot {
    position: absolute; left: -20px; top: 4px; width: 14px; height: 14px; border-radius: 50%;
    border: 2px solid var(--card); z-index: 1;
}
.timeline-content { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 0.75rem 1rem; }
.timeline-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.3rem; }
.timeline-type { font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.timeline-date { font-size: 0.72rem; color: var(--text-muted); }
.timeline-body { font-size: 0.85rem; line-height: 1.5; }
.timeline-meta { font-size: 0.72rem; color: var(--text-muted); margin-top: 0.35rem; }

/* Tabs */
.tab-bar { display: flex; gap: 0; border-bottom: 2px solid var(--border); margin-bottom: 1.25rem; }
.tab-btn { padding: 0.6rem 1.1rem; font-size: 0.85rem; font-weight: 500; color: var(--text-muted); background: none; border: none; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.15s; }
.tab-btn:hover { color: var(--text); }
.tab-btn.active { color: var(--primary); border-bottom-color: var(--primary); }
.tab-content { display: none; }
.tab-content.active { display: block; }

/* Document list */
.doc-item {
    display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem 1rem;
    border: 1px solid var(--border); border-radius: var(--radius); margin-bottom: 0.5rem;
    background: var(--card);
}
.doc-icon { font-size: 1.5rem; flex-shrink: 0; }
.doc-info { flex: 1; overflow: hidden; }
.doc-name { font-size: 0.85rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.doc-meta { font-size: 0.72rem; color: var(--text-muted); }
.doc-actions { display: flex; gap: 0.25rem; flex-shrink: 0; }

/* Stage change form */
.stage-change-form { display: flex; gap: 0.5rem; align-items: flex-end; }
.stage-change-form .form-group { margin-bottom: 0; flex: 1; }

@media (max-width: 1024px) { .rental-layout { grid-template-columns: 1fr; } .rental-sidebar .card { position: static; } }

@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $rental->property->title ?? 'Renta #' . $rental->id }}</div>
            <div class="ui-franja-sub">Proceso de arrendamiento</div>
        </div>
        <div class="ui-acciones-franja"><div style="display:flex; gap:0.5rem;">
        <a href="{{ route('rentals.edit', $rental) }}" class="btn btn-outline">&#9998; Editar</a>
        <a href="{{ route('rentals.index') }}" class="btn btn-outline">&#8592; Rentas</a>
    </div></div>
    </div>
</div>

{{-- Franja "qué le falta para entregar" + cobros (docs/funcionalidades/trato-renta-pendientes-y-cobros.md) --}}
@php
    $RR = \App\Support\RentaResumen::class;
    $pend = $RR::pendientes($rental);
    $dias = $RR::diasParaEntrega($rental);
    $cob = $RR::cobros($rental);
@endphp
<div class="rr-franja">
    <div class="rr-col">
        <div class="rr-lbl">Inquilino</div>
        <div class="rr-val">{{ $RR::inquilino($rental) ?? 'Sin inquilino' }}</div>
    </div>
    <div class="rr-col">
        <div class="rr-lbl">Etapa</div>
        <div class="rr-val">{{ \App\Models\RentalProcess::STAGES[$rental->stage] ?? $rental->stage }}</div>
    </div>
    @php $rrVigente = ! in_array($rental->stage, \App\Support\RentaResumen::ANTES_DE_ENTREGAR, true); @endphp
    @if($rrVigente)
    {{-- Renta ya entregada o vigente (p. ej. una renta de años atrás registrada en Activo): la entrega y su dinero ya no aplican, lo que importa es el vencimiento --}}
    <div class="rr-col">
        <div class="rr-lbl">Contrato vence</div>
        @php $rrVence = $rental->lease_end_date ? (int) now()->startOfDay()->diffInDays($rental->lease_end_date, false) : null; @endphp
        <div class="rr-val" style="{{ $rrVence !== null && $rrVence <= 60 ? 'color:#b45309;' : '' }}">
            @if($rrVence === null) Sin fecha @elseif($rrVence >= 0) {{ $rental->lease_end_date->format('d/m/Y') }} · en {{ $rrVence }} {{ $rrVence == 1 ? 'día' : 'días' }} @else {{ $rental->lease_end_date->format('d/m/Y') }} · vencido @endif
        </div>
    </div>
    <div class="rr-col">
        <div class="rr-lbl">Renta mensual</div>
        <div class="rr-val">{{ $rental->monthly_rent ? '$' . number_format((float) $rental->monthly_rent, 0) : '—' }}</div>
    </div>
    @else
    <div class="rr-col">
        <div class="rr-lbl">Entrega</div>
        <div class="rr-val" style="{{ $dias !== null && $dias <= 7 && $pend ? 'color:#b45309;' : '' }}">
            @php $rrEntrega = $rental->fechaDeEntrega(); @endphp
            @if($rental->entregado_at) ✓ Entregado {{ $rrEntrega?->format('d/m/Y') }} @elseif($dias === null) Sin fecha @elseif($dias > 0) {{ $rrEntrega->format('d/m/Y') }} · en {{ $dias }} {{ $dias == 1 ? 'día' : 'días' }} @elseif($dias === 0) Hoy @else {{ $rrEntrega->format('d/m/Y') }} @endif
        </div>
    </div>
    <div class="rr-col">
        <div class="rr-lbl">Dinero de la entrega</div>
        <div class="rr-val">@if($cob['pactado'] > 0)${{ number_format($cob['recibido'], 0) }} de ${{ number_format($cob['pactado'], 0) }}@if($cob['falta'] > 0) · <span style="color:#dc2626;">faltan ${{ number_format($cob['falta'], 0) }}</span>@else · <span style="color:#15803d;">completo</span>@endif @else — @endif</div>
    </div>
    @endif
</div>
@if($pend)
<div class="rr-falta">
    <strong>Para entregar te falta:</strong>
    @foreach($pend as [$txt, $dest, $tono])
        @if(str_starts_with($dest, '#tab-'))
        <a href="javascript:void(0)" onclick="switchTab('{{ substr($dest, 5) }}'); document.querySelector('.tab-bar').scrollIntoView({behavior:'smooth'});" class="rr-chip {{ $tono }}">{{ $txt }}</a>
        @else
        <a href="{{ $dest }}" class="rr-chip {{ $tono }}">{{ $txt }}</a>
        @endif
    @endforeach
</div>
@elseif(in_array($rental->stage, \App\Support\RentaResumen::ANTES_DE_ENTREGAR, true))
<div class="rr-falta" style="background:#f0fdf4;border-color:#bbf7d0;"><strong style="color:#166534;">✓ Todo listo para entregar.</strong></div>
@endif

<div class="rental-layout">
    {{-- LEFT: Sidebar --}}
    <div class="rental-sidebar">
        <div class="card">
            <div class="card-body">
                {{-- Stage Progress --}}
                <div class="stage-progress">
                    @php
                        $stageKeys = array_keys(\App\Models\RentalProcess::STAGES);
                        $currentIdx = array_search($rental->stage, $stageKeys);
                    @endphp
                    <div class="stage-progress-bar">
                        @foreach($stageKeys as $i => $sk)
                            <div class="stage-segment {{ $i < $currentIdx ? 'completed' : ($i === $currentIdx ? 'current' : '') }}"></div>
                        @endforeach
                    </div>
                    <div class="stage-current-label">
                        <span class="stage-dot" style="background: {{ $rental->stage_color }};"></span>
                        {{ $rental->stage_label }}
                    </div>
                </div>

                {{-- Quick Stage Change --}}
                <form method="POST" action="{{ route('rentals.update-stage', $rental->id) }}" class="stage-change-form" style="margin-bottom:1rem;">
                    @csrf @method('PATCH')
                    <div class="form-group">
                        <label class="form-label" style="font-size:0.75rem;">Cambiar etapa</label>
                        <select name="stage" class="form-select" style="font-size:0.82rem;">
                            @foreach(\App\Models\RentalProcess::STAGES as $sk => $sl)
                                <option value="{{ $sk }}" {{ $rental->stage === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary" style="margin-bottom:0;">Cambiar</button>
                </form>

                {{-- Administración de renta: decide si el trato se cierra solo al llegar a Entrega
                     (sin administración) o si el Portal del inquilino sigue activo durante toda la
                     vigencia del contrato (con administración) — ver CloseCompletedRentals. --}}
                <form method="POST" action="{{ route('rentals.management.toggle', $rental->id) }}" style="margin-bottom:1rem;border-top:1px solid var(--border);padding-top:.75rem;" onsubmit="return confirm('{{ $rental->management_contracted ? '¿Quitar la administración de renta? El trato se cerrará automáticamente unos días después de la entrega.' : '¿Marcar que el propietario contrató administración de renta? El Portal del inquilino seguirá activo durante toda la vigencia del contrato.' }}')">
                    @csrf
                    <input type="hidden" name="contracted" value="{{ $rental->management_contracted ? 0 : 1 }}">
                    <label style="font-size:.75rem;color:var(--text-muted);display:block;margin-bottom:.3rem;">Administración de renta</label>
                    <button type="submit" class="btn btn-sm {{ $rental->management_contracted ? 'btn-primary' : 'btn-outline' }}" style="width:100%;">
                        {{ $rental->management_contracted ? '✅ Contratada — Portal activo todo el contrato' : '◻ No contratada — se cierra solo tras la entrega' }}
                    </button>
                </form>

                {{-- Detail Rows --}}
                <div class="detail-rows" style="border-top:1px solid var(--border);">
                    @if($rental->property)
                    <div class="detail-row">
                        <span class="label">Propiedad</span>
                        <span class="value"><a href="{{ route('properties.show', $rental->property_id) }}" style="color:var(--primary);">{{ Str::limit($rental->property->title, 25) }}</a></span>
                    </div>
                    @endif
                    @if($rental->ownerClient)
                    <div class="detail-row">
                        <span class="label">Propietario</span>
                        <span class="value"><a href="{{ route('clients.show', $rental->owner_client_id) }}" style="color:var(--primary);">{{ $rental->ownerClient->name }}</a></span>
                    </div>
                    @endif
                    @if($rental->tenantClient)
                    <div class="detail-row">
                        <span class="label">Inquilino</span>
                        <span class="value"><a href="{{ route('clients.show', $rental->tenant_client_id) }}" style="color:var(--primary);">{{ \App\Support\RentaResumen::inquilino($rental) }}</a></span>
                    </div>
                    @endif
                    @if($rental->broker)
                    <div class="detail-row">
                        <span class="label">Broker</span>
                        <span class="value">{{ $rental->broker->name }}</span>
                    </div>
                    @endif
                    @if($rental->monthly_rent)
                    <div class="detail-row">
                        <span class="label">Renta Mensual</span>
                        <span class="value">{{ $rental->currency ?? 'MXN' }} ${{ number_format($rental->monthly_rent, 0) }}</span>
                    </div>
                    @endif
                    @if($rental->deposit_amount)
                    <div class="detail-row">
                        <span class="label">Deposito</span>
                        <span class="value">${{ number_format($rental->deposit_amount, 0) }}</span>
                    </div>
                    @endif
                    @if($rental->guarantee_type)
                    <div class="detail-row">
                        <span class="label">Garantia</span>
                        <span class="value">{{ $rental->guarantee_type_label }}</span>
                    </div>
                    @endif
                    @if($rental->commission_amount || $rental->commission_percentage)
                    <div class="detail-row">
                        <span class="label">Comision</span>
                        <span class="value">
                            @if($rental->commission_amount) ${{ number_format($rental->commission_amount, 0) }} @endif
                            @if($rental->commission_percentage) ({{ $rental->commission_percentage }}%) @endif
                        </span>
                    </div>
                    @endif
                    @if($rental->lease_start_date)
                    <div class="detail-row">
                        <span class="label">Inicio del contrato</span>
                        <span class="value">{{ $rental->lease_start_date->format('d/m/Y') }}</span>
                    </div>
                    @endif
                    {{-- 🔑 Entrega de llaves (2026-12-30): puede ser antes del inicio del contrato (días de gracia) --}}
                    @php $gracia = $rental->diasDeGracia(); @endphp
                    <div style="margin:.5rem 0;padding:.6rem .7rem;border:1px solid var(--border);border-radius:8px;background:{{ $rental->entregado_at ? 'rgba(16,185,129,.06)' : 'transparent' }};">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;">
                            <span style="font-size:.78rem;font-weight:700;">🔑 Entrega de llaves</span>
                            @if($rental->entregado_at)
                                <span class="badge badge-green">Entregado {{ $rental->fecha_entrega?->format('d/m/Y') ?? $rental->entregado_at->format('d/m/Y') }}</span>
                            @endif
                        </div>
                        @if($gracia > 0)
                            <div style="font-size:.76rem;color:var(--text-muted);margin-top:.25rem;">{{ $gracia }} {{ $gracia === 1 ? 'día' : 'días' }} de gracia: el contrato corre desde el {{ $rental->lease_start_date->format('d/m/Y') }}.</div>
                        @elseif(! $rental->fecha_entrega)
                            <div style="font-size:.76rem;color:var(--text-muted);margin-top:.25rem;">Si se entrega antes de que empiece el contrato, anota aquí la fecha.</div>
                        @endif
                        <form method="POST" action="{{ route('rentals.entrega', $rental->id) }}" style="display:flex;gap:.35rem;align-items:center;margin-top:.45rem;flex-wrap:wrap;">
                            @csrf
                            <input type="date" name="fecha_entrega" class="form-input" value="{{ $rental->fecha_entrega?->format('Y-m-d') }}" style="flex:1;min-width:130px;padding:.3rem .45rem;font-size:.8rem;">
                            <button type="submit" name="accion" value="guardar" class="btn btn-sm btn-outline">Guardar</button>
                            @if(! $rental->entregado_at)
                                <button type="submit" name="accion" value="hoy" class="btn btn-sm btn-primary">✓ Se entregó hoy</button>
                            @else
                                <button type="submit" name="accion" value="deshacer" class="btn btn-sm btn-outline" style="font-size:.72rem;" onclick="return confirm('¿Quitar la marca de entregado?')">Deshacer</button>
                            @endif
                        </form>
                    </div>
                    @if($rental->lease_end_date)
                    <div class="detail-row">
                        <span class="label">Fin</span>
                        <span class="value">
                            {{ $rental->lease_end_date->format('d/m/Y') }}
                            @if($rental->days_until_expiration !== null)
                                @if($rental->is_expired)
                                    <span class="badge badge-red" style="margin-left:3px;">Vencido</span>
                                @elseif($rental->days_until_expiration <= 30)
                                    <span class="badge badge-yellow" style="margin-left:3px;">{{ $rental->days_until_expiration }}d</span>
                                @endif
                            @endif
                        </span>
                    </div>
                    @endif
                    @if($rental->lease_duration_months)
                    <div class="detail-row">
                        <span class="label">Duracion</span>
                        <span class="value">{{ $rental->lease_duration_months }} meses</span>
                    </div>
                    @endif
                    <div class="detail-row">
                        <span class="label">Creado</span>
                        <span class="value">{{ $rental->created_at->format('d/m/Y') }}</span>
                    </div>
                </div>

                @if($rental->notes)
                <div style="border-top:1px solid var(--border); padding-top:0.75rem; margin-top:0.25rem;">
                    <div style="font-size:0.75rem; font-weight:600; color:var(--text-muted); margin-bottom:0.25rem;">NOTAS</div>
                    <div style="font-size:0.82rem; line-height:1.5;">{!! \App\Helpers\MentionHelper::render($rental->notes) !!}</div>
                </div>
                @endif

                {{-- Stats --}}
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.5rem; padding-top:0.75rem; border-top:1px solid var(--border); text-align:center; margin-top:0.75rem;">
                    <div>
                        <div style="font-size:1.1rem; font-weight:700;">{{ $rental->documents->count() }}</div>
                        <div style="font-size:0.7rem; color:var(--text-muted);">Docs</div>
                    </div>
                    <div>
                        <div style="font-size:1.1rem; font-weight:700;">{{ $rental->tasks->count() }}</div>
                        <div style="font-size:0.7rem; color:var(--text-muted);">Tareas</div>
                    </div>
                    <div>
                        <div style="font-size:1.1rem; font-weight:700;">{{ $rental->stageLogs->count() }}</div>
                        <div style="font-size:0.7rem; color:var(--text-muted);">Cambios</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- RIGHT: Tabs --}}
    <div>
        {{-- Cobros de la entrega --}}
        <div class="card" id="cobros" style="margin-bottom:1rem;">
            <div class="card-body" style="padding:.9rem 1rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem;">
                    <strong style="font-size:.88rem;">💵 Cobros de la entrega</strong>
                    <span style="font-size:.75rem;color:var(--text-muted);">Depósito y primer mes; el apartado se toma a cuenta. Cada cobro genera su recibo (lo ven ambas partes en su Portal).</span>
                </div>
                @if($cob['pactado'] > 0)
                <table style="width:100%;font-size:.8rem;border-collapse:collapse;">
                    <tr style="color:var(--text-muted);font-size:.7rem;text-transform:uppercase;"><td>Concepto</td><td style="text-align:right;">Pactado</td><td style="text-align:right;">Recibido</td></tr>
                    @foreach($cob['lineas'] as [$c, $pac, $rec])
                    <tr style="border-top:1px solid var(--border);"><td style="padding:.3rem 0;">{{ $c }}</td><td style="text-align:right;">{{ $pac > 0 ? '$' . number_format($pac, 0) : '' }}</td><td style="text-align:right;">${{ number_format($rec, 0) }}</td></tr>
                    @endforeach
                    @if($cob['apartado'] > 0)
                    <tr style="border-top:1px solid var(--border);"><td style="padding:.3rem 0;">Apartado (a cuenta)</td><td></td><td style="text-align:right;">${{ number_format($cob['apartado'], 0) }}</td></tr>
                    @endif
                    <tr style="border-top:2px solid var(--border);font-weight:700;"><td style="padding:.35rem 0;">Total</td><td style="text-align:right;">${{ number_format($cob['pactado'], 0) }}</td><td style="text-align:right;">${{ number_format($cob['recibido'], 0) }}</td></tr>
                </table>
                <div style="font-size:.82rem;font-weight:700;margin-top:.35rem;color:{{ $cob['falta'] > 0 ? '#dc2626' : '#15803d' }};">{{ $cob['falta'] > 0 ? 'Faltan $' . number_format($cob['falta'], 0) . ' por recibir' : '✓ Completo' }}</div>
                @else
                <div style="font-size:.8rem;color:#92400e;">Captura la renta mensual y el depósito (✎ Editar) o fija la garantía como depósito en la pestaña Investigación.</div>
                @endif

                @if($rental->cobros->isNotEmpty())
                <div style="margin-top:.6rem;display:flex;flex-direction:column;gap:.3rem;">
                    @foreach($rental->cobros as $co)
                    <div style="display:flex;align-items:center;gap:.5rem;font-size:.78rem;padding:.35rem .5rem;border:1px solid var(--border);border-radius:6px;">
                        <span style="flex:1;">{{ $co->fecha->format('d/m/Y') }} · <strong>${{ number_format((float) $co->monto, 0) }}</strong> · {{ \App\Models\RentalCobro::CONCEPTOS[$co->concepto] ?? $co->concepto }} · {{ \App\Models\RentalCobro::METODOS[$co->metodo] ?? $co->metodo }} · recibe {{ mb_strtolower(\App\Models\RentalCobro::RECIBE[$co->recibe] ?? $co->recibe) }}@if($co->nota) · {{ $co->nota }}@endif</span>
                        <a href="{{ route('rentals.cobros.recibo', [$rental, $co]) }}" target="_blank" class="btn btn-sm btn-outline" style="font-size:.7rem;">Recibo</a>
                        {{-- 📎 Comprobante de la transferencia o depósito (2026-12-30) --}}
                        @if($co->comprobante)
                            <a href="{{ route('rentals.cobros.comprobante.ver', [$rental, $co]) }}" target="_blank" class="btn btn-sm btn-outline" style="font-size:.7rem;color:#15803d;" title="{{ $co->comprobante->file_name }}">🧾 Comprobante</a>
                        @endif
                        <form method="POST" action="{{ route('rentals.cobros.comprobante', [$rental, $co]) }}" enctype="multipart/form-data" style="margin:0;">
                            @csrf
                            <label class="btn btn-sm btn-outline" style="font-size:.7rem;cursor:pointer;margin:0;" title="{{ $co->comprobante ? 'Reemplazar el comprobante' : 'Subir el comprobante de la transferencia o depósito' }}">
                                {{ $co->comprobante ? '↻' : '📎 Subir comprobante' }}
                                <input type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png,.heic,.webp" style="display:none;" onchange="if(this.files.length){this.closest('label').firstChild.textContent='Subiendo…';this.form.submit();}">
                            </label>
                        </form>
                        <form method="POST" action="{{ route('rentals.cobros.destroy', [$rental, $co]) }}" onsubmit="return confirm('¿Eliminar este cobro, su recibo y su comprobante?');" style="margin:0;">@csrf @method('DELETE')<button class="btn btn-sm btn-outline" style="font-size:.7rem;color:#dc2626;">✕</button></form>
                    </div>
                    @endforeach
                </div>
                @endif

                <details style="margin-top:.6rem;" {{ $cob['falta'] > 0 && $rental->cobros->isEmpty() ? '' : '' }}>
                    <summary style="cursor:pointer;font-size:.8rem;font-weight:700;color:var(--primary);">+ Registrar cobro</summary>
                    <form method="POST" action="{{ route('rentals.cobros.store', $rental) }}" enctype="multipart/form-data" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end;margin-top:.5rem;">
                        @csrf
                        <label style="font-size:.72rem;">Concepto<br><select name="concepto" class="form-input" style="font-size:.8rem;">@foreach(\App\Models\RentalCobro::CONCEPTOS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                        <label style="font-size:.72rem;">Monto<br><input type="number" name="monto" step="0.01" min="1" required class="form-input" style="width:120px;font-size:.8rem;" value="{{ $cob['falta'] > 0 ? $cob['falta'] : '' }}"></label>
                        <label style="font-size:.72rem;">Fecha<br><input type="date" name="fecha" required class="form-input" style="font-size:.8rem;" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}"></label>
                        <label style="font-size:.72rem;">Forma de pago<br><select name="metodo" class="form-input" style="font-size:.8rem;">@foreach(\App\Models\RentalCobro::METODOS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                        <label style="font-size:.72rem;">Lo recibe<br><select name="recibe" class="form-input" style="font-size:.8rem;">@foreach(\App\Models\RentalCobro::RECIBE as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
                        <label style="font-size:.72rem;flex:1;min-width:160px;">Nota (opcional)<br><input type="text" name="nota" maxlength="255" class="form-input" style="font-size:.8rem;" placeholder="Ej. referencia de la transferencia"></label>
                        <label style="font-size:.72rem;min-width:180px;">Comprobante (opcional)<br><input type="file" name="comprobante" accept=".pdf,.jpg,.jpeg,.png,.heic,.webp" class="form-input" style="font-size:.75rem;"></label>
                        <button class="btn btn-sm btn-primary">Registrar y generar recibo</button>
                    </form>
                </details>
            </div>
        </div>
        <div class="tab-bar">
            <button class="tab-btn active" onclick="switchTab('timeline')">Timeline</button>
            <button class="tab-btn" onclick="switchTab('documents')">Documentos ({{ $rental->documents->count() }})</button>
            <button class="tab-btn" onclick="switchTab('investigacion')" style="{{ $rental->stage === 'investigacion' ? 'color:var(--primary);font-weight:600;' : '' }}">
                Investigación
                @if($rental->investigation?->owner_decision === 'approved')
                    <span style="background:#dcfce7;color:#166534;font-size:.65rem;font-weight:700;padding:.1rem .35rem;border-radius:10px;margin-left:.3rem;">Aprobado</span>
                @elseif($rental->investigation?->owner_decision === 'declined')
                    <span style="background:#fee2e2;color:#991b1b;font-size:.65rem;font-weight:700;padding:.1rem .35rem;border-radius:10px;margin-left:.3rem;">Declinado</span>
                @elseif($rental->investigation?->visible_to_owner)
                    <span style="background:#fef3c7;color:#92400e;font-size:.65rem;font-weight:700;padding:.1rem .35rem;border-radius:10px;margin-left:.3rem;">Pendiente</span>
                @endif
            </button>
            <button class="tab-btn" onclick="switchTab('poliza')">Poliza</button>
            <button class="tab-btn" onclick="switchTab('contracts')">Contratos ({{ $rental->contracts->count() }})</button>
            <button class="tab-btn" onclick="switchTab('tasks')">Tareas ({{ $rental->tasks->count() }})</button>
        </div>

        {{-- TAB: Timeline --}}
        <div class="tab-content active" id="tab-timeline">
            @if($timeline->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                    <p style="font-size:2rem; margin-bottom:0.5rem;">&#128221;</p>
                    <p>Sin actividad registrada.</p>
                </div>
            @else
                <div class="timeline">
                    @foreach($timeline as $event)
                    <div class="timeline-item">
                        <div class="timeline-dot" style="background: {{ $event['color'] }};"></div>
                        <div class="timeline-content">
                            <div class="timeline-header">
                                <span class="timeline-type" style="color: {{ $event['color'] }};">{{ $event['type_label'] }}</span>
                                <span class="timeline-date">{{ $event['date']->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="timeline-body">{!! $event['body'] !!}</div>
                            @if(!empty($event['meta']))
                            <div class="timeline-meta">{!! $event['meta'] !!}</div>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- TAB: Investigación de candidato --}}
        <div class="tab-content" id="tab-investigacion">
            @include('rentals._guarantee_route', ['rental' => $rental])
            @include('rentals._co_tenant', ['rental' => $rental])
            {{-- 🪪 INE en la Lista Nominal: inquilino, co-arrendatario, obligado y aval (2026-12-29) --}}
            @foreach(array_filter([['Inquilino', $rental->tenantClient], ['Co-arrendatario', $rental->coTenant], ['Obligado solidario', $rental->obligado]], fn($x) => $x[1]) as [$papel, $pers])
                @include('partials._verificar_ine', ['persona' => $pers, 'tipo' => 'client', 'quien' => $papel . ': ' . $pers->name, 'rental' => $rental])
            @endforeach
            @if($rental->avales->first())
                @include('partials._verificar_ine', ['persona' => $rental->avales->first(), 'tipo' => 'aval', 'quien' => 'Aval: ' . $rental->avales->first()->name, 'rental' => $rental])
            @endif

        @php
            $inv = $rental->investigation;
            // Lo que el inquilino llenó en su Portal: prellena lo vacío para que aquí solo se COMPRUEBE (2026-12-27)
            $decl = \App\Models\TenantInvestigation::declarado($inv?->tenantClient ?? $rental->tenantClient);
            $invVal = fn(string $k) => ($inv?->{$k} !== null && $inv?->{$k} !== '') ? $inv->{$k} : ($decl[$k] ?? null);
            $delPortal = fn(string $k) => (($inv?->{$k} === null || $inv?->{$k} === '') && isset($decl[$k]))
                ? '<p class="form-hint" style="color:#2563eb;">📝 Lo llenó en su Portal: compruébalo</p>' : '';
        @endphp

        {{-- Apartado --}}
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header"><h3>Apartado</h3></div>
            <div class="card-body">
                @if($rental->apartado_amount)
                    @php
                        $recibo = $rental->documents->where('category', 'recibo_apartado')->sortByDesc('created_at')->first();
                        // ¿Se editó el nombre/datos del propietario o del inquilino DESPUÉS de generar este
                        // recibo? Si sí, lo que está en el PDF ya no coincide con lo que hay en el sistema —
                        // es justo el caso real que generó este candado (hallazgo 2026-10-03: recibo con el
                        // nombre viejo del propietario, enviado sin darse cuenta de que los datos habían
                        // cambiado).
                        $datosDesactualizados = $recibo && (
                            ($rental->ownerClient && $rental->ownerClient->updated_at->gt($recibo->created_at)) ||
                            ($rental->tenantClient && $rental->tenantClient->updated_at->gt($recibo->created_at))
                        );
                        $ultimoEnvio = \App\Models\Message::where('trackable_type', \App\Models\RentalProcess::class)
                            ->where('trackable_id', $rental->id)
                            ->where('channel', 'email')
                            ->whereNotNull('sent_at')
                            ->latest('sent_at')->first();
                    @endphp
                    <div style="display:flex;flex-wrap:wrap;gap:1.5rem;margin-bottom:.75rem;">
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Monto</div><div style="font-weight:600;">${{ number_format($rental->apartado_amount, 2) }} MXN</div></div>
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Fecha</div><div style="font-weight:600;">{{ $rental->apartado_paid_at?->format('d/m/Y') }}</div></div>
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Forma de pago</div><div style="font-weight:600;">{{ \App\Models\RentalProcess::APARTADO_PAYMENT_METHODS[$rental->apartado_payment_method] ?? '—' }}</div></div>
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Fecha límite para formalizar</div><div style="font-weight:600;">{{ $rental->apartado_deadline?->format('d/m/Y') ?? '—' }}</div></div>
                    </div>
                    @if($rental->apartado_notes)
                    <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:.75rem;">{{ $rental->apartado_notes }}</p>
                    @endif

                    <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.6rem;">
                        @if($ultimoEnvio)
                            ✉️ Enviado el <strong>{{ $ultimoEnvio->sent_at->format('d/m/Y H:i') }}</strong> a {{ $rental->tenantClient?->email }}
                            @if($recibo && ($ultimoEnvio->metadata['document_id'] ?? null) !== $recibo->id)
                                <span style="color:#92400e;"> — era una versión anterior del recibo, no esta</span>
                            @endif
                        @else
                            ⚪ Este recibo todavía no se ha enviado por correo.
                        @endif
                    </div>

                    @if($datosDesactualizados)
                    <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:8px;padding:.6rem .85rem;font-size:.8rem;margin-bottom:.75rem;">
                        ⚠ Los datos del propietario o del inquilino se editaron <strong>después</strong> de generar este recibo — es muy probable que ya no coincida (ej. el nombre legal). <strong>Regénéralo antes de enviarlo.</strong>
                    </div>
                    @endif

                    @if($recibo)
                    <div x-data="{ revisado: false }">
                        <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;">
                            <a href="{{ route('documents.download', $recibo->id) }}" class="btn btn-sm btn-outline" target="_blank" @click="revisado = true">📄 Ver recibo</a>
                            <form method="POST" action="{{ route('rentals.apartado.regenerate', $rental->id) }}" onsubmit="return confirm('¿Regenerar el recibo con los datos actuales del propietario/inquilino? Queda como una versión nueva, no borra la anterior.')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline">🔄 Regenerar</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route('rentals.apartado.send-email', $rental->id) }}" style="margin-top:.6rem;">
                            @csrf
                            <label style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;color:var(--text-muted);margin-bottom:.4rem;">
                                <input type="checkbox" x-model="revisado">
                                Ya abrí y revisé el recibo (nombre, monto y fecha correctos) — no se ha editado nada desde entonces.
                            </label>
                            <button type="submit" class="btn btn-sm btn-primary" :disabled="! revisado" :style="! revisado ? 'opacity:.5;cursor:not-allowed;' : ''">✉️ {{ $ultimoEnvio ? 'Reenviar' : 'Enviar' }} por correo</button>
                        </form>
                    </div>
                    @endif
                @else
                    @php $comprobanteApartado = $rental->documents->where('category', 'comprobante_apartado')->sortByDesc('created_at')->first(); @endphp
                    @if($comprobanteApartado)
                    <div style="display:flex;align-items:center;gap:.75rem;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:.75rem 1rem;margin-bottom:1rem;">
                        @if(in_array($comprobanteApartado->mime_type, ['image/jpeg','image/jpg','image/png']))
                        <a href="{{ route('documents.download', $comprobanteApartado->id) }}" target="_blank">
                            <img src="{{ route('documents.preview', ['document' => $comprobanteApartado->id, 'thumb' => 1]) }}" style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                        </a>
                        @endif
                        <div style="flex:1;">
                            <div style="font-size:.82rem;font-weight:600;">📎 El cliente subió su comprobante de depósito</div>
                            <div style="font-size:.72rem;color:var(--text-muted);">{{ $comprobanteApartado->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                        <a href="{{ route('documents.download', $comprobanteApartado->id) }}" target="_blank" class="btn btn-sm btn-outline">Ver comprobante</a>
                    </div>
                    <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:.85rem;">Revisa el comprobante y confirma el apartado para generar el recibo antes de iniciar la investigación.</p>
                    @else
                    <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:.85rem;">El cliente aún no ha subido su comprobante de depósito. Puedes registrar el apartado de todos modos si ya te confirmó el pago por otro medio.</p>
                    @endif
                    {{-- Hallazgo 2026-10-03: este único submit confirmaba el apartado como recibido Y
                         generaba el recibo a la vez — un asesor que solo quería ver cómo quedaba el
                         documento (sin haber recibido el depósito todavía) terminó marcando "Apartado"
                         como hecho en el camino del inquilino (Portal), sin que el dinero hubiera
                         llegado. "Vista previa" nunca confirma nada (siempre disponible); el botón que
                         SÍ confirma pide marcar antes que el depósito ya se recibió de verdad. --}}
                    <form method="POST" action="{{ route('rentals.apartado.store', $rental->id) }}" x-data="{ confirmado: false }">
                        @csrf
                        <div style="display:flex;gap:.65rem;flex-wrap:wrap;align-items:flex-end;">
                            <div class="form-group" style="margin:0;min-width:140px;">
                                <label class="form-label" style="font-size:.72rem;">Monto *</label>
                                <input type="number" step="0.01" min="0" name="apartado_amount" class="form-input" required>
                            </div>
                            <div class="form-group" style="margin:0;min-width:150px;">
                                <label class="form-label" style="font-size:.72rem;">Fecha *</label>
                                <input type="date" name="apartado_paid_at" class="form-input" value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="form-group" style="margin:0;min-width:150px;">
                                <label class="form-label" style="font-size:.72rem;">Fecha límite para formalizar *</label>
                                <input type="date" name="apartado_deadline" class="form-input" required>
                            </div>
                            <div class="form-group" style="margin:0;min-width:150px;">
                                <label class="form-label" style="font-size:.72rem;">Forma de pago</label>
                                <select name="apartado_payment_method" class="form-select">
                                    <option value="">— Seleccionar —</option>
                                    @foreach(\App\Models\RentalProcess::APARTADO_PAYMENT_METHODS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group" style="margin:.65rem 0 0;">
                            <label class="form-label" style="font-size:.72rem;">Notas (opcional)</label>
                            <textarea name="apartado_notes" class="form-textarea" rows="2"></textarea>
                        </div>
                        <button type="submit" formaction="{{ route('rentals.apartado.preview', $rental->id) }}" formtarget="_blank" class="btn btn-outline" style="margin-top:.75rem;">👁 Vista previa (no confirma nada)</button>
                        <label style="display:flex;align-items:center;gap:.4rem;font-size:.78rem;color:var(--text-muted);margin-top:.75rem;">
                            <input type="checkbox" x-model="confirmado">
                            Confirmo que este depósito <strong>ya se recibió</strong> — esto se verá como completado en el Portal del inquilino.
                        </label>
                        <button type="submit" class="btn btn-primary" style="margin-top:.5rem;" :disabled="! confirmado" :style="! confirmado ? 'opacity:.5;cursor:not-allowed;' : ''">✅ Confirmar apartado y generar recibo</button>
                        <p style="font-size:.72rem;color:var(--text-muted);margin-top:.4rem;">La vista previa abre el PDF con estos mismos datos en una pestaña nueva, sin confirmar el apartado todavía.</p>
                    </form>
                @endif
            </div>
        </div>

        {{-- Cuota de investigación --}}
        <div class="card" style="margin-bottom:1.25rem;">
            <div class="card-header"><h3>Cuota de Investigación</h3></div>
            <div class="card-body">
                @if($rental->investigacion_amount)
                    @php $reciboInv = $rental->documents->where('category', 'recibo_investigacion')->sortByDesc('created_at')->first(); @endphp
                    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.75rem;">
                        <span style="width:8px;height:8px;border-radius:50%;background:var(--success);"></span>
                        <span style="font-size:.85rem;font-weight:600;">Pagada</span>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;gap:1.5rem;margin-bottom:.75rem;">
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Monto</div><div style="font-weight:600;">${{ number_format($rental->investigacion_amount, 2) }} MXN</div></div>
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Fecha</div><div style="font-weight:600;">{{ $rental->investigacion_paid_at?->format('d/m/Y') }}</div></div>
                        <div><div style="font-size:.72rem;color:var(--text-muted);">Forma de pago</div><div style="font-weight:600;">{{ \App\Models\RentalProcess::INVESTIGACION_PAYMENT_METHODS[$rental->investigacion_payment_method] ?? '—' }}</div></div>
                    </div>
                    @if($rental->investigacion_notes)
                    <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:.75rem;">{{ $rental->investigacion_notes }}</p>
                    @endif
                    @if($reciboInv)
                    <a href="{{ route('documents.download', $reciboInv->id) }}" class="btn btn-sm btn-outline">📄 Ver recibo</a>
                    @endif
                @else
                    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.75rem;">
                        <span style="width:8px;height:8px;border-radius:50%;background:var(--warning);"></span>
                        <span style="font-size:.85rem;font-weight:600;">Pendiente de confirmar</span>
                    </div>
                    <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:.85rem;">Registra el pago de la cuota de investigación ($3,500 MXN sugerido) para generar el recibo — el arrendatario podrá descargarlo desde su Portal en cuanto quede confirmado.</p>
                    <form method="POST" action="{{ route('rentals.investigacion-pago.store', $rental->id) }}">
                        @csrf
                        <div style="display:flex;gap:.65rem;flex-wrap:wrap;align-items:flex-end;">
                            <div class="form-group" style="margin:0;min-width:140px;">
                                <label class="form-label" style="font-size:.72rem;">Monto *</label>
                                <input type="number" step="0.01" min="0" name="investigacion_amount" class="form-input" value="3500" required>
                            </div>
                            <div class="form-group" style="margin:0;min-width:150px;">
                                <label class="form-label" style="font-size:.72rem;">Fecha *</label>
                                <input type="date" name="investigacion_paid_at" class="form-input" value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="form-group" style="margin:0;min-width:150px;">
                                <label class="form-label" style="font-size:.72rem;">Forma de pago</label>
                                <select name="investigacion_payment_method" class="form-select">
                                    <option value="">— Seleccionar —</option>
                                    @foreach(\App\Models\RentalProcess::INVESTIGACION_PAYMENT_METHODS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group" style="margin:.65rem 0 0;">
                            <label class="form-label" style="font-size:.72rem;">Notas (opcional)</label>
                            <textarea name="investigacion_notes" class="form-textarea" rows="2"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top:.75rem;">Confirmar pago y generar recibo</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Estado actual --}}
        @if($inv)
        {{-- Resultado para la dueña (App\Support\ResultadoInvestigacion): lo mismo que ella verá en su Portal --}}
        @php
            $resDuena = \App\Support\ResultadoInvestigacion::para($rental);
            $telDuena = $rental->ownerClient?->whatsapp ?: $rental->ownerClient?->phone;
        @endphp
        <div class="card" style="margin-bottom:1rem;">
            <div class="card-header"><h3>📋 Resultado para la dueña</h3>
                <span style="font-size:.75rem;font-weight:700;padding:.2rem .6rem;border-radius:20px;{{ $resDuena['listo'] ? 'background:#dcfce7;color:#166534;' : 'background:#fef3c7;color:#92400e;' }}">{{ $resDuena['listo'] ? 'Listo para presentar' : count($resDuena['pendientes']) . ' pendiente' . (count($resDuena['pendientes']) > 1 ? 's' : '') }}</span>
            </div>
            <div class="card-body" style="font-size:.85rem;">
                <div style="display:flex;flex-wrap:wrap;gap:.4rem .9rem;">
                    @foreach($resDuena['puntos'] as $p)
                    <span>{{ $p['ok'] ? '✅' : '⏳' }} {{ $p['titulo'] }}</span>
                    @endforeach
                    <span>{{ $resDuena['garantia']['ok'] ? '✅' : '⏳' }} {{ $resDuena['garantia']['titulo'] }}</span>
                </div>
                @if(! $resDuena['listo'])
                <p style="margin:.6rem 0 0;color:#92400e;">Antes de presentarlo falta: {{ implode(' · ', $resDuena['pendientes']) }}. Se marca ✅ cuando el documento está <strong>aprobado</strong> en Documentos o cuando palomeas la casilla aquí abajo (ingreso verificado, buró, referencias).</p>
                @endif
                <p style="margin:.6rem 0 0;color:var(--text-muted);">La dueña ve el porcentaje de la renta sobre el ingreso, <strong>nunca el monto</strong> (al inquilino le dijimos que es confidencial), ni la calle del inmueble del aval.</p>
                @if($inv->visible_to_owner && $telDuena)
                <a href="{{ \App\Support\AvisoDeEtapa::wa($telDuena, \App\Support\ResultadoInvestigacion::mensajeDuena($rental)) }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary" style="margin-top:.75rem;">💬 Mandarle el resultado por WhatsApp</a>
                @endif
                @if(! $rental->ownerClient?->portalUser)
                <p style="margin:.6rem 0 0;color:#92400e;">La dueña no tiene Portal: imprímele el resultado, entrégaselo en persona y registra aquí su respuesta.</p>
                @endif

                {{-- Para la dueña que no entra al Portal: se imprime, se entrega en persona y se registra su respuesta --}}
                <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.75rem;">
                    <a href="{{ route('rentals.investigacion.pdf', $rental->id) }}" target="_blank" class="btn btn-sm btn-outline">🖨 Imprimir resultado (PDF)</a>
                </div>
                <details style="margin-top:.75rem;" @if($inv->owner_decision === 'more_info') open @endif>
                    <summary style="cursor:pointer;font-weight:600;">✍️ Registrar la respuesta de la dueña (en persona, por teléfono o WhatsApp)</summary>
                    <form method="POST" action="{{ route('rentals.investigacion.respuesta', $rental->id) }}" style="margin-top:.6rem;display:grid;gap:.5rem;max-width:520px;">
                        @csrf
                        <select name="owner_decision" class="form-select" required>
                            <option value="">¿Qué respondió?</option>
                            <option value="approved">Todo en orden: pasamos al contrato</option>
                            <option value="more_info">Tiene una duda</option>
                            <option value="declined">Ya no quiere rentarle</option>
                        </select>
                        <select name="como" class="form-select">
                            <option>en persona</option><option>por teléfono</option><option>por WhatsApp</option>
                        </select>
                        <textarea name="owner_decision_notes" class="form-textarea" rows="2" maxlength="700" placeholder="Qué dijo (opcional). Si firmó el resultado impreso, súbelo en Documentos."></textarea>
                        <button type="submit" class="btn btn-sm btn-primary" style="justify-self:start;">Guardar su respuesta</button>
                    </form>
                </details>
            </div>
        </div>

        <div style="background:{{ $inv->visible_to_owner ? '#f0fdf4' : '#f8fafc' }};border:1px solid {{ $inv->visible_to_owner ? '#bbf7d0' : 'var(--border)' }};border-radius:10px;padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;">
            <div style="display:flex;align-items:center;gap:.75rem;">
                <span style="font-size:1.25rem;">{{ $inv->visible_to_owner ? '👁️' : '🔒' }}</span>
                <div>
                    <div style="font-size:.85rem;font-weight:700;color:var(--text);">
                        {{ $inv->visible_to_owner ? 'La dueña ya puede ver el resultado' : 'Todavía no se lo presentas a la dueña' }}
                    </div>
                    @if($inv->presented_at)
                    <div style="font-size:.75rem;color:var(--text-muted);">Presentada el {{ $inv->presented_at->format('d/m/Y H:i') }}</div>
                    @endif
                    @if($inv->owner_decision !== 'pending')
                    <div style="font-size:.78rem;font-weight:600;margin-top:.2rem;color:{{ $inv->owner_decision === 'approved' ? '#166534' : ($inv->owner_decision === 'declined' ? '#991b1b' : '#92400e') }};">
                        Decisión del propietario: {{ $inv->owner_decision_label }}
                        @if($inv->owner_decision_at) · {{ $inv->owner_decision_at->format('d/m/Y H:i') }} @endif
                    </div>
                    @if($inv->owner_decision_notes)
                    <div style="font-size:.78rem;color:var(--text-muted);margin-top:.2rem;">Nota: "{{ $inv->owner_decision_notes }}"</div>
                    @endif
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('rentals.investigacion.toggle', $rental->id) }}">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $inv->visible_to_owner ? 'btn-outline' : 'btn-primary' }}">
                    {{ $inv->visible_to_owner ? '🔒 Ocultar del portal' : '📤 Presentar el resultado a la dueña' }}
                </button>
            </form>
        </div>
        @endif

        {{-- Formulario --}}
        <form method="POST" action="{{ route('rentals.investigacion.store', $rental->id) }}">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">

                {{-- Candidato --}}
                <div class="card" style="grid-column:1/-1;">
                    <div class="card-header"><h3>Candidato</h3></div>
                    <div class="card-body">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                            <div class="form-group" style="grid-column:1/-1;">
                                <label class="form-label">Cliente (inquilino propuesto)</label>
                                <select name="tenant_client_id" class="form-select">
                                    <option value="">— Seleccionar cliente —</option>
                                    @foreach(\App\Models\Client::orderBy('name')->select('id','name','email')->get() as $c)
                                        <option value="{{ $c->id }}" {{ ($inv?->tenant_client_id ?? $rental->tenant_client_id) == $c->id ? 'selected' : '' }}>
                                            {{ $c->name }}{{ $c->email ? ' · ' . $c->email : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Ocupación / Puesto</label>
                                <input type="text" name="occupation" class="form-input" value="{{ $invVal('occupation') }}" placeholder="Ej. Gerente de Ventas">{!! $delPortal('occupation') !!}
                            </div>
                            <div class="form-group">
                                <label class="form-label">Empresa / Empleador</label>
                                <input type="text" name="employer" class="form-input" value="{{ $invVal('employer') }}" placeholder="Ej. Grupo Comercial XYZ">{!! $delPortal('employer') !!}
                            </div>
                            <div class="form-group">
                                <label class="form-label">Antigüedad (años)</label>
                                <input type="number" name="employment_years" class="form-input" value="{{ $invVal('employment_years') }}" min="0" max="99">{!! $delPortal('employment_years') !!}
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tipo de ingreso</label>
                                <select name="income_type" class="form-select">
                                    <option value="">— Seleccionar —</option>
                                    @foreach(\App\Models\TenantInvestigation::INCOME_TYPES as $k => $v)
                                        <option value="{{ $k }}" {{ $invVal('income_type') === $k ? 'selected' : '' }}>{{ $v }}</option>
                                    @endforeach
                                </select>
                                {!! $delPortal('income_type') !!}
                            </div>
                            @php
                                $tc = $inv?->tenantClient ?? $rental->tenantClient;
                                $extraPortal = $tc ? array_filter([
                                    'Teléfono de la empresa' => $tc->employer_phone,
                                    'Dirección de la empresa' => $tc->employer_address,
                                    'Antigüedad (como la escribió)' => $tc->job_seniority,
                                    'Otros ingresos' => $tc->other_income_amount ? '$' . number_format((float) $tc->other_income_amount) . ($tc->other_income_description ? ' · ' . $tc->other_income_description : '') : null,
                                ]) : [];
                            @endphp
                            @if($extraPortal)
                            <div style="grid-column:1/-1;font-size:.8rem;color:var(--text-muted);background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:.6rem .8rem;">
                                <strong style="color:var(--text);">Para comprobar (lo escribió en su Portal):</strong>
                                @foreach($extraPortal as $lbl => $val)<br>{{ $lbl }}: <strong style="color:var(--text);">{{ $val }}</strong>@endforeach
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Perfil financiero --}}
                <div class="card">
                    <div class="card-header"><h3>Perfil Financiero</h3></div>
                    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Ingreso mensual (MXN)</label>
                            <input type="number" name="monthly_income" class="form-input" value="{{ $invVal('monthly_income') }}" min="0" step="100" placeholder="45000">{!! $delPortal('monthly_income') !!}
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex;align-items:center;gap:.5rem;">
                                <input type="checkbox" name="income_verified" value="1" {{ $inv?->income_verified ? 'checked' : '' }}>
                                Ingreso verificado
                            </label>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex;align-items:center;gap:.5rem;">
                                <input type="checkbox" name="bureau_checked" value="1" {{ $inv?->bureau_checked ? 'checked' : '' }}>
                                Buró consultado
                            </label>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Historial crediticio</label>
                            <select name="credit_status" class="form-select">
                                <option value="">— Seleccionar —</option>
                                @foreach(\App\Models\TenantInvestigation::CREDIT_STATUSES as $k => $v)
                                    <option value="{{ $k }}" {{ $inv?->credit_status === $k ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Notas de crédito</label>
                            <textarea name="credit_notes" class="form-textarea" rows="2" placeholder="Observaciones del historial crediticio...">{{ $inv?->credit_notes }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Referencias --}}
                @php
                    // Las 3 referencias personales que el inquilino captura en su Portal ("Tus datos → Referencias personales").
                    $tenantRefs = ($rental->tenantClient?->references ?? collect())->sortBy('sort_order')->values();
                    $waDigits = fn($p) => (function ($d) { return strlen($d) === 10 ? '52' . $d : $d; })(preg_replace('/\D/', '', (string) $p));
                @endphp
                <div class="card">
                    <div class="card-header"><h3>Referencias</h3></div>
                    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        @include('rentals._personal_references', ['who' => 'inquilino', 'person' => $rental->tenantClient, 'rental' => $rental])
                        @include('rentals._previous_landlord', ['who' => 'inquilino', 'person' => $rental->tenantClient, 'rental' => $rental])
                        @if($rental->obligado)
                            @include('rentals._previous_landlord', ['who' => 'obligado solidario', 'person' => $rental->obligado, 'rental' => $rental])
                            @include('rentals._personal_references', ['who' => 'obligado solidario', 'person' => $rental->obligado->load('references'), 'rental' => $rental])
                        @endif

                        <div class="form-group">
                            <label class="form-label">Núm. de referencias</label>
                            <input type="number" name="references_count" class="form-input" value="{{ $inv?->references_count ?? 0 }}" min="0" max="10">
                            <p class="form-hint" style="font-size:.68rem;">Cuántas referencias ya verificaste.</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="display:flex;align-items:center;gap:.5rem;">
                                <input type="checkbox" name="references_ok" value="1" {{ $inv?->references_ok ? 'checked' : '' }}>
                                Referencias positivas
                            </label>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Notas de referencias</label>
                            <textarea name="references_notes" class="form-textarea" rows="2" placeholder="Resultados de las referencias...">{{ $inv?->references_notes }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Opinión del asesor --}}
                <div class="card" style="grid-column:1/-1;">
                    <div class="card-header"><h3>Tu opinión (visible para el propietario)</h3></div>
                    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                        <div class="form-group">
                            <label class="form-label">Recomendación</label>
                            <select name="asesor_recommendation" class="form-select">
                                <option value="">— Seleccionar —</option>
                                @foreach(\App\Models\TenantInvestigation::RECOMMENDATIONS as $k => $v)
                                    <option value="{{ $k }}" {{ $inv?->asesor_recommendation === $k ? 'selected' : '' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="grid-column:1/-1;">
                            <label class="form-label">Carta al propietario <span style="font-weight:400;color:var(--text-muted);">(explica tu recomendación)</span></label>
                            <textarea name="asesor_notes" class="form-textarea" rows="4"
                                      placeholder="Ej. María cumple con todos los requisitos. Su relación renta/ingreso es adecuada, cuenta con póliza jurídica aprobada y sus referencias laborales son excelentes. Recomiendo proceder con el contrato.">{{ $inv?->asesor_notes }}</textarea>
                        </div>
                    </div>
                </div>

            </div>{{-- /grid --}}

            <div style="display:flex;justify-content:flex-end;margin-top:1rem;">
                <button type="submit" class="btn btn-primary">&#10003; Guardar investigación</button>
            </div>
        </form>
        </div>{{-- /tab-investigacion --}}

        {{-- TAB: Documents --}}
        <div class="tab-content" id="tab-documents">
            @php $invDocs = $rental->documents->where('category', 'inventario_entrega')->sortByDesc('created_at'); @endphp
            {{-- Inventario fotográfico (docs/funcionalidades/inventario-fotografico.md) --}}
            @php $invFoto = \App\Models\RentalInventory::withCount('photos')->where('rental_process_id', $rental->id)->where('tipo', 'entrada')->first(); @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;">
                    <div>
                        <span style="font-size:0.82rem;font-weight:600;">&#128247; Inventario fotográfico de entrega</span>
                        <div style="font-size:.74rem;color:var(--text-muted);">
                            @if(!$invFoto) Fotos por espacio del estado en que se entrega; PDF imprimible y visible para ambas partes en su Portal.
                            @elseif($invFoto->cerrado()) Cerrado el {{ $invFoto->closed_at->format('d/m/Y') }} · {{ $invFoto->photos_count }} fotos @if($invFoto->reviewed_at)· Inquilino: {{ \App\Models\RentalInventory::REVIEW[$invFoto->review_status] ?? '' }}@else· Inquilino aún no lo revisa @endif
                            @else Borrador · {{ $invFoto->photos_count }} fotos @endif
                        </div>
                    </div>
                    <a href="{{ route('rentals.inventario-foto.show', $rental) }}" class="btn btn-sm {{ $invFoto ? 'btn-outline' : 'btn-primary' }}">{{ $invFoto ? 'Abrir' : '+ Empezar' }}</a>
                </div>
            </div>
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $invDocs->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Inventario de Entrega</span>
                        @if($rental->tenantClient && $rental->ownerClient)
                        <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('inv-form').style.display = document.getElementById('inv-form').style.display === 'none' ? 'block' : 'none';">
                            + Generar Inventario
                        </button>
                        @endif
                    </div>

                    @if(!$rental->tenantClient || !$rental->ownerClient)
                    <p style="font-size:0.78rem;color:var(--danger);background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;">
                        Falta vincular {{ !$rental->tenantClient ? 'inquilino' : 'propietario' }} a esta Renta — no se puede generar el Inventario.
                    </p>
                    @endif

                    @if($invDocs->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($invDocs as $doc)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div><strong>{{ $doc->label }}</strong> <span style="color:var(--text-muted);"> &middot; {{ $doc->created_at->format('d/m/Y H:i') }}</span>@if($loop->first && $invDocs->count() > 1) <span class="badge badge-blue" style="font-size:.65rem;">el más reciente</span>@endif</div>
                                <div style="display:flex;gap:.35rem;">
                                    <a href="{{ route('rentals.inventario-entrega.pdf', [$rental->id, 'documento' => $doc->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                                    {{-- Borrar un inventario viejo (2026-12-29), igual que los pagarés --}}
                                    <form method="POST" action="{{ route('documents.destroy', $doc->id) }}" onsubmit="return confirm('¿Eliminar este inventario ({{ $doc->created_at->format('d/m/Y H:i') }})? Se borra el PDF y no se puede deshacer. Si ya se firmó, no lo borres.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger);" title="Eliminar este inventario">🗑</button>
                                    </form>
                                </div>
                            </div>
                            {{-- ✍️ Firma híbrida (2026-12-30, App\Support\FirmaDocumento): a mano → se sube; digital → firman en su Portal --}}
                            @php $fe = \App\Support\FirmaDocumento::estado($doc); @endphp
                            <div style="margin-top:.45rem;padding-top:.45rem;border-top:1px dashed var(--border);">
                                @if($fe['metodo'] === 'papel')
                                    <span style="color:#15803d;font-weight:600;">✍️ Firmado a mano el {{ $doc->firmado_at?->format('d/m/Y') }}</span>
                                    @if($doc->firmado_path) · <a href="{{ route('rentals.inventario-entrega.firmado', [$rental, $doc]) }}" target="_blank" style="font-weight:600;">📎 Ver firmado</a>@endif
                                @elseif($fe['metodo'] === 'portal')
                                    @if($fe['firmado'])<span style="color:#15803d;font-weight:600;">✍️ Firmado electrónicamente por todos ({{ $doc->firmado_at->format('d/m/Y') }})</span>
                                    @else<span style="color:#b45309;font-weight:600;">✍️ Firma en el Portal</span>@endif
                                    @foreach(\App\Support\FirmaDocumento::ROLES as $rk => $rl)
                                        @if(isset($fe['firmaron'][$rk])) · {{ $rl }} ✓ {{ \Illuminate\Support\Carbon::parse($fe['firmaron'][$rk]['at'])->format('d/m H:i') }}
                                        @elseif(in_array($rk, $fe['faltan'], true)) · {{ $rl }}: pendiente @endif
                                    @endforeach
                                @else
                                    <span style="color:var(--text-muted);">¿Cómo se firma?</span>
                                    <button type="button" class="btn btn-sm btn-outline" style="font-size:.72rem;" onclick="var f=document.getElementById('invPapel-{{ $doc->id }}'); f.style.display = f.style.display === 'none' ? 'flex' : 'none';">📎 Se firmó a mano: subir</button>
                                    <form method="POST" action="{{ route('rentals.inventario-entrega.firma', [$rental, $doc]) }}" style="display:inline;margin:0;" onsubmit="return confirm('¿Pedir que propietario e inquilino lo firmen en su Portal?')">
                                        @csrf <input type="hidden" name="accion" value="portal">
                                        <button class="btn btn-sm btn-outline" style="font-size:.72rem;">💻 Firma electrónica en el Portal</button>
                                    </form>
                                @endif
                                @if($fe['metodo'])
                                    <form method="POST" action="{{ route('rentals.inventario-entrega.firma', [$rental, $doc]) }}" style="display:inline;margin:0;" onsubmit="return confirm('¿Quitar la firma y elegir otra vez cómo se firma?{{ $fe['metodo'] === 'portal' && $fe['firmaron'] ? ' Se pierden las firmas que ya se hicieron en el Portal.' : '' }}')">
                                        @csrf <input type="hidden" name="accion" value="quitar">
                                        <button class="btn btn-sm btn-outline" style="font-size:.68rem;padding:.1rem .4rem;" title="Cambiar cómo se firma">↺</button>
                                    </form>
                                @endif
                                @if(! $fe['metodo'])
                                <form id="invPapel-{{ $doc->id }}" method="POST" action="{{ route('rentals.inventario-entrega.firma', [$rental, $doc]) }}" enctype="multipart/form-data" style="display:none;gap:.5rem;flex-wrap:wrap;align-items:flex-end;margin-top:.5rem;">
                                    @csrf <input type="hidden" name="accion" value="papel">
                                    <label style="font-size:.72rem;flex:2;min-width:200px;">Inventario firmado escaneado (todas las hojas, PDF o foto)<br><input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required data-sin-paginas-clave class="form-input" style="font-size:.75rem;"></label>
                                    <label style="font-size:.72rem;">Fecha de firma<br><input type="date" name="fecha_firma" required class="form-input" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" style="font-size:.78rem;"></label>
                                    <button class="btn btn-sm btn-primary">Subir y marcar firmado</button>
                                </form>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    @if($rental->tenantClient && $rental->ownerClient)
                    <form id="inv-form" method="POST" action="{{ route('rentals.inventario-entrega.generar', $rental->id) }}" style="display:none;margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" style="font-size:0.72rem;">Fecha de entrega</label>
                                <input type="date" name="fecha_entrega" class="form-input" value="{{ now()->format('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="font-size:0.72rem;">Estado del inmueble (un renglón por línea — edítalo según lo que encuentres en el recorrido)</label>
                            <textarea name="items_detalle" class="form-input" rows="10" style="font-family:inherit;font-size:.78rem;">{{ \App\Services\InventarioEntregaGeneratorService::defaultItemsText($rental->property?->property_type) }}</textarea>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" style="font-size:0.72rem;">Llaves de recámaras</label>
                                <input type="text" name="llaves_recamaras" class="form-input" placeholder="ej. 3 juegos">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:0.72rem;">Llaves de entrada principal</label>
                                <input type="text" name="llaves_entrada" class="form-input" placeholder="ej. 2 juegos">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:0.72rem;">Chips / tarjetas de acceso</label>
                                <input type="text" name="chips_acceso" class="form-input">
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="font-size:0.72rem;">Controles de estacionamiento</label>
                                <input type="text" name="controles_estacionamiento" class="form-input">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="font-size:0.72rem;">Observaciones</label>
                            <textarea name="observaciones" class="form-input" rows="3" style="font-family:inherit;"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Generar PDF</button>
                        <p class="form-hint" style="margin:.4rem 0 0;">Firman directamente arrendador ({{ $rental->ownerClient?->name }}) y arrendatario ({{ $rental->tenantClient?->name }}) — Home del Valle no firma como intermediaria en este documento.</p>
                    </form>
                    @endif
                </div>
            </div>

            @php $comDocs = $rental->documents->where('category', 'recibo_comision')->sortByDesc('created_at'); @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $comDocs->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Recibo de Comisión</span>
                        @if($rental->ownerClient)
                        <button type="button" class="btn btn-sm btn-primary" onclick="document.getElementById('com-form').style.display = document.getElementById('com-form').style.display === 'none' ? 'block' : 'none';">
                            + Generar Recibo
                        </button>
                        @endif
                    </div>

                    {{-- 💰 ¿Ya la cobramos? (2026-12-30): lo mismo que Finanzas → Comisiones → Cobrar --}}
                    @php ['hdv' => $comHdv, 'externa' => $comExt] = \App\Support\RegistroComision::deRenta($rental); @endphp
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;padding:.5rem .7rem;margin-bottom:.6rem;border-radius:8px;font-size:.8rem;background:{{ $comHdv?->status === 'paid' ? 'rgba(16,185,129,.08)' : '#fffbeb' }};">
                        @if(! $comHdv)
                            <span style="color:var(--text-muted);">💰 Comisión: {{ (float) $rental->commission_amount > 0 ? 'se registra cuando el trato llega a Entrega.' : 'sin monto capturado (✎ Editar el trato).' }}</span>
                        @elseif($comHdv->status === 'paid')
                            <span><strong style="color:#15803d;">💰 Comisión cobrada</strong> · ${{ number_format((float) $comHdv->amount, 0) }} · el {{ $comHdv->paid_at?->format('d/m/Y') }}</span>
                            <form method="POST" action="{{ route('rentals.comision-cobrada', $rental->id) }}" style="margin:0;" onsubmit="return confirm('¿Regresar la comisión a «por cobrar»?')">
                                @csrf <input type="hidden" name="accion" value="deshacer">
                                <button class="btn btn-sm btn-outline" style="font-size:.7rem;">Deshacer</button>
                            </form>
                        @else
                            <span><strong style="color:#b45309;">💰 Comisión por cobrar</strong> · ${{ number_format((float) $comHdv->amount, 0) }}</span>
                            <form method="POST" action="{{ route('rentals.comision-cobrada', $rental->id) }}" style="display:flex;gap:.35rem;align-items:center;margin:0;">
                                @csrf <input type="hidden" name="accion" value="cobrar">
                                <input type="date" name="fecha" class="form-input" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}" style="font-size:.78rem;padding:.25rem .4rem;" title="Fecha en que nos pagaron">
                                <button class="btn btn-sm btn-primary" style="font-size:.75rem;">✓ Ya la cobramos</button>
                            </form>
                        @endif
                        @if($comExt)
                            <span style="width:100%;font-size:.74rem;color:var(--text-muted);">Parte del bróker externo: ${{ number_format((float) $comExt->amount, 0) }} · {{ $comExt->status === 'paid' ? 'pagada' : 'por pagar' }} — se marca en <a href="{{ route('admin.finance.commissions') }}">Finanzas → Comisiones</a>.</span>
                        @endif
                    </div>

                    @if(!$rental->ownerClient)
                    <p style="font-size:0.78rem;color:var(--danger);background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;">
                        Falta vincular propietario a esta Renta — no se puede generar el Recibo de Comisión.
                    </p>
                    @endif

                    @if($comDocs->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($comDocs as $doc)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div><strong>{{ $doc->label }}</strong> <span style="color:var(--text-muted);"> &middot; {{ $doc->created_at->format('d/m/Y') }}</span></div>
                                <a href="{{ route('rentals.recibo-comision.pdf', [$rental->id, $doc->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    @if($rental->ownerClient)
                    <form id="com-form" method="POST" action="{{ route('rentals.recibo-comision.generar', $rental->id) }}" style="display:none;margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);">
                        @csrf
                        <div style="display:flex;gap:.5rem;align-items:flex-end;flex-wrap:wrap;">
                            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Monto recibido</label>
                                <input type="number" step="0.01" min="0.01" name="monto" class="form-input" value="{{ $rental->commission_amount }}" required>
                            </div>
                            <div class="form-group" style="flex:1;min-width:150px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Fecha del recibo</label>
                                <input type="date" name="fecha_recibo" class="form-input" value="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="form-group" style="flex:2;min-width:260px;margin:0;">
                                <label class="form-label" style="font-size:0.72rem;">Método / origen del pago</label>
                                <input type="text" name="metodo_pago" class="form-input" placeholder="mediante transferencia interbancaria" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Generar PDF</button>
                        </div>
                        <p class="form-hint" style="margin:.4rem 0 0;">Documenta el pago de la comisión que hace el propietario ({{ $rental->ownerClient?->name }}) a Home del Valle — genera un recibo por cada pago si se cobra en partes. Firma Ana Laura Monsiváis por Home del Valle, no el propietario.</p>
                    </form>
                    @endif
                </div>
            </div>

            @if(in_array($rental->guarantee_type, ['pagares', 'aval_pagares', 'obligado_pagares'], true))
            @php $pagDocs = $rental->documents->where('category', 'pagare')->sortByDesc('created_at'); @endphp
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:0.85rem;">
                    <div style="display:flex;justify-content:space-between;align-items:center;{{ $pagDocs->isEmpty() ? '' : 'margin-bottom:.75rem;' }}">
                        <span style="font-size:0.82rem;font-weight:600;">&#128220; Pagarés</span>
                        @if($rental->tenantClient && $rental->ownerClient)
                        <form method="POST" action="{{ route('rentals.pagares.generar', $rental->id) }}" onsubmit="return confirm('¿Generar la serie completa de {{ $rental->lease_duration_months ?: 12 }} Pagarés? Se crea un PDF nuevo, uno por mes de la renta.')">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">+ Generar Pagarés</button>
                        </form>
                        @endif
                    </div>

                    @if(!$rental->tenantClient || !$rental->ownerClient)
                    <p style="font-size:0.78rem;color:var(--danger);background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;">
                        Falta vincular {{ !$rental->tenantClient ? 'inquilino' : 'propietario' }} a esta Renta — no se pueden generar los Pagarés.
                    </p>
                    @elseif(!$rental->lease_duration_months || !$rental->monthly_rent)
                    <p style="font-size:0.78rem;color:var(--danger);background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;">
                        Falta la duración (meses) o la renta mensual del trato para calcular la serie.
                    </p>
                    @endif

                    @if($pagDocs->isNotEmpty())
                    <div style="display:flex;flex-direction:column;gap:.4rem;">
                        @foreach($pagDocs as $doc)
                        <div style="padding:.5rem .7rem;background:var(--bg,#f8fafc);border-radius:8px;font-size:.78rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <div><strong>{{ $doc->label }}</strong> <span style="color:var(--text-muted);"> &middot; {{ $doc->created_at->format('d/m/Y H:i') }}</span>@if($loop->first && $pagDocs->count() > 1) <span class="badge badge-blue" style="font-size:.65rem;">la más reciente</span>@endif</div>
                                <div style="display:flex;gap:.35rem;">
                                    <a href="{{ route('rentals.pagares.pdf', [$rental->id, $doc->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                                    {{-- Borrar una serie vieja (2026-12-29): p. ej. la generada antes de un cambio de leyendas --}}
                                    <form method="POST" action="{{ route('documents.destroy', $doc->id) }}" onsubmit="return confirm('¿Eliminar esta serie de pagarés ({{ $doc->created_at->format('d/m/Y H:i') }})? Se borra el PDF y no se puede deshacer. Si ya se imprimió o firmó, no la borres.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline" style="color:var(--danger);" title="Eliminar esta serie">🗑</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                    @php $pagDiaPago = $rental->payment_day ?: ($rental->lease_start_date?->day ?: null); @endphp
                    <p class="form-hint" style="margin-top:.5rem;">Un pagaré por cada mes de la renta, a tamaño media carta, listo para imprimir y firmar. Vencen {{ \App\Services\PagaresGeneratorService::PRORROGA_DIAS }} días naturales después del día de pago (día {{ $pagDiaPago ?: '—' }}), por ${{ number_format((float) $rental->monthly_rent, 2) }}. Firma(n) {{ $rental->tenantClient?->name }}{{ $rental->coTenant?->name ? ' y ' . $rental->coTenant->name : '' }} a favor de {{ $rental->ownerClient?->name }}.</p>
                </div>
            </div>
            @endif

            {{-- Upload Form --}}
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:1rem;">
                    <h4 style="font-size:0.85rem; font-weight:600; margin-bottom:0.75rem;">Subir Documento</h4>
                    <form method="POST" action="{{ route('rentals.documents.store', $rental->id) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-grid">
                            @if($rental->tenantClient || $rental->ownerClient)
                            <div class="form-group">
                                <label class="form-label">¿De quién es este documento?</label>
                                <select name="client_id" class="form-select">
                                    <option value="">— No aplica a una persona —</option>
                                    @if($rental->tenantClient)
                                    <option value="{{ $rental->tenantClient->id }}">Inquilino: {{ $rental->tenantClient->name }}</option>
                                    @endif
                                    @if($rental->ownerClient)
                                    <option value="{{ $rental->ownerClient->id }}">Propietario: {{ $rental->ownerClient->name }}</option>
                                    @endif
                                    @if($rental->coTenant)
                                    <option value="{{ $rental->coTenant->id }}">Co-arrendatario: {{ $rental->coTenant->name }}</option>
                                    @endif
                                    @if($rental->obligado)
                                    <option value="{{ $rental->obligado->id }}">Obligado solidario: {{ $rental->obligado->name }}</option>
                                    @endif
                                </select>
                                <p class="form-hint" style="font-size:.68rem;">Si es un documento de identidad/domicilio de una de las partes, elígelo aquí para que también se vea en su Portal.</p>
                            </div>
                            @endif
                            <div class="form-group">
                                <label class="form-label">Categoria</label>
                                <select name="category" class="form-select" required>
                                    @foreach($documentChecklist['sections'] as $uploadSection)
                                        <optgroup label="{{ $uploadSection['title'] }}">
                                            @foreach($uploadSection['categories'] as $catKey => $catLabel)
                                                <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Etiqueta</label>
                                <input type="text" name="label" class="form-input" placeholder="Nombre del documento" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Archivo</label>
                                <input type="file" name="files[]" multiple class="form-input" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" title="Puedes elegir varios a la vez">
                            </div>
                            <div class="form-group" style="display:flex; align-items:flex-end;">
                                <button type="submit" class="btn btn-primary" style="width:100%;">Subir</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Documentos que aplican a ESTA renta (App\Support\RentalDocumentChecklist) --}}
            @php
                $reviewable = collect($documentChecklist['sections'])->flatMap(fn($s) => collect($s['present'])->flatMap(fn($p) => $p['docs']))
                    ->concat($documentChecklist['others'])->filter(fn($d) => $d->status === 'received')->count();
            @endphp
            @if($reviewable > 0)
            <div style="display:flex;align-items:center;gap:.75rem;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:.7rem 1rem;margin-bottom:1rem;">
                <div style="flex:1;font-size:.85rem;"><strong>{{ $reviewable }}</strong> {{ $reviewable === 1 ? 'documento por revisar' : 'documentos por revisar' }}</div>
                <button type="button" class="btn btn-sm btn-primary" onclick="hdvDocViewer.openFirstPending()">Revisar pendientes →</button>
            </div>
            @endif

            @foreach($documentChecklist['sections'] as $section)
                @php
                    $sectionDocs = collect($section['present'])->flatMap(fn($p) => $p['docs']);
                    $sectionPending = $sectionDocs->where('status', 'received')->count();
                @endphp
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-body" style="padding:1rem;">
                        <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.75rem;">
                            <span>{{ $section['icon'] }}</span>
                            <h4 style="font-size:.9rem;font-weight:700;margin:0;flex:1;">{{ $section['title'] }}</h4>
                            @php $secCid = \App\Support\RentalDocumentChecklist::persona($section, $rental)[0]; @endphp
                            @if($secCid)<a href="{{ route('clients.show', $secCid) }}#documentos" style="font-size:.74rem;color:var(--primary);white-space:nowrap;">Ver ficha →</a>@endif
                            @if($sectionPending)<span class="badge badge-blue">{{ $sectionPending }} por revisar</span>@endif
                        </div>

                        @foreach($section['present'] as $p)
                            @include('rentals._doc_category', ['catLabel' => $p['label'], 'catKey' => $p['key'], 'catDocs' => $p['docs']])
                        @endforeach

                        @if($section['missing'])
                        @php [$secClientId, $secQuien] = \App\Support\RentalDocumentChecklist::persona($section, $rental); @endphp
                        <div style="font-size:.78rem;color:var(--text-muted);border-top:1px dashed var(--border);padding-top:.6rem;margin-top:.4rem;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
                            <span style="font-weight:600;">Sin subir:</span>
                            @foreach($section['missing'] as $mKey => $mLabel)
                            <button type="button" class="doc-falta-chip" title="Subir {{ $mLabel }}"
                                onclick="hdvSubir({{ json_encode(["action" => route("rentals.documents.store", $rental->id), "category" => $mKey, "label" => $mLabel, "clientId" => $secClientId, "quien" => $secQuien]) }})">+ {{ $mLabel }}</button>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            @endforeach

            @if($documentChecklist['others']->isNotEmpty())
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-body" style="padding:1rem;">
                        <h4 style="font-size:.9rem;font-weight:700;margin:0 0 .75rem;">📂 Otros documentos</h4>
                        @foreach($documentChecklist['others']->groupBy('category') as $catKey => $catDocs)
                            @include('rentals._doc_category', ['catLabel' => $documentCategories[$catKey] ?? $catKey, 'catKey' => $catKey, 'catDocs' => $catDocs])
                        @endforeach
                    </div>
                </div>
            @endif

            @include('rentals._doc_viewer')
            @include('documents._quick_upload')
        </div>

        {{-- TAB: Poliza Juridica --}}
        <div class="tab-content" id="tab-poliza">
            @php $poliza = $rental->poliza; @endphp

            @if(!$poliza)
                {{-- Create Poliza Form --}}
                <div class="card">
                    <div class="card-body" style="text-align:center; padding:2rem;">
                        <p style="font-size:1.5rem; margin-bottom:0.5rem;">&#128203;</p>
                        <p style="color:var(--text-muted); margin-bottom:1rem;">No hay poliza juridica asociada a este proceso.</p>
                        <button type="button" class="btn btn-primary" onclick="document.getElementById('polizaCreateForm').style.display='block'; this.style.display='none';">+ Crear Poliza Juridica</button>

                        <div id="polizaCreateForm" style="display:none; text-align:left; margin-top:1.25rem;">
                            <form method="POST" action="{{ route('rentals.poliza.store', $rental->id) }}">
                                @csrf
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Proveedor (opcional)</label>
                                        <select name="provider_company_id" class="form-select">
                                            <option value="">-- Sin catálogo, usar texto libre --</option>
                                            @foreach($providerCompanies->where('type', 'poliza_juridica') as $pc)
                                            <option value="{{ $pc->id }}">{{ $pc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Compania de Seguros</label>
                                        <input type="text" name="insurance_company" class="form-input" placeholder="Ej: Juridica Integral">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Numero de Poliza</label>
                                        <input type="text" name="policy_number" class="form-input" placeholder="Opcional">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Costo</label>
                                        <input type="number" name="cost" class="form-input" step="0.01" min="0" placeholder="0.00">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Moneda</label>
                                        <select name="currency" class="form-select">
                                            <option value="MXN">MXN</option>
                                            <option value="USD">USD</option>
                                        </select>
                                    </div>
                                    <div class="form-group full-width">
                                        <label class="form-label">Notas</label>
                                        <textarea name="notes" class="form-textarea" rows="2" placeholder="Notas sobre la poliza..."></textarea>
                                    </div>
                                </div>
                                <div style="display:flex; gap:0.5rem; justify-content:flex-end; margin-top:0.5rem;">
                                    <button type="button" class="btn btn-outline" onclick="document.getElementById('polizaCreateForm').style.display='none'; this.closest('.card-body').querySelector('.btn-primary').style.display='';">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">Crear Poliza</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                {{-- Poliza Details --}}
                <div class="card" style="margin-bottom:1rem;">
                    <div class="card-header">
                        <h3>Poliza Juridica</h3>
                        <span class="badge" style="background: {{ $poliza->status_color . '20' }}; color: {{ $poliza->status_color }};">{{ $poliza->status_label }}</span>
                    </div>
                    <div class="card-body">
                        {{-- Status Progress --}}
                        @php
                            $polizaStatuses = array_keys(\App\Models\PolizaJuridica::STATUSES);
                            $currentPolizaIdx = array_search($poliza->status, $polizaStatuses);
                        @endphp
                        <div style="display:flex; gap:3px; margin-bottom:1rem;">
                            @foreach($polizaStatuses as $pi => $ps)
                                @if(!in_array($ps, ['rejected', 'expired']))
                                <div style="flex:1; height:6px; border-radius:3px; background: {{ $pi <= $currentPolizaIdx && !in_array($poliza->status, ['rejected','expired']) ? $poliza->status_color : 'var(--border)' }};"></div>
                                @endif
                            @endforeach
                        </div>

                        <div class="form-grid">
                            @if($poliza->providerCompany)
                            <div class="detail-row" style="padding:0;">
                                <span class="label">Proveedor</span>
                                <span class="value">{{ $poliza->providerCompany->name }}</span>
                            </div>
                            @endif
                            <div class="detail-row" style="padding:0;">
                                <span class="label">Compania</span>
                                <span class="value">{{ $poliza->insurance_company ?? '—' }}</span>
                            </div>
                            <div class="detail-row" style="padding:0;">
                                <span class="label">No. Poliza</span>
                                <span class="value">{{ $poliza->policy_number ?? '—' }}</span>
                            </div>
                            @if($poliza->tenantClient)
                            <div class="detail-row" style="padding:0;">
                                <span class="label">Inquilino</span>
                                <span class="value">{{ $poliza->tenantClient->name }}</span>
                            </div>
                            @endif
                            @if($poliza->cost)
                            <div class="detail-row" style="padding:0;">
                                <span class="label">Costo</span>
                                <span class="value">{{ $poliza->currency }} ${{ number_format($poliza->cost, 0) }}</span>
                            </div>
                            @endif
                            @if($poliza->coverage_start)
                            <div class="detail-row" style="padding:0;">
                                <span class="label">Cobertura Inicio</span>
                                <span class="value">{{ $poliza->coverage_start->format('d/m/Y') }}</span>
                            </div>
                            @endif
                            @if($poliza->coverage_end)
                            <div class="detail-row" style="padding:0;">
                                <span class="label">Cobertura Fin</span>
                                <span class="value">{{ $poliza->coverage_end->format('d/m/Y') }}</span>
                            </div>
                            @endif
                            @if($poliza->rejection_reason)
                            <div class="detail-row full-width" style="padding:0;">
                                <span class="label">Razon Rechazo</span>
                                <span class="value" style="color:var(--danger);">{{ $poliza->rejection_reason }}</span>
                            </div>
                            @endif
                        </div>

                        @if($poliza->notes)
                        <div style="margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border); font-size:0.85rem;">
                            {{ $poliza->notes }}
                        </div>
                        @endif

                        {{-- Status Change Buttons --}}
                        <div style="display:flex; gap:0.5rem; flex-wrap:wrap; margin-top:1rem; padding-top:0.75rem; border-top:1px solid var(--border);">
                            @php
                                $transitions = match($poliza->status) {
                                    'pending' => ['documents_submitted'],
                                    'documents_submitted' => ['in_review', 'rejected'],
                                    'in_review' => ['approved', 'rejected'],
                                    'rejected' => ['pending'],
                                    'approved' => ['expired'],
                                    default => [],
                                };
                            @endphp
                            @foreach($transitions as $nextStatus)
                            <form method="POST" action="{{ route('polizas.update-status', $poliza->id) }}" style="display:inline;">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                @if($nextStatus === 'rejected')
                                    <input type="hidden" name="rejection_reason" value="" id="rejectReason-{{ $nextStatus }}">
                                @endif
                                <button type="submit" class="btn btn-sm {{ $nextStatus === 'approved' ? 'btn-primary' : ($nextStatus === 'rejected' ? 'btn-danger' : 'btn-outline') }}"
                                    @if($nextStatus === 'rejected') onclick="var r = prompt('Razon del rechazo:'); if(!r) { event.preventDefault(); return; } document.getElementById('rejectReason-{{ $nextStatus }}').value = r;" @endif
                                >
                                    {{ \App\Models\PolizaJuridica::STATUSES[$nextStatus] }}
                                </button>
                            </form>
                            @endforeach

                            <a href="#" onclick="event.preventDefault(); document.getElementById('polizaEditForm').style.display = document.getElementById('polizaEditForm').style.display === 'none' ? 'block' : 'none';" class="btn btn-sm btn-outline" style="margin-left:auto;">&#9998; Editar</a>
                        </div>

                        {{-- Edit Poliza Form (hidden) --}}
                        <div id="polizaEditForm" style="display:none; margin-top:1rem; padding-top:1rem; border-top:1px solid var(--border);">
                            <form method="POST" action="{{ route('polizas.update', $poliza->id) }}">
                                @csrf @method('PUT')
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label class="form-label">Compania</label>
                                        <input type="text" name="insurance_company" value="{{ $poliza->insurance_company }}" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">No. Poliza</label>
                                        <input type="text" name="policy_number" value="{{ $poliza->policy_number }}" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Costo</label>
                                        <input type="number" name="cost" value="{{ $poliza->cost }}" class="form-input" step="0.01" min="0">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Moneda</label>
                                        <select name="currency" class="form-select">
                                            <option value="MXN" {{ $poliza->currency === 'MXN' ? 'selected' : '' }}>MXN</option>
                                            <option value="USD" {{ $poliza->currency === 'USD' ? 'selected' : '' }}>USD</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Cobertura Inicio</label>
                                        <input type="date" name="coverage_start" value="{{ $poliza->coverage_start?->format('Y-m-d') }}" class="form-input">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Cobertura Fin</label>
                                        <input type="date" name="coverage_end" value="{{ $poliza->coverage_end?->format('Y-m-d') }}" class="form-input">
                                    </div>
                                    <div class="form-group full-width">
                                        <label class="form-label">Notas</label>
                                        <textarea name="notes" class="form-textarea" rows="2">{{ $poliza->notes }}</textarea>
                                    </div>
                                </div>
                                <div style="display:flex; gap:0.5rem; justify-content:flex-end;">
                                    <button type="button" class="btn btn-outline" onclick="document.getElementById('polizaEditForm').style.display='none';">Cancelar</button>
                                    <button type="submit" class="btn btn-primary">Guardar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Poliza Events Timeline --}}
                <div class="card">
                    <div class="card-header">
                        <h3>Historial de Poliza</h3>
                    </div>
                    <div class="card-body">
                        {{-- Add Note --}}
                        <form method="POST" action="{{ route('polizas.events.store', $poliza->id) }}" style="display:flex; gap:0.5rem; margin-bottom:1rem;">
                            @csrf
                            <input type="text" name="description" class="form-input" placeholder="Agregar nota a la poliza..." required style="flex:1;">
                            <button type="submit" class="btn btn-primary">Agregar</button>
                        </form>

                        @if($poliza->events->isEmpty())
                            <p style="text-align:center; color:var(--text-muted); font-size:0.85rem; padding:1rem;">Sin eventos registrados.</p>
                        @else
                            <div class="timeline">
                                @foreach($poliza->events as $evt)
                                <div class="timeline-item">
                                    <div class="timeline-dot" style="background: {{ match($evt->event_type) { 'status_change' => '#8b5cf6', 'note' => '#3b82f6', 'created' => '#10b981', default => '#94a3b8' } }};"></div>
                                    <div class="timeline-content">
                                        <div class="timeline-header">
                                            <span class="timeline-type" style="color: {{ match($evt->event_type) { 'status_change' => '#8b5cf6', 'note' => '#3b82f6', 'created' => '#10b981', default => '#94a3b8' } }};">
                                                {{ match($evt->event_type) { 'status_change' => 'Cambio Estado', 'note' => 'Nota', 'created' => 'Creacion', default => ucfirst($evt->event_type) } }}
                                            </span>
                                            <span class="timeline-date">{{ $evt->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                        <div class="timeline-body">{{ $evt->description }}</div>
                                        <div class="timeline-meta">{{ $evt->user->name ?? '' }}</div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- TAB: Contratos --}}
        <div class="tab-content" id="tab-contracts">
            {{-- Siguiente paso guiado según la ruta de garantía --}}
            @php $__route = \App\Support\TenantRoadmap::route($rental); @endphp
            <div class="card" style="margin-bottom:1rem;border-left:4px solid {{ $__route === 'poliza' ? '#9333ea' : '#1D4ED8' }};">
                <div class="card-body" style="padding:1rem;">
                    @if($__route === 'poliza')
                        <h4 style="font-size:.85rem;font-weight:700;margin:0 0 .35rem;">Con póliza, el contrato lo emite el proveedor</h4>
                        <p style="font-size:.82rem;color:var(--text-muted);margin:0 0 .6rem;">Cuando {{ $rental->polizaPlan?->provider_name ?? 'Previsión Legal' }} te entregue el contrato de arrendamiento, súbelo abajo en <strong>Subir Contrato Externo</strong>: aparece en el Portal del inquilino y del propietario para revisarlo y firmarlo.</p>
                        <button type="button" class="btn btn-sm btn-primary" onclick="var t=document.querySelector('#tab-contracts input[name=title][placeholder=\'Nombre del contrato\']'); if(t){t.value='Contrato de Arrendamiento — {{ $rental->polizaPlan?->provider_name ?? 'Previsión Legal' }}'; t.scrollIntoView({behavior:'smooth',block:'center'}); t.focus();}">Preparar subida del contrato →</button>
                    @else
                        @php $__av = \App\Support\Contratos\DatosContrato::avance($rental); @endphp
                        <h4 style="font-size:.85rem;font-weight:700;margin:0 0 .35rem;">Contrato de Home del Valle</h4>
                        <p style="font-size:.82rem;color:var(--text-muted);margin:0 0 .6rem;">En <strong>Armar contrato</strong> ves el contrato completo mientras llenas lo que le falta (dueña, inquilino, aval, inmueble y trato), y lo generas en PDF y en Word para la revisión legal.
                            <br><strong style="color:{{ $__av['pct'] >= 100 ? '#15803d' : '#92400e' }};">{{ $__av['listos'] }} de {{ $__av['total'] }} datos listos</strong></p>
                        <a href="{{ route('rentals.contrato', $rental) }}" class="btn btn-sm btn-primary">📝 Armar contrato</a>
                    @endif
                </div>
            </div>

            {{-- Generate from Template --}}
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:1rem;">
                    <h4 style="font-size:0.85rem; font-weight:600; margin-bottom:0.75rem;">Generar Contrato desde Plantilla</h4>
                    @if($contractTemplates->isEmpty())
                        <p style="font-size:0.85rem; color:var(--text-muted);">No hay plantillas disponibles. <a href="{{ route('admin.contract-templates.create') }}" style="color:var(--primary);">Crear plantilla</a></p>
                    @else
                        <form method="POST" action="{{ route('rentals.contracts.generate', $rental->id) }}">
                            @csrf
                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Plantilla</label>
                                    <select name="contract_template_id" class="form-select" required>
                                        @foreach($contractTemplates as $tpl)
                                            <option value="{{ $tpl->id }}">{{ $tpl->name }} ({{ $tpl->type_label }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Titulo del Contrato</label>
                                    <input type="text" name="title" class="form-input" required placeholder="Ej: Contrato de Arrendamiento - {{ $rental->property->title ?? '' }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Notas</label>
                                    <input type="text" name="notes" class="form-input" placeholder="Opcional">
                                </div>
                                <div class="form-group" style="display:flex; align-items:flex-end;">
                                    <button type="submit" class="btn btn-primary" style="width:100%;">Generar</button>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Upload External Contract --}}
            <div class="card" style="margin-bottom:1rem;">
                <div class="card-body" style="padding:1rem;">
                    <h4 style="font-size:0.85rem; font-weight:600; margin-bottom:0.75rem;">Subir Contrato Externo</h4>
                    <form method="POST" action="{{ route('rentals.contracts.upload', $rental->id) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Titulo</label>
                                <input type="text" name="title" class="form-input" required placeholder="Nombre del contrato">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tipo</label>
                                <select name="type" class="form-select" required>
                                    @foreach(\App\Models\ContractTemplate::TYPES as $tk => $tl)
                                        <option value="{{ $tk }}">{{ $tl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Archivo</label>
                                <input type="file" name="file" class="form-input" required accept=".pdf,.doc,.docx">
                            </div>
                            <div class="form-group" style="display:flex; align-items:flex-end;">
                                <button type="submit" class="btn btn-outline" style="width:100%;">Subir</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Datos del aval para el contrato (2026-12-27): el inquilino los llena en «Tu aval»; aquí los completa el asesor --}}
            @if(\App\Support\Contratos\CondicionesClausula::aplica('garantia:aval', $rental))
            @php $avC = $rental->avales->first(); $fA = fn($k) => old($k, $avC?->{$k}); @endphp
            <details style="margin-bottom:1rem;border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem;" @if(! $avC?->domicilio || ! $avC?->property_address) open @endif>
                <summary style="cursor:pointer;font-weight:700;">🛡️ Datos del aval para el contrato {{ $avC?->name ? '— ' . $avC->name : '' }}</summary>
                <form method="POST" action="{{ route('rentals.aval-contrato', $rental->id) }}" style="margin-top:.75rem;">
                    @csrf @method('PATCH')
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.6rem;">
                        @foreach(['name' => 'Nombre completo *', 'nacionalidad' => 'Nacionalidad', 'ocupacion' => 'Ocupación', 'curp' => 'CURP', 'rfc' => 'RFC', 'id_type' => 'Identificación (INE, pasaporte)', 'id_number' => 'Número de identificación', 'phone' => 'Teléfono / WhatsApp', 'email' => 'Correo'] as $k => $l)
                        <label class="form-group" style="margin:0;"><span class="form-label">{{ $l }}</span><input name="{{ $k }}" class="form-input" value="{{ $fA($k) }}" @if($k === 'name') required @endif></label>
                        @endforeach
                        <label class="form-group" style="margin:0;"><span class="form-label">Estado civil</span>
                            <select name="estado_civil" class="form-select"><option value="">—</option>@foreach(\App\Models\RentalAval::ESTADOS_CIVILES as $k => $v)<option value="{{ $k }}" @selected($fA('estado_civil') === $k)>{{ $v }}</option>@endforeach</select></label>
                        <label class="form-group" style="margin:0;"><span class="form-label">Régimen (si está casada/o)</span>
                            <select name="regimen_matrimonial" class="form-select"><option value="">—</option>@foreach(\App\Models\RentalAval::REGIMENES as $k => $v)<option value="{{ $k }}" @selected($fA('regimen_matrimonial') === $k)>{{ $v }}</option>@endforeach</select></label>
                        <label class="form-group" style="margin:0;"><span class="form-label">Nombre del cónyuge</span><input name="conyuge_nombre" class="form-input" value="{{ $fA('conyuge_nombre') }}"></label>
                    </div>
                    <label class="form-group" style="margin:.6rem 0 0;display:block;"><span class="form-label">Domicilio donde vive (para avisos)</span><input name="domicilio" class="form-input" value="{{ $fA('domicilio') }}"></label>
                    <div style="font-size:.75rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin:.75rem 0 .4rem;">Inmueble en garantía</div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.6rem;">
                        @foreach(['property_address' => 'Calle y número', 'property_colony' => 'Colonia', 'property_municipality' => 'Alcaldía o municipio', 'property_state' => 'Estado', 'property_zip' => 'C.P.', 'escritura_numero' => 'Núm. de escritura', 'property_folio_real' => 'Folio real'] as $k => $l)
                        <label class="form-group" style="margin:0;"><span class="form-label">{{ $l }}</span><input name="{{ $k }}" class="form-input" value="{{ $fA($k) }}"></label>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary" style="margin-top:.75rem;">Guardar datos del aval</button>
                </form>
            </details>
            @endif

            {{-- Contracts List --}}
            @if($rental->contracts->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                    <p style="font-size:2rem; margin-bottom:0.5rem;">&#128196;</p>
                    <p>No hay contratos en este proceso.</p>
                </div>
            @else
                @foreach($rental->contracts->sortByDesc('created_at') as $contract)
                <div class="card" style="margin-bottom:0.75rem;">
                    <div class="card-body" style="padding:1rem;">
                        <div style="display:flex; align-items:flex-start; gap:0.75rem;">
                            <div style="font-size:1.5rem; flex-shrink:0;">
                                @if($contract->is_signed) &#9989;
                                @elseif($contract->signature_status === 'pending_signature') &#9997;
                                @else &#128196;
                                @endif
                            </div>
                            <div style="flex:1; overflow:hidden;">
                                <div style="font-weight:600; font-size:0.9rem;">{{ $contract->title }}</div>
                                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.15rem;">
                                    {{ \App\Models\ContractTemplate::TYPES[$contract->type] ?? ucfirst($contract->type) }}
                                    &middot; {{ \App\Models\Contract::SOURCES[$contract->source] ?? $contract->source }}
                                    @if($contract->template) &middot; Plantilla: {{ $contract->template->name }} @endif
                                    &middot; {{ $contract->created_at->format('d/m/Y H:i') }}
                                </div>
                                @if($contract->notes)
                                <div style="font-size:0.82rem; color:var(--text-muted); margin-top:0.35rem;">{{ $contract->notes }}</div>
                                @endif
                                @if(! $contract->is_signed && $contract->clauses()->exists())
                                @php $revC = \App\Support\Contratos\RevisionLegalContrato::para($contract); @endphp
                                @if($revC['faltan'])
                                <div style="font-size:0.8rem; margin-top:0.4rem; color:#92400e;">Le faltan datos al contrato: {{ implode(' · ', $revC['faltan']) }} <a href="{{ route('rentals.contrato', $rental) }}">Completarlos en Armar contrato →</a></div>
                                @endif
                                <div style="font-size:0.78rem; margin-top:0.25rem; color:var(--text-muted);">Para la revisión legal: {{ count($revC['preguntas']) }} preguntas en la hoja «Qué revisar» del Word.</div>
                                @endif
                                @if($contract->is_signed && ($contract->signature_data['method'] ?? null) === 'papel')
                                <div style="font-size:0.8rem; margin-top:0.35rem; padding:0.35rem 0.55rem; background:rgba(16,185,129,0.08); border-radius:4px; display:inline-block;">
                                    ✍️ Firmado en persona el {{ $contract->signed_at?->format('d/m/Y') }}
                                    @if($contract->firmado_path) &middot; <a href="{{ route('contracts.firmado', $contract->id) }}" target="_blank" style="font-weight:600;">📎 Ver contrato firmado</a> @endif
                                    <span style="color:var(--text-muted);">&middot; lo subió {{ $contract->signature_data['subido_por'] ?? '' }}</span>
                                </div>
                                @elseif($contract->is_signed)
                                <div style="font-size:0.78rem; margin-top:0.35rem; padding:0.3rem 0.5rem; background:rgba(16,185,129,0.08); border-radius:4px; display:inline-block;">
                                    Firmado por: {{ $contract->signature_data['signer_name'] ?? '' }}
                                    ({{ $contract->signature_data['signer_email'] ?? '' }})
                                    &middot; {{ $contract->signed_at->format('d/m/Y H:i') }}
                                    &middot; IP: {{ $contract->signature_data['ip'] ?? '' }}
                                </div>
                                @endif
                            </div>
                            <div>
                                <span class="badge badge-{{ match($contract->signature_status) { 'signed' => 'green', 'pending_signature' => 'yellow', default => 'blue' } }}">
                                    {{ $contract->signature_status_label }}
                                </span>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div style="display:flex; gap:0.5rem; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border); flex-wrap:wrap;">
                            {{-- Contrato con cláusulas estructuradas (carátula): el PDF vive en la versión
                                 actual, no en generated_html/pdf_path del Contract (2026-11-03). --}}
                            @if($contract->currentVersion)
                            <a href="{{ route('contracts.versions.pdf', [$contract->id, $contract->currentVersion->id]) }}" class="btn btn-sm btn-outline" target="_blank" title="Portada, hojas numeradas y rúbricas, como se imprime">📄 Ver PDF (v{{ $contract->currentVersion->version_number }}{{ $contract->currentVersion->es_borrador ? ' · borrador' : '' }})</a>
                            <a href="{{ route('contracts.versions.download', [$contract->id, $contract->currentVersion->id]) }}" class="btn btn-sm btn-outline">&#8615; Descargar PDF</a>
                            @if($contract->clauses()->exists())
                            <a href="{{ route('contracts.edit-document', $contract->id) }}" class="btn btn-sm btn-outline">✎ Revisar y editar cláusulas</a>
                            <a href="{{ route('contracts.revision-legal', $contract->id) }}" class="btn btn-sm btn-outline">📝 Word para revisión legal</a>
                            @endif
                            @else
                            @if($contract->generated_html)
                            <a href="{{ route('contracts.preview', $contract->id) }}" class="btn btn-sm btn-outline" target="_blank">Vista Previa</a>
                            @endif
                            @if($contract->pdf_path)
                            <a href="{{ route('contracts.download', $contract->id) }}" class="btn btn-sm btn-outline">&#8615; Descargar PDF</a>
                            @endif
                            @endif

                            @if(!$contract->is_signed)
                                @if($contract->signature_status !== 'pending_signature')
                                <form method="POST" action="{{ route('contracts.send-signature', $contract->id) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline">&#9997; Enviar a Firma</button>
                                </form>
                                @endif

                                {{-- 📎 Firmado en papel (2026-12-30): se imprimió y se firmó en persona --}}
                                <button type="button" class="btn btn-sm btn-primary" onclick="var f=document.getElementById('papelForm-{{ $contract->id }}'); f.style.display = f.style.display === 'none' ? 'block' : 'none';">
                                    📎 Ya se firmó en papel
                                </button>

                                {{-- Quick Sign --}}
                                <button type="button" class="btn btn-sm btn-outline" title="Confirmación digital con nombre, correo e IP" onclick="document.getElementById('signForm-{{ $contract->id }}').style.display = document.getElementById('signForm-{{ $contract->id }}').style.display === 'none' ? 'flex' : 'none';">
                                    Firma digital
                                </button>
                            @endif

                            <form method="POST" action="{{ route('contracts.destroy', $contract->id) }}" style="display:inline; margin-left:auto;" onsubmit="return confirm('Eliminar este contrato?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        </div>

                        @if(!$contract->is_signed)
                        <div id="papelForm-{{ $contract->id }}" style="display:none; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border);">
                            <form method="POST" action="{{ route('contracts.firmado-papel', $contract->id) }}" enctype="multipart/form-data" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:flex-end;">
                                @csrf
                                <div class="form-group" style="flex:2; min-width:220px; margin:0;">
                                    <label class="form-label" style="font-size:0.75rem;">Contrato firmado escaneado (todas las hojas, PDF o foto)</label>
                                    <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required data-sin-paginas-clave class="form-input">
                                </div>
                                <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                                    <label class="form-label" style="font-size:0.75rem;">Fecha de firma</label>
                                    <input type="date" name="fecha_firma" class="form-input" required value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
                                </div>
                                <button type="submit" class="btn btn-primary" onclick="this.form.reportValidity() && (this.textContent='Subiendo…')">Subir y marcar firmado</button>
                            </form>
                            <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.35rem;">Revisa que vengan las firmas y rúbricas de todas las partes en cada hoja. Hasta 20 MB.</div>
                        </div>
                        @endif

                        {{-- Sign Form (hidden) --}}
                        @if(!$contract->is_signed)
                        <div id="signForm-{{ $contract->id }}" style="display:none; gap:0.5rem; align-items:flex-end; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border);">
                            <form method="POST" action="{{ route('contracts.sign', $contract->id) }}" style="display:flex; gap:0.5rem; width:100%; align-items:flex-end;">
                                @csrf
                                <div class="form-group" style="flex:1; margin:0;">
                                    <label class="form-label" style="font-size:0.75rem;">Nombre del firmante</label>
                                    <input type="text" name="signer_name" class="form-input" required placeholder="Nombre completo">
                                </div>
                                <div class="form-group" style="flex:1; margin:0;">
                                    <label class="form-label" style="font-size:0.75rem;">Email del firmante</label>
                                    <input type="email" name="signer_email" class="form-input" required placeholder="email@ejemplo.com">
                                </div>
                                <button type="submit" class="btn btn-primary" onclick="return confirm('Al firmar, se registra su IP y fecha/hora como confirmacion digital. Continuar?')">Confirmar Firma</button>
                            </form>
                        </div>
                        @endif
                    </div>
                </div>
                @endforeach
            @endif
        </div>

        {{-- TAB: Tasks --}}
        <div class="tab-content" id="tab-tasks">
            @if($rental->tasks->isEmpty())
                <div style="text-align:center; padding:2rem; color:var(--text-muted);">
                    <p>Sin tareas asignadas a este proceso.</p>
                    <a href="{{ route('tasks.create') }}?rental_process_id={{ $rental->id }}" class="btn btn-primary" style="margin-top:0.5rem;">+ Nueva Tarea</a>
                </div>
            @else
                <div style="margin-bottom:0.75rem;">
                    <a href="{{ route('tasks.create') }}?rental_process_id={{ $rental->id }}" class="btn btn-sm btn-outline">+ Nueva Tarea</a>
                </div>
                @foreach($rental->tasks->sortByDesc('created_at') as $task)
                <div class="card" style="margin-bottom:0.5rem;">
                    <div class="card-body" style="padding:0.75rem 1rem; display:flex; align-items:center; gap:0.75rem;">
                        <span style="font-size:1.1rem;">
                            @if($task->status === 'completed') &#9745;
                            @elseif($task->status === 'in_progress') &#9193;
                            @else &#9744;
                            @endif
                        </span>
                        <div style="flex:1;">
                            <div style="font-size:0.88rem; font-weight:500; {{ $task->status === 'completed' ? 'text-decoration:line-through; opacity:0.6;' : '' }}">
                                {{ $task->title }}
                            </div>
                            <div style="font-size:0.72rem; color:var(--text-muted);">
                                {{ $task->user->name ?? '' }}
                                @if($task->due_date)
                                    &middot; Vence: {{ $task->due_date->format('d/m/Y') }}
                                    @if($task->status !== 'completed' && $task->due_date->isPast())
                                        <span class="badge badge-red">Vencida</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                        <span class="badge badge-{{ match($task->status) { 'completed' => 'green', 'in_progress' => 'blue', 'cancelled' => 'red', default => 'yellow' } }}">
                            {{ match($task->status) { 'completed' => 'Completada', 'in_progress' => 'En progreso', 'cancelled' => 'Cancelada', default => 'Pendiente' } }}
                        </span>
                    </div>
                </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// La pestaña activa se recuerda (2026-12-29): al generar, subir o guardar algo la página regresa a la misma pestaña,
// no a Timeline. Se guarda por trato en sessionStorage; una liga con #tab-xxx (o #xxx) manda sobre lo guardado.
var HDV_TAB_KEY = 'hdv-tab:' + location.pathname;
function switchTab(tabName) {
    if (!document.getElementById('tab-' + tabName)) return;
    try { sessionStorage.setItem(HDV_TAB_KEY, tabName); } catch (e) {}
    document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('active'); });
    document.querySelectorAll('.tab-content').forEach(function(c) { c.classList.remove('active'); });
    var panel = document.getElementById('tab-' + tabName);
    if (panel) panel.classList.add('active');
    // También se llama desde la franja de pendientes (sin evento de clic en el botón)
    var btn = document.querySelector('.tab-btn[onclick*="switchTab(\'' + tabName + '\')"]');
    if (btn) btn.classList.add('active');
}
(function () {
    var h = (location.hash || '').replace(/^#(tab-)?/, '');
    var guardada = null;
    try { guardada = sessionStorage.getItem(HDV_TAB_KEY); } catch (e) {}
    var t = (h && document.getElementById('tab-' + h)) ? h : guardada;
    if (t && t !== 'timeline' && document.getElementById('tab-' + t)) switchTab(t);
})();
</script>
@endsection
