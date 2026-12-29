@extends('layouts.portal')

@section('title', 'Resultado de la investigación')

@section('content')
@php
    $decision     = $inv->owner_decision;
    $alreadyDone  = in_array($decision, ['approved', 'declined']);
    $addr         = $rental->property?->address ?? '—';
    $colony       = $rental->property?->colony ? ', ' . $rental->property->colony : '';

    // Semáforo relación renta/ingreso
    $ratio        = $inv->rent_income_ratio;
    $ratioColor   = $inv->rent_income_ratio_color;
    $ratioLabel   = $inv->rent_income_ratio_label;

    // Colores recomendación
    $recColors = ['approve' => '#10b981', 'conditional' => '#f59e0b', 'decline' => '#ef4444'];
    $recBgs    = ['approve' => '#dcfce7', 'conditional' => '#fef3c7', 'decline' => '#fee2e2'];
    $recColor  = $recColors[$inv->asesor_recommendation] ?? '#94a3b8';
    $recBg     = $recBgs[$inv->asesor_recommendation] ?? '#f1f5f9';

    // Estado decisión
    $decisionConfigs = [
        'approved'  => ['bg' => '#dcfce7', 'color' => '#166534', 'label' => '✓ Confirmaste: pasamos al contrato'],
        'declined'  => ['bg' => '#fee2e2', 'color' => '#991b1b', 'label' => '✕ Decidiste no rentarle'],
        'more_info' => ['bg' => '#fef3c7', 'color' => '#92400e', 'label' => '→ Nos pediste aclarar algo: tu asesor te contactará'],
    ];
    $decisionCfg = $decisionConfigs[$decision] ?? null;
@endphp

{{-- Resultado de la investigación (2026-12-27, App\Support\ResultadoInvestigacion): la dueña ya eligió al
     inquilino; aquí le entregamos lo que comprobamos y confirma para pasar a contrato. Nunca el ingreso exacto. --}}
@php
    $res = \App\Support\ResultadoInvestigacion::para($rental);
    $cand = $res['candidato'];
    $nombreInq = $cand['nombre'] ?: 'el inquilino';
    $marca = fn($ok) => $ok === null ? ['•', '#64748b', '#f1f5f9'] : ($ok ? ['✓', '#166534', '#dcfce7'] : ['…', '#92400e', '#fef3c7']);
@endphp

<div class="page-header" style="margin-bottom:1.25rem;">
    <div>
        <a href="{{ route('portal.rentals.show', $rental->id) }}"
           style="font-size:.8rem;color:var(--text-muted);display:inline-flex;align-items:center;gap:.3rem;margin-bottom:.5rem;">
            &#8592; Volver al proceso
        </a>
        <h2 style="font-size:1.3rem;font-weight:800;color:var(--text);margin:0;">Resultado de la investigación</h2>
        <p style="font-size:.85rem;color:var(--text-muted);margin:.3rem 0 0;">{{ $addr }}{{ $colony }}</p>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-body">
        <p style="margin:0;font-size:.92rem;color:var(--text);line-height:1.6;">
            Elegiste a <strong>{{ $nombreInq }}</strong> para rentar tu inmueble. Antes de firmar revisamos su identidad, sus ingresos, su historial y su garantía. Esto es lo que comprobamos.
        </p>
    </div>
</div>

{{-- Banner si ya tomó decisión --}}
@if($decisionCfg)
<div style="background:{{ $decisionCfg['bg'] }};border-radius:12px;padding:1rem 1.25rem;margin-bottom:1rem;display:flex;align-items:center;gap:.75rem;">
    <div>
        <div style="font-size:.85rem;font-weight:700;color:{{ $decisionCfg['color'] }};">{{ $decisionCfg['label'] }}</div>
        @if($inv->owner_decision_notes)
        <div style="font-size:.8rem;color:{{ $decisionCfg['color'] }};opacity:.8;margin-top:.2rem;">Tu nota: "{{ $inv->owner_decision_notes }}"</div>
        @endif
    </div>
</div>
@endif

