{{-- 🧭 Camino de este lead (CaminoLead, 2026-12-17, docs/funcionalidades/camino-del-lead.md). Ficha del CRM y app (movil). --}}
@php
    $movil = $movil ?? false;
    $cam = \App\Support\CaminoLead::estado($lead);
    $esHerencia = \App\Support\CaminoLead::camino($lead) === 'herencia';
    $fs = $movil ? '15px' : '.84rem';
    $act = $cam['terminado'] ? null : $cam['pasos'][$cam['actual']];
@endphp
<div class="camino-lead" style="background:#fff;border:1px solid #c7d2fe;border-left:4px solid #2563eb;border-radius:10px;padding:{{ $movil ? '12px' : '.8rem 1rem' }};margin-bottom:{{ $movil ? '10px' : '1rem' }};font-size:{{ $fs }};color:#1f2937;">
    <div style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;align-items:baseline;margin-bottom:.45rem;">
        <strong style="color:#1e3a8a;">🧭 Camino · {{ $cam['nombre'] }}</strong>
        <span style="font-weight:600;color:{{ $cam['terminado'] ? '#15803d' : '#2563eb' }};">{{ $cam['terminado'] ? 'Completo ✓' : 'Paso ' . ($cam['actual'] + 1) . ' de ' . $cam['total'] }}</span>
    </div>

    <div style="display:flex;gap:.3rem;flex-wrap:wrap;margin-bottom:.55rem;">
        @foreach($cam['pasos'] as $i => $p)
            <span title="{{ $p['hacer'] }}{{ $p['por'] === 'marca' && $p['marca'] ? ' — marcado ' . \Illuminate\Support\Carbon::parse($p['marca']['at'])->translatedFormat('d M') . ($p['marca']['por'] ? ' por ' . $p['marca']['por'] : '') : '' }}"
                  style="padding:.15rem .55rem;border-radius:999px;font-size:{{ $movil ? '13px' : '.74rem' }};{{ $i === $cam['actual'] ? 'background:#2563eb;color:#fff;font-weight:700;' : ($p['hecho'] ? 'background:#dcfce7;color:#166534;' : 'background:#f1f5f9;color:#64748b;') }}">{{ $p['hecho'] ? '✓' : $i + 1 }} {{ $p['titulo'] }}</span>
        @endforeach
    </div>

    @if($act)
        <div style="background:#eff6ff;border-radius:8px;padding:.5rem .65rem;margin-bottom:.45rem;">
            <strong>Ahora:</strong> {{ $act['hacer'] }}
            <div style="margin-top:.25rem;color:#475569;font-size:{{ $movil ? '13px' : '.76rem' }};">Herramienta: {{ $act['herramienta'] }}@if($act['senal'] && ! $esHerencia) · avanza solo cuando el CRM lo detecta @endif</div>
        </div>
        @if($esHerencia)
            <div style="color:#475569;font-size:{{ $movil ? '13px' : '.78rem' }};margin-bottom:.4rem;">Avanza con la <strong>🧭 Ruta de la herencia</strong> ({{ $movil ? 'abajo' : 'en Respuesta sugerida' }}): ahí se anotan sus datos y los pasos.</div>
        @elseif(! $act['senal'] || ! $movil)
            <form method="POST" action="{{ route('admin.form-submissions.camino', $lead) }}" style="display:inline">@csrf
                <input type="hidden" name="paso" value="{{ $cam['actual'] + 1 }}"><input type="hidden" name="hecho" value="1">
                <button type="submit" class="{{ $movil ? 'btn gris' : 'btn btn-sm btn-outline' }}" style="{{ $movil ? '' : 'font-size:.76rem' }}">✓ Hecho: {{ $act['titulo'] }}</button>
            </form>
        @endif
    @endif
    @php $ultimaMarca = collect($cam['pasos'])->keys()->filter(fn ($i) => $cam['pasos'][$i]['por'] === 'marca')->last(); @endphp
    @if($ultimaMarca !== null && ! $esHerencia)
        <form method="POST" action="{{ route('admin.form-submissions.camino', $lead) }}" style="display:inline">@csrf
            <input type="hidden" name="paso" value="{{ $ultimaMarca + 1 }}"><input type="hidden" name="hecho" value="0">
            <button type="submit" style="background:none;border:0;color:#64748b;font-size:{{ $movil ? '13px' : '.74rem' }};text-decoration:underline;cursor:pointer;">Deshacer «{{ $cam['pasos'][$ultimaMarca]['titulo'] }}»</button>
        </form>
    @endif

    <div style="margin-top:.5rem;font-size:{{ $movil ? '13px' : '.78rem' }};color:#7f1d1d;"><strong>⚠ Nunca:</strong> {{ implode(' ', array_slice($cam['nunca'], 0, 3)) }}</div>
    <div style="margin-top:.2rem;font-size:{{ $movil ? '13px' : '.78rem' }};color:#374151;"><strong>👤 Pásalo al broker si:</strong> {{ implode(' ', $cam['broker']) }}</div>
</div>
