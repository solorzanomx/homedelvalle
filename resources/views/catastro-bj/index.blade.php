@extends('layouts.app-sidebar')
@section('title', 'Consulta de predios BJ')

@section('content')
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1.25rem; flex-wrap:wrap; gap:.75rem; }
.btn { display:inline-flex; align-items:center; gap:.4rem; padding:.55rem 1.1rem; border-radius:8px; font-size:.85rem; font-weight:600; cursor:pointer; border:none; text-decoration:none; }
.btn-primary { background:var(--primary); color:#fff; }
.btn-outline { background:#fff; color:var(--text); border:1px solid var(--border); }
.card { background:#fff; border-radius:12px; border:1px solid var(--border); }
table { width:100%; border-collapse:collapse; }
thead th { padding:.65rem 1rem; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--text-muted); border-bottom:1px solid var(--border); text-align:left; background:#fafafa; white-space:nowrap; }
tbody td { padding:.6rem 1rem; font-size:.83rem; border-bottom:1px solid var(--border); vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
td.num, th.num { text-align:right; white-space:nowrap; }
.badge { display:inline-block; padding:.15rem .55rem; border-radius:999px; font-size:.72rem; font-weight:600; background:#eff6ff; color:#1d4ed8; }
.search-card { padding:1.1rem 1.2rem; margin-bottom:1.25rem; }
.search-title { font-size:1rem; font-weight:700; margin:0 0 .2rem; }
.search-sub { font-size:.8rem; color:var(--text-muted); margin:0 0 .85rem; }
.filter-form { display:flex; gap:.6rem; flex-wrap:wrap; align-items:flex-end; }
.filter-field { display:flex; flex-direction:column; gap:.3rem; }
.filter-field label { font-size:.72rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.03em; }
.filter-field input, .filter-field select { border:1px solid var(--border); border-radius:8px; padding:.5rem .65rem; font-size:.85rem; min-width:150px; }
.stats-row { display:flex; gap:.6rem; flex-wrap:wrap; }
.stat-chip { background:#fff; border:1px solid var(--border); border-radius:10px; padding:.45rem .85rem; font-size:.78rem; color:var(--text-muted); }
.stat-chip strong { color:var(--text); }
.empty { text-align:center; padding:2.5rem 2rem; color:var(--text-muted); font-size:.88rem; }
.aviso { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:10px; padding:.7rem 1rem; font-size:.83rem; margin-bottom:1rem; }
.ficha { margin-bottom:1.25rem; overflow:hidden; }
.ficha-head { padding:1rem 1.2rem; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; gap:1rem; flex-wrap:wrap; align-items:flex-start; }
.ficha-dir { font-size:1.15rem; font-weight:800; margin:0; }
.ficha-col { font-size:.82rem; color:var(--text-muted); margin-top:.15rem; }
.ficha-links { display:flex; gap:.5rem; flex-wrap:wrap; }
.ficha-links a.val-link { background:var(--primary); color:#fff; border-color:var(--primary); }
.unit-val { font-size:.75rem; font-weight:600; color:var(--primary); text-decoration:none; white-space:nowrap; }
.ficha-links a { font-size:.78rem; font-weight:600; color:var(--primary); text-decoration:none; border:1px solid var(--border); border-radius:8px; padding:.35rem .7rem; }
.ficha-section { padding:1rem 1.2rem; border-bottom:1px solid var(--border); }
.ficha-section:last-child { border-bottom:none; }
.ficha-label { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--text-muted); margin-bottom:.6rem; }
.kpis { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:.6rem; }
.kpi { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:.6rem .8rem; }
.kpi.hl { background:#eff6ff; border-color:#bfdbfe; }
.kpi-l { font-size:.7rem; color:var(--text-muted); font-weight:600; }
.kpi-v { font-size:1.05rem; font-weight:800; color:var(--text); margin-top:.1rem; }
.kpi-s { font-size:.7rem; color:var(--text-muted); margin-top:.1rem; line-height:1.35; }
.nota { font-size:.74rem; color:var(--text-muted); margin-top:.6rem; line-height:1.5; }
.unit-filter { border:1px solid var(--border); border-radius:8px; padding:.4rem .6rem; font-size:.82rem; min-width:220px; margin-bottom:.6rem; }
.units-wrap { max-height:420px; overflow:auto; border:1px solid var(--border); border-radius:10px; }
.units-wrap thead th { position:sticky; top:0; }
details.lista > summary { cursor:pointer; list-style:none; padding:1rem 1.2rem; font-weight:700; font-size:1rem; }
details.lista > summary::-webkit-details-marker { display:none; }
details.lista > summary span { font-weight:400; font-size:.8rem; color:var(--text-muted); margin-left:.4rem; }
.lista-body { padding:0 1.2rem 1.2rem; }
</style>

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="Consulta de predios — Benito Juárez" sub="Uso de suelo (SEDUVI) y catastro 2021 en una sola ficha. Datos públicos; no sustituyen un certificado de uso de suelo.">
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Terrenos (SEDUVI)</div><div class="ui-num sm">{{ number_format($stats['total_zonificacion']) }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Cuentas prediales (catastro)</div><div class="ui-num sm">{{ number_format($stats['total_catastro']) }}</div></div>
    </div>
</x-ui.franja>

{{-- ═══ 1. Buscar por dirección ═══ --}}
<div class="card search-card">
    <p class="search-title">Buscar por dirección</p>
    <p class="search-sub">Casa, terreno o edificio: te muestra cuántos niveles se permiten, qué se puede construir y, si es edificio, cada departamento con sus m².</p>
    <form method="GET" class="filter-form">
        <div class="filter-field">
            <label>Calle</label>
            <input type="text" name="dir_calle" value="{{ request('dir_calle') }}" placeholder="Ej. Nicolás San Juan" style="min-width:240px;" required>
        </div>
        <div class="filter-field">
            <label>Número</label>
            <input type="text" name="dir_numero" value="{{ request('dir_numero') }}" placeholder="Ej. 1005" style="min-width:100px;width:110px;" required>
        </div>
        <div class="filter-field">
            <label>Colonia (opcional)</label>
            <input type="text" name="dir_colonia" value="{{ request('dir_colonia') }}" placeholder="Ej. Del Valle">
        </div>
        <button type="submit" class="btn btn-primary">Buscar</button>
        @if($ficha)
        <a href="{{ route('catastro-bj.index') }}" class="btn btn-outline">Limpiar</a>
        @endif
    </form>
</div>

@if($ficha)
    @if($ficha['aviso'])
    <div class="aviso">{{ $ficha['aviso'] }}</div>
    @endif

    @foreach($ficha['fichas'] as $i => $f)
    <div class="card ficha">
        <div class="ficha-head">
            <div>
                <p class="ficha-dir">{{ $f['direccion'] }}</p>
                <div class="ficha-col">{{ $f['colonia'] }}{{ $f['cp'] ? ' · C.P. ' . $f['cp'] : '' }} · Benito Juárez</div>
            </div>
            @php
                $qCalle = request('dir_calle'); $qNum = request('dir_numero'); $qCol = $f['colonia'];
            @endphp
            <div class="ficha-links">
                <a href="{{ route('admin.valuations.create', ['seduvi_calle' => $qCalle, 'seduvi_numero' => $qNum, 'seduvi_colonia' => $qCol]) }}" class="val-link">Opinión de Valor</a>
                <a href="{{ route('admin.quick-quote', ['dir_calle' => $qCalle, 'dir_numero' => $qNum, 'dir_colonia' => $qCol]) }}" class="val-link">Valor Rápido</a>
                <a href="{{ route('admin.constructor-valuation', ['dir_calle' => $qCalle, 'dir_numero' => $qNum, 'dir_colonia' => $qCol]) }}" class="val-link">Valuación Constructor</a>
                @if($f['liga_seduvi'])
                <a href="{{ $f['liga_seduvi'] }}" target="_blank" rel="noopener">Ficha oficial SEDUVI ↗</a>
                @endif
                @if($f['mapa'])
                <a href="{{ $f['mapa'] }}" target="_blank" rel="noopener">Ver en mapa ↗</a>
                @endif
            </div>
        </div>

        {{-- Uso de suelo y potencial --}}
        <div class="ficha-section">
            <div class="ficha-label">Uso de suelo y potencial (SEDUVI)</div>
            @if($f['zonificaciones'])
            <div class="kpis">
                <div class="kpi">
                    <div class="kpi-l">Terreno</div>
                    <div class="kpi-v">{{ $f['terreno'] ? number_format($f['terreno'], 0) . ' m²' : '—' }}</div>
                    @if($f['terreno_catastro'] && $f['terreno_seduvi'] && abs($f['terreno_catastro'] - $f['terreno_seduvi']) > 5)
                    <div class="kpi-s">Catastro: {{ number_format($f['terreno_catastro'], 0) }} m²</div>
                    @endif
                </div>
                <div class="kpi hl">
                    <div class="kpi-l">Zonificación</div>
                    <div class="kpi-v">{{ $f['niveles'] !== null ? 'H ' . $f['niveles'] . '/' . ($f['area_libre'] ?? '—') : '—' }}</div>
                    <div class="kpi-s">{{ $f['uso'] ?: '—' }}</div>
                </div>
                <div class="kpi hl">
                    <div class="kpi-l">Niveles permitidos</div>
                    <div class="kpi-v">{{ $f['niveles'] ?? '—' }}</div>
                    <div class="kpi-s">Área libre {{ $f['area_libre'] !== null ? $f['area_libre'] . '%' : '—' }}</div>
                </div>
                <div class="kpi">
                    <div class="kpi-l">Desplante (planta)</div>
                    <div class="kpi-v">{{ $f['desplante'] ? number_format($f['desplante'], 0) . ' m²' : '—' }}</div>
                    <div class="kpi-s">Terreno menos área libre</div>
                </div>
                <div class="kpi hl">
                    <div class="kpi-l">Construcción máxima</div>
                    <div class="kpi-v">{{ $f['construible'] ? number_format($f['construible'], 0) . ' m²' : '—' }}</div>
                    <div class="kpi-s">Desplante × niveles (estimado)</div>
                </div>
                <div class="kpi">
                    <div class="kpi-l">Viviendas máximas</div>
                    <div class="kpi-v">{{ $f['viviendas'] !== null ? $f['viviendas'] : '—' }}</div>
                    <div class="kpi-s">{{ $f['m2_por_vivienda'] ? '1 vivienda por cada ' . $f['m2_por_vivienda'] . ' m² de terreno' : ($f['densidad'] && strtoupper($f['densidad']) !== 'NA' ? 'Según el programa delegacional' : 'Sin densidad registrada') }}</div>
                </div>
            </div>
            @if(count($f['zonificaciones']) > 1)
            <p class="nota"><strong>Ojo:</strong> SEDUVI tiene {{ count($f['zonificaciones']) }} registros para esta dirección:
                @foreach($f['zonificaciones'] as $zz)
                    {{ $zz['uso'] }} H{{ $zz['niveles'] }}/{{ $zz['area_libre'] }} ({{ number_format((float) $zz['superficie'], 0) }} m²){{ $loop->last ? '.' : ';' }}
                @endforeach
                Revisa la ficha oficial.</p>
            @endif
            <p class="nota">La construcción máxima es una estimación (terreno × (1 − área libre) × niveles). No incluye normas de ordenación, áreas de actuación ni restricciones especiales — confírmalo con la ficha oficial o un certificado de uso de suelo.</p>
            @else
            <p class="nota" style="margin-top:0;">SEDUVI no tiene registro para este número exacto. Prueba la <em>Ficha oficial</em> desde el mapa de SEDUVI o busca un número vecino.</p>
            @endif
        </div>

        {{-- Catastro --}}
        <div class="ficha-section">
            <div class="ficha-label">Catastro 2021{{ $f['es_condominio'] ? ' — edificio en condominio' : '' }}</div>
            @if($f['cuentas'])
            <div class="kpis">
                <div class="kpi">
                    <div class="kpi-l">Cuentas prediales</div>
                    <div class="kpi-v">{{ number_format($f['cuentas']) }}{{ $f['unidades_truncadas'] ? '+' : '' }}</div>
                    <div class="kpi-s">{{ $f['es_condominio'] ? 'Departamentos, locales, etc.' : 'Una sola cuenta' }}</div>
                </div>
                <div class="kpi">
                    <div class="kpi-l">Construcción registrada</div>
                    <div class="kpi-v">{{ number_format($f['construccion_total'] ?? 0, 0) }} m²</div>
                    <div class="kpi-s">{{ $f['es_condominio'] ? 'Suma de todas las cuentas' : 'Según catastro' }}</div>
                </div>
                @if($f['es_condominio'] && $f['mediana_depto'])
                <div class="kpi hl">
                    <div class="kpi-l">Depto típico</div>
                    <div class="kpi-v">{{ number_format($f['mediana_depto'], 0) }} m²</div>
                    <div class="kpi-s">Mediana de construcción por cuenta</div>
                </div>
                @endif
                <div class="kpi">
                    <div class="kpi-l">Año de construcción</div>
                    <div class="kpi-v">{{ $f['anio'] ?: '—' }}</div>
                    <div class="kpi-s">{{ $f['anio'] ? (now()->year - $f['anio']) . ' años' : '' }}</div>
                </div>
                <div class="kpi">
                    <div class="kpi-l">Valor catastral del suelo</div>
                    <div class="kpi-v">{{ $f['valor_unitario_suelo'] ? '$' . number_format($f['valor_unitario_suelo'], 0) . '/m²' : '—' }}</div>
                    <div class="kpi-s">Fiscal, no comercial</div>
                </div>
            </div>

            @if($f['es_condominio'])
            <div style="margin-top:1rem;">
                <input type="search" class="unit-filter" placeholder="Filtrar depto (ej. 302, PH, local)…" oninput="filtrarUnidades(this, 'units-{{ $i }}')">
                <div class="units-wrap">
                    <table id="units-{{ $i }}">
                        <thead><tr><th>Interior</th><th class="num">Construcción m²</th><th class="num">Indiviso terreno m²</th><th class="num">Año</th><th class="num">Valor suelo catastral</th><th></th></tr></thead>
                        <tbody>
                        @foreach($f['unidades'] as $u)
                            <tr data-q="{{ strtoupper($u['interior'] . ' ' . $u['direccion']) }}">
                                <td title="{{ $u['direccion'] }}">{{ $u['interior'] }}</td>
                                <td class="num"><strong>{{ $u['construccion'] !== null ? number_format($u['construccion'], 2) : '—' }}</strong></td>
                                <td class="num">{{ $u['terreno'] !== null ? number_format($u['terreno'], 2) : '—' }}</td>
                                <td class="num">{{ $u['anio'] ?: '—' }}</td>
                                <td class="num">{{ $u['valor_suelo'] !== null ? '$' . number_format($u['valor_suelo'], 0) : '—' }}</td>
                                <td class="num">
                                    @if($u['interior'] !== '—')
                                    <a class="unit-val" href="{{ route('admin.valuations.create', ['seduvi_calle' => $qCalle, 'seduvi_numero' => $qNum, 'seduvi_colonia' => $qCol, 'seduvi_interior' => $u['interior']]) }}">Valuar →</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($f['unidades_truncadas'])
                <p class="nota">Se muestran las primeras {{ \App\Services\PredioLookupService::MAX_UNIDADES }} cuentas de este conjunto.</p>
                @endif
            </div>
            @endif
            <p class="nota">Catastro 2021: los m² de construcción de un depto incluyen su parte de áreas comunes según el indiviso, y puede no reflejar ampliaciones recientes. Para valuar, compáralo con escrituras o la boleta predial.</p>
            @else
            <p class="nota" style="margin-top:0;">No encontramos la cuenta predial de este número en catastro 2021 (a veces la dirección viene escrita distinto). Prueba con menos palabras de la calle.</p>
            @endif
        </div>
    </div>
    @endforeach
@endif

{{-- ═══ 2. Lista de terrenos para desarrollar ═══ --}}
<details class="card lista" {{ ($listaActiva || !$ficha) ? 'open' : '' }}>
    <summary>Buscar terrenos para desarrollar <span>— lista por colonia, niveles y superficie (para prospectar predios)</span></summary>
    <div class="lista-body">
        <form method="GET" class="filter-form" style="margin-bottom:1rem;">
            <div class="filter-field">
                <label>Colonia</label>
                <input type="text" name="colonia" value="{{ request('colonia') }}" placeholder="Ej. Del Valle Norte">
            </div>
            <div class="filter-field">
                <label>Calle</label>
                <input type="text" name="calle" value="{{ request('calle') }}" placeholder="Ej. Insurgentes">
            </div>
            <div class="filter-field">
                <label>Niveles permitidos</label>
                <select name="niveles">
                    <option value="">Todos</option>
                    @foreach($nivelesDisponibles as $n)
                        <option value="{{ $n }}" {{ request('niveles') == $n ? 'selected' : '' }}>H{{ $n }} ({{ $n }} niveles)</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-field">
                <label>Terreno mínimo (m²)</label>
                <input type="number" name="superficie_min" value="{{ request('superficie_min') }}" placeholder="Ej. 300">
            </div>
            <button type="submit" class="btn btn-primary">Buscar</button>
            <a href="{{ route('catastro-bj.export', request()->only(['colonia', 'calle', 'niveles', 'superficie_min'])) }}" class="btn btn-outline">⬇ Exportar CSV</a>
        </form>

        <div class="card" style="overflow:hidden;">
            @if($zonificacion->count())
            <table>
                <thead>
                    <tr>
                        <th>Calle</th><th>No.</th><th>Colonia</th>
                        <th class="num">Terreno m²</th><th>Niveles</th><th>Uso de suelo</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($zonificacion as $z)
                    <tr>
                        <td>{{ $z->calle ?: '—' }}</td>
                        <td>{{ $z->no_externo ?: '—' }}</td>
                        <td>{{ $z->colonia ?: '—' }}</td>
                        <td class="num">{{ $z->superficie ? number_format($z->superficie, 0) : '—' }}</td>
                        <td>
                            @if($z->niveles)
                            <span class="badge">H{{ $z->niveles }}</span>
                            @else
                            —
                            @endif
                        </td>
                        <td>{{ $z->uso_descri ?: '—' }}</td>
                        <td style="white-space:nowrap;">
                            @if($z->calle && $z->no_externo)
                            <a href="{{ route('catastro-bj.index', ['dir_calle' => $z->calle, 'dir_numero' => $z->no_externo, 'dir_colonia' => $z->colonia]) }}" style="color:var(--primary);font-weight:600;">Ficha</a>
                            @endif
                            @if($z->latitud && $z->longitud)
                            · <a href="https://www.google.com/maps?q={{ $z->latitud }},{{ $z->longitud }}" target="_blank" rel="noopener" style="color:var(--primary);">Mapa</a>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="padding:1rem 1.2rem;">{{ $zonificacion->links() }}</div>
            @else
            <div class="empty">Sin resultados con esos filtros.</div>
            @endif
        </div>
    </div>
</details>

<script>
function filtrarUnidades(input, tableId) {
    var q = input.value.trim().toUpperCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function (tr) {
        tr.style.display = (!q || tr.getAttribute('data-q').indexOf(q) !== -1) ? '' : 'none';
    });
}
</script>
@endsection