<div class="inv-grid">

    {{-- Trabajo e ingresos --}}
    <div class="card">
        <div class="card-header"><h3>Trabajo e ingresos</h3></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:.7rem;">
            @foreach(['Ocupación' => $cand['ocupacion'], 'Empresa' => $cand['empresa'], 'Antigüedad' => $cand['antiguedad'] !== null ? $cand['antiguedad'] . ' ' . ($cand['antiguedad'] == 1 ? 'año' : 'años') : null, 'Tipo de ingreso' => $cand['tipo_ingreso']] as $lbl => $val)
            @if($val)
            <div>
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);">{{ $lbl }}</div>
                <div style="font-size:.92rem;font-weight:600;color:var(--text);">{{ $val }}</div>
            </div>
            @endif
            @endforeach

            @if($res['ratio'] !== null)
            <div style="background:#f8fafc;border-radius:10px;padding:.8rem 1rem;">
                <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);margin-bottom:.3rem;">La renta frente a su ingreso</div>
                <div style="display:flex;align-items:baseline;gap:.5rem;">
                    <span style="font-size:1.5rem;font-weight:800;color:{{ $res['ratio_color'] }};">{{ $res['ratio'] }}%</span>
                    <span style="font-size:.82rem;font-weight:700;color:{{ $res['ratio_color'] }};">{{ $res['ratio_label'] }}</span>
                </div>
                <div style="font-size:.78rem;color:var(--text-muted);margin-top:.2rem;">De cada $100 que gana, ${{ round($res['ratio']) }} se irían a la renta. Lo sano es hasta 35.</div>
            </div>
            @endif
        </div>
    </div>

    {{-- Lo que comprobamos --}}
    <div class="card">
        <div class="card-header"><h3>Lo que comprobamos</h3></div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:.55rem;">
            @foreach($res['puntos'] as $p)
            @php [$ic, $col, $bg] = $marca($p['ok']); @endphp
            <div style="display:flex;gap:.6rem;align-items:flex-start;">
                <span style="flex-shrink:0;width:1.4rem;height:1.4rem;border-radius:50%;background:{{ $bg }};color:{{ $col }};font-weight:800;font-size:.75rem;display:flex;align-items:center;justify-content:center;">{{ $ic }}</span>
                <div>
                    <div style="font-size:.85rem;font-weight:700;color:var(--text);">{{ $p['titulo'] }}</div>
                    <div style="font-size:.8rem;color:var(--text-muted);">{{ $p['detalle'] }}</div>
                    @if(! empty($p['comprobante']))<a href="{{ route('portal.documents.preview', $p['comprobante']) }}" target="_blank" style="font-size:.78rem;color:var(--primary);font-weight:600;">Ver comprobante del INE →</a>@endif
                </div>
            </div>
            @endforeach
            @if($inv->credit_notes)
            <p style="font-size:.8rem;color:var(--text-muted);margin:.25rem 0 0;line-height:1.5;">{{ $inv->credit_notes }}</p>
            @endif
            @if($inv->references_notes)
            <p style="font-size:.8rem;color:var(--text-muted);margin:.25rem 0 0;line-height:1.5;">{{ $inv->references_notes }}</p>
            @endif
        </div>
    </div>

    {{-- Garantía --}}
    <div class="card" style="grid-column:1 / -1;">
        <div class="card-header"><h3>{{ $res['garantia']['titulo'] }}</h3>
            @php [$ic, $col, $bg] = $marca($res['garantia']['ok']); @endphp
            <span style="background:{{ $bg }};color:{{ $col }};font-size:.72rem;font-weight:700;padding:.25rem .7rem;border-radius:20px;">{{ $res['garantia']['ok'] ? 'Completa' : 'En revisión' }}</span>
        </div>
        <div class="card-body" style="display:flex;flex-direction:column;gap:.45rem;">
            @foreach($res['garantia']['lineas'] as $l)
            @php [$ic, $col, $bg] = $marca($l['ok']); @endphp
            <div style="display:flex;gap:.6rem;align-items:center;">
                <span style="flex-shrink:0;width:1.4rem;height:1.4rem;border-radius:50%;background:{{ $bg }};color:{{ $col }};font-weight:800;font-size:.75rem;display:flex;align-items:center;justify-content:center;">{{ $ic }}</span>
                <span style="font-size:.85rem;color:var(--text);">{{ $l['texto'] }}@if(! empty($l['comprobante'])) · <a href="{{ route('portal.documents.preview', $l['comprobante']) }}" target="_blank" style="color:var(--primary);font-weight:600;">Ver comprobante</a>@endif</span>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Opinión del asesor --}}
    @if($inv->asesor_notes || $inv->asesor_recommendation)
    <div class="card" style="grid-column:1 / -1;">
        <div class="card-header">
            <h3>Nuestra recomendación</h3>
            @if($inv->asesor_recommendation)
            <span style="background:{{ $recBg }};color:{{ $recColor }};font-size:.72rem;font-weight:700;padding:.25rem .7rem;border-radius:20px;">{{ $inv->recommendation_label }}</span>
            @endif
        </div>
        @if($inv->asesor_notes)
        <div class="card-body">
            <p style="margin:0;font-size:.9rem;color:var(--text);line-height:1.7;">{{ $inv->asesor_notes }}</p>
        </div>
        @endif
    </div>
    @endif

