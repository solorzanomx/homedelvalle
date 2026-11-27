{{-- Datos SEDUVI + catastro guardados con la valuación (PredioLookupService::paraValuacion). --}}
@php $sd = $valuation->seduvi_data; @endphp
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;">
        <h3 class="card-title">Uso de suelo y catastro</h3>
        @if($sd && ($sd['encontrado'] ?? false))
        <a href="{{ route('catastro-bj.index', ['dir_calle' => $sd['consulta']['calle'], 'dir_numero' => $sd['consulta']['numero'], 'dir_colonia' => $sd['ficha']['colonia'] ?? null]) }}"
           style="font-size:.78rem;font-weight:600;color:var(--primary);">Ver ficha completa del predio →</a>
        @endif
    </div>
    <div class="card-body">
        @if(!$sd)
            <p style="font-size:.83rem;color:var(--text-muted);margin:0;">Sin datos: la dirección no trae calle y número reconocibles. Edita la valuación y llena <strong>Datos oficiales del predio</strong>.</p>
        @elseif(!($sd['encontrado'] ?? false))
            <p style="font-size:.83rem;color:#b45309;margin:0;">No se encontró <strong>{{ $sd['consulta']['calle'] }} {{ $sd['consulta']['numero'] }}</strong> en SEDUVI ni en catastro. Edita la valuación y prueba con menos palabras de la calle o revisa el número.</p>
        @else
            @php $f = $sd['ficha']; $u = $sd['unidad'] ?? null; @endphp
            <div style="font-size:.85rem;font-weight:700;margin-bottom:.6rem;">{{ $f['direccion'] }} <span style="font-weight:400;color:var(--text-muted);">· {{ $f['colonia'] }}{{ $f['cp'] ? ' · C.P. ' . $f['cp'] : '' }}</span></div>
            @php
                $cells = [
                    ['Zonificación', $f['niveles'] !== null ? 'H ' . $f['niveles'] . '/' . ($f['area_libre'] ?? '—') : '—', $f['uso'] ?? ''],
                    ['Niveles permitidos', $f['niveles'] ?? '—', 'Área libre ' . ($f['area_libre'] !== null ? $f['area_libre'] . '%' : '—')],
                    ['Terreno', $f['terreno'] ? number_format($f['terreno'], 0) . ' m²' : '—', $f['terreno_seduvi'] ? 'SEDUVI' : 'Catastro'],
                    ['Construcción máxima', $f['construible'] ? number_format($f['construible'], 0) . ' m²' : '—', 'Estimado'],
                    ['Viviendas máximas', $f['viviendas'] ?? '—', $f['m2_por_vivienda'] ? '1 por cada ' . $f['m2_por_vivienda'] . ' m²' : ''],
                    ['Cuentas prediales', $f['cuentas'], $f['es_condominio'] ? 'Condominio' : ''],
                    ['Construcción registrada', $f['construccion_total'] ? number_format($f['construccion_total'], 0) . ' m²' : '—', $f['es_condominio'] ? 'Todo el edificio' : 'Catastro 2021'],
                    ['Año de construcción', $f['anio'] ?? '—', ''],
                    ['Valor catastral del suelo', $f['valor_unitario_suelo'] ? '$' . number_format($f['valor_unitario_suelo'], 0) . '/m²' : '—', 'Fiscal, no comercial'],
                ];
                if ($f['es_condominio'] && $f['mediana_depto']) $cells[] = ['Depto típico del edificio', number_format($f['mediana_depto'], 0) . ' m²', 'Mediana'];
            @endphp
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:.5rem;">
                @foreach($cells as [$l, $v, $sub])
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.5rem .7rem;">
                    <div style="font-size:.68rem;color:var(--text-muted);font-weight:600;">{{ $l }}</div>
                    <div style="font-size:.95rem;font-weight:800;">{{ $v }}</div>
                    @if($sub)
                    <div style="font-size:.68rem;color:var(--text-muted);">{{ $sub }}</div>
                    @endif
                </div>
                @endforeach
            </div>
            @if($u && $f['es_condominio'])
            <div style="margin-top:.75rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:.6rem .8rem;font-size:.83rem;">
                <strong>Depto valuado ({{ $u['interior'] }}):</strong>
                {{ $u['construccion'] !== null ? number_format($u['construccion'], 2) . ' m² de construcción' : '—' }}
                · indiviso {{ $u['terreno'] !== null ? number_format($u['terreno'], 2) . ' m²' : '—' }}
                · año {{ $u['anio'] ?? '—' }}
                @if($valuation->input_m2_const && $u['construccion'] && abs($valuation->input_m2_const - $u['construccion']) / $u['construccion'] > 0.1)
                <div style="color:#b45309;margin-top:.25rem;">Ojo: capturaste {{ number_format($valuation->input_m2_const, 0) }} m² y catastro registra {{ number_format($u['construccion'], 0) }} m².</div>
                @endif
            </div>
            @elseif($f['es_condominio'] && !empty($sd['consulta']['interior']))
            <p style="font-size:.78rem;color:#b45309;margin:.6rem 0 0;">No encontramos el depto "{{ $sd['consulta']['interior'] }}" entre las cuentas del edificio.</p>
            @endif
            <p style="font-size:.72rem;color:var(--text-muted);margin:.7rem 0 0;">SEDUVI 2023 y catastro 2021, consultados el {{ \Carbon\Carbon::parse($sd['consultado_at'])->format('d/m/Y') }}. La construcción máxima es estimada (terreno × (1 − área libre) × niveles).</p>
        @endif
    </div>
</div>