</div>{{-- /grid --}}

{{-- Bloque 5: Decisión del propietario --}}
@if(!$alreadyDone)
<div class="card" style="margin-top:.5rem;border:2px solid #e0e7ff;">
    <div class="card-header" style="background:#f5f3ff;">
        <h3 style="color:#3730a3;">¿Pasamos al contrato?</h3>
        <span style="font-size:.78rem;color:#6366f1;font-weight:500;">Esta acción notificará a tu asesor de inmediato</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('portal.rentals.investigacion.decision', $rental->id) }}" id="decision-form">
            @csrf

            <div class="decision-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:.75rem;margin-bottom:1.25rem;">
                {{-- Aprobar --}}
                <label style="cursor:pointer;">
                    <input type="radio" name="owner_decision" value="approved" style="display:none;" onchange="selectDecision(this)">
                    <div class="decision-card" data-value="approved"
                         style="border:2px solid var(--border);border-radius:12px;padding:1rem;text-align:center;transition:all .15s;">
                        <div style="font-size:1.5rem;margin-bottom:.4rem;">✓</div>
                        <div style="font-size:.85rem;font-weight:700;color:#166534;">Todo en orden</div>
                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:.25rem;">Preparamos el contrato</div>
                    </div>
                </label>

                {{-- Más información --}}
                <label style="cursor:pointer;">
                    <input type="radio" name="owner_decision" value="more_info" style="display:none;" onchange="selectDecision(this)">
                    <div class="decision-card" data-value="more_info"
                         style="border:2px solid var(--border);border-radius:12px;padding:1rem;text-align:center;transition:all .15s;">
                        <div style="font-size:1.5rem;margin-bottom:.4rem;">?</div>
                        <div style="font-size:.85rem;font-weight:700;color:#92400e;">Tengo una duda</div>
                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:.25rem;">Tu asesor te contactará pronto</div>
                    </div>
                </label>

                {{-- Declinar --}}
                <label style="cursor:pointer;">
                    <input type="radio" name="owner_decision" value="declined" style="display:none;" onchange="selectDecision(this)">
                    <div class="decision-card" data-value="declined"
                         style="border:2px solid var(--border);border-radius:12px;padding:1rem;text-align:center;transition:all .15s;">
                        <div style="font-size:1.5rem;margin-bottom:.4rem;">✕</div>
                        <div style="font-size:.85rem;font-weight:700;color:#991b1b;">Ya no quiero rentarle</div>
                        <div style="font-size:.72rem;color:var(--text-muted);margin-top:.25rem;">Buscamos otro inquilino</div>
                    </div>
                </label>
            </div>

            <div class="form-group" style="margin-bottom:1.25rem;">
                <label class="form-label">Nota para tu asesor <span style="font-weight:400;color:var(--text-muted);">(opcional)</span></label>
                <textarea name="owner_decision_notes" class="form-textarea" rows="3" maxlength="800"
                          placeholder="¿Tienes alguna duda, condición o comentario para tu asesor?"></textarea>
            </div>

            <button type="submit" id="btn-submit" class="btn btn-primary" disabled
                    style="width:100%;justify-content:center;font-size:.95rem;padding:.7rem;">
                Enviar mi respuesta
            </button>
        </form>
    </div>
</div>
@endif

@endsection

@section('styles'){{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles'). --}}
.inv-grid { display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1rem; }
@media (max-width: 700px) { .inv-grid { grid-template-columns:1fr; } }
.decision-card:hover {
    border-color: var(--primary) !important;
    background: #f5f3ff;
}
.decision-card.selected-approved  { border-color:#10b981 !important; background:#dcfce7; }
.decision-card.selected-declined  { border-color:#ef4444 !important; background:#fee2e2; }
.decision-card.selected-more_info { border-color:#f59e0b !important; background:#fef3c7; }
@endsection

@push('scripts')
<script>
function selectDecision(radio) {
    document.querySelectorAll('.decision-card').forEach(c => {
        c.className = 'decision-card';
        c.style.cssText = 'border:2px solid var(--border);border-radius:12px;padding:1rem;text-align:center;transition:all .15s;';
    });
    var card = document.querySelector('.decision-card[data-value="' + radio.value + '"]');
    if (card) card.classList.add('selected-' + radio.value);
    document.getElementById('btn-submit').disabled = false;
}
</script>
@endpush
