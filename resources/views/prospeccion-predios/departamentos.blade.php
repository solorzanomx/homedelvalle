@extends('layouts.app-sidebar')
@section('title', 'Cartas a departamentos')

@section('content')
{{-- Cartas a departamentos (2026-12-14, docs/funcionalidades/prospeccion-predios.md) --}}
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem; flex-wrap:wrap; gap:.75rem; }
.btn { display:inline-flex; align-items:center; gap:.4rem; padding:.5rem 1rem; border-radius:8px; font-size:.82rem; font-weight:600; cursor:pointer; border:1px solid var(--border); text-decoration:none; background:#fff; color:var(--text); }
.btn-primary { background:var(--primary); color:#fff; border-color:var(--primary); }
.card { background:#fff; border-radius:12px; border:1px solid var(--border); padding:1rem 1.2rem; margin-bottom:1rem; }
.filter-form { display:flex; gap:.6rem; flex-wrap:wrap; align-items:flex-end; }
.ff { display:flex; flex-direction:column; gap:.25rem; }
.ff label { font-size:.7rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:.03em; }
.ff input, .ff select { border:1px solid var(--border); border-radius:8px; padding:.45rem .6rem; font-size:.83rem; min-width:110px; }
table { width:100%; border-collapse:collapse; }
thead th { padding:.5rem .6rem; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; color:var(--text-muted); border-bottom:1px solid var(--border); text-align:left; background:#fafafa; }
tbody td { padding:.45rem .6rem; font-size:.82rem; border-bottom:1px solid var(--border); vertical-align:middle; }
.ayuda { font-size:.8rem; color:var(--text-muted); margin:.2rem 0 0; }
.chip { background:#fff; border:1px solid var(--border); border-radius:10px; padding:.35rem .7rem; font-size:.78rem; color:var(--text-muted); }
.chip strong { color:var(--text); }
.aviso { background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:10px; padding:.7rem 1rem; font-size:.83rem; margin-bottom:1rem; }
</style>

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">🏢 Cartas a departamentos</div>
            <div class="ui-franja-sub">Busca el edificio, elige los departamentos y genera una carta dirigida a cada uno («Al propietario del departamento 302»): el precio por m² de departamentos de su colonia, sin el valor de su departamento, y un QR a la calculadora con sus m² ya cargados.</div>
        </div>
        <div class="ui-acciones-franja"><div style="display:flex;gap:.5rem;flex-wrap:wrap">
        <form method="GET" action="{{ route('prospeccion-predios.ficha-buscar') }}" style="display:flex;gap:.4rem">
            <input name="ref" placeholder="📞 ¿Te llamaron? Referencia" style="border:1px solid var(--border);border-radius:8px;padding:.45rem .6rem;font-size:.83rem;width:200px">
            <button class="btn btn-primary" type="submit">Ver ficha</button>
        </form>
        <a class="btn" href="{{ route('prospeccion-predios.index') }}">← Prospección de predios</a>
    </div></div>
    </div>
</div>

@if(session('success'))<div class="card" style="background:#f0fdf4;border-color:#bbf7d0;color:#15803d;font-size:.85rem;padding:.7rem 1rem">{{ session('success') }}</div>@endif
@if(session('error'))<div class="aviso">{{ session('error') }}</div>@endif

<div class="card">
    <form class="filter-form" method="GET">
        <div class="ff"><label>Calle</label><input name="calle" value="{{ request('calle') }}" placeholder="Ej. Pilares" required></div>
        <div class="ff"><label>Número</label><input name="numero" value="{{ request('numero') }}" placeholder="Ej. 1120" style="min-width:80px" required></div>
        <div class="ff"><label>Colonia (opcional)</label><input name="colonia" value="{{ request('colonia') }}" placeholder="Ej. Del Valle"></div>
        <button class="btn btn-primary" type="submit">Buscar el edificio</button>
    </form>
    <p class="ayuda" style="margin-top:.5rem">Sale de catastro de Benito Juárez, con cada departamento y sus m². Si el edificio no aparece (o es de otra alcaldía), agrega los departamentos a mano abajo.</p>
</div>

@if($busqueda)
    @if($busqueda['aviso'])<div class="aviso">{{ $busqueda['aviso'] }}</div>@endif
    @foreach($busqueda['edificios'] as $e)
        @php $unidades = collect($e['unidades'])->filter(fn ($u) => $u['interior'] !== '—'); @endphp
        <div class="card">
            <strong>{{ $e['direccion'] }}</strong> · {{ $e['colonia'] }}@if($e['cp']), C.P. {{ $e['cp'] }}@endif
            <span class="ayuda" style="display:inline"> · {{ $e['cuentas'] }} {{ $e['cuentas'] == 1 ? 'cuenta' : 'cuentas' }} en catastro @if($e['anio']), de {{ $e['anio'] }}@endif</span>
            @if($e['cuentas'] <= 1 || $unidades->isEmpty())
                <p class="ayuda" style="margin-top:.5rem">Es una sola cuenta: parece una casa, no un edificio en condominio. Para una casa usa <a href="{{ route('prospeccion-predios.index', ['calle' => request('calle'), 'numero' => request('numero')]) }}">Prospección</a> y elige la carta de constructora o de casa. Si sí es un edificio, agrega sus departamentos a mano abajo.</p>
            @else
            <form method="POST" action="{{ route('prospeccion-predios.departamentos.cartas') }}" style="margin-top:.6rem">
                @csrf
                <input type="hidden" name="calle" value="{{ $e['calle'] }}"><input type="hidden" name="numero" value="{{ $e['numero'] }}">
                <input type="hidden" name="colonia" value="{{ $e['colonia'] }}"><input type="hidden" name="cp" value="{{ $e['cp'] }}"><input type="hidden" name="alcaldia" value="Benito Juárez">
                <table>
                    <thead><tr><th><input type="checkbox" onclick="this.closest('table').querySelectorAll('tbody input[type=checkbox]').forEach(x => x.checked = this.checked)" title="Todos"></th><th>Departamento</th><th>m² (catastro)</th><th>Año</th><th>Carta</th></tr></thead>
                    <tbody>
                    @foreach($unidades as $u)
                        @php $reg = $e['registrados'][mb_strtoupper($u['interior'])] ?? null; $sig = $reg?->siguienteCarta(); @endphp
                        <tr>
                            <td>
                                @if($reg)
                                    @if($sig)<input type="checkbox" name="ids[]" value="{{ $reg->id }}">@endif
                                @else
                                    <input type="checkbox" name="sel[]" value="{{ $u['interior'] }}|{{ $u['construccion'] }}|{{ $u['anio'] }}">
                                @endif
                            </td>
                            <td><strong>{{ \App\Models\DepartamentoProspecto::limpiarInterior($u['interior']) }}</strong> <span class="ayuda" style="display:inline">({{ $u['interior'] }})</span></td>
                            <td>{{ $u['construccion'] ? number_format($u['construccion']) . ' m²' : '—' }}</td>
                            <td>{{ $u['anio'] ?? '—' }}</td>
                            <td style="font-size:.75rem">
                                @if($reg)
                                    {{ \App\Models\DepartamentoProspecto::ESTADOS[$reg->estado] ?? $reg->estado }} · {{ $reg->cartas_enviadas }} carta(s)@if($sig) · le toca la {{ $sig }}@endif
                                @else
                                    <span style="color:var(--text-muted)">sin carta · le toca la 1</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div style="display:flex;gap:.6rem;align-items:center;margin-top:.6rem;flex-wrap:wrap">
                    <button class="btn btn-primary" type="submit">📄 Generar cartas de los elegidos</button>
                    <label style="font-size:.8rem;display:flex;gap:.3rem;align-items:center"><input type="checkbox" name="marcar" value="1" checked> marcarlas entregadas</label>
                    <span class="ayuda" style="margin:0">A cada departamento, la carta que le toca (1 valor, 2 rentarlo, 3 despedida). Un PDF con todas, listo para imprimir.</span>
                </div>
            </form>
            @endif
        </div>
    @endforeach
@endif

<details class="card" @if($errors->any()) open @endif>
    <summary style="cursor:pointer;font-weight:700;font-size:.88rem">➕ Agregar un departamento a mano (no está en catastro o es de otra alcaldía)</summary>
    <form method="POST" action="{{ route('prospeccion-predios.departamentos.agregar') }}" class="filter-form" style="margin-top:.7rem">
        @csrf
        <div class="ff"><label>Calle</label><input name="calle" value="{{ old('calle', request('calle')) }}" required></div>
        <div class="ff"><label>Número</label><input name="numero" value="{{ old('numero', request('numero')) }}" style="min-width:80px" required></div>
        <div class="ff"><label>Departamento</label><input name="interior" value="{{ old('interior') }}" placeholder="302" style="min-width:80px" required></div>
        <div class="ff"><label>Colonia</label><input name="colonia" value="{{ old('colonia', request('colonia')) }}" required></div>
        <div class="ff"><label>C.P.</label><input name="cp" value="{{ old('cp') }}" style="min-width:70px"></div>
        <div class="ff"><label>Alcaldía</label><input name="alcaldia" value="{{ old('alcaldia', 'Benito Juárez') }}" required></div>
        <div class="ff"><label>m² aprox.</label><input type="number" name="m2" value="{{ old('m2') }}" style="min-width:70px"></div>
        <div class="ff"><label>Año del edificio</label><input type="number" name="anio" value="{{ old('anio') }}" style="min-width:80px"></div>
        <button class="btn btn-primary" type="submit">Agregar</button>
    </form>
    @if($errors->any())<p class="ayuda" style="color:#b91c1c">{{ $errors->first() }}</p>@endif
    <p class="ayuda">Fuera de Benito Juárez la carta sale igual. Sin dato de precios de esa colonia, no lleva el precio por m².</p>
</details>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem">
        <strong style="font-size:.9rem">Departamentos con carta</strong>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
            @foreach([['Recibieron carta', $embudo['con_carta']], ['Respondieron', $embudo['respondieron']], ['Visita u opinión', $embudo['visita']], ['Firmaron', $embudo['captado']]] as [$l, $v])
                <span class="chip">{{ $l }}: <strong>{{ $v }}</strong></span>
            @endforeach
        </div>
    </div>
    <form class="filter-form" method="GET" style="margin:.6rem 0">
        <div class="ff"><label>Calle</label><input name="en_calle" value="{{ request('en_calle') }}"></div>
        <div class="ff"><label>Referencia</label><input name="ref" value="{{ request('ref') }}" placeholder="D1A-3F9C2B"></div>
        <div class="ff"><label>Estado</label><select name="estado"><option value="">Activos</option>@foreach(\App\Models\DepartamentoProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $v }}</option>@endforeach</select></div>
        <button class="btn" type="submit">Filtrar</button>
    </form>
    @if($registrados->isEmpty())
        <p class="ayuda">Todavía no hay departamentos con carta.</p>
    @else
    <table>
        <thead><tr><th>Departamento</th><th>m²</th><th>Cartas</th><th>Imprimir</th><th>Estado y notas</th></tr></thead>
        <tbody>
        @foreach($registrados as $d)
            @php $sig = $d->siguienteCarta(); @endphp
            <tr>
                <td><strong>{{ $d->direccion() }}, depto. {{ $d->interiorCorto() }}</strong><br><span class="ayuda" style="display:inline">{{ $d->colonia }}@if($d->alcaldia && $d->alcaldia !== 'Benito Juárez') · {{ $d->alcaldia }}@endif · Ref. {{ strtoupper($d->codigo()) }}@if($d->fuente === 'manual') · a mano @endif</span></td>
                <td>{{ $d->m2 ? number_format($d->m2) . ' m²' : '—' }}</td>
                <td style="font-size:.75rem">{{ $d->cartas_enviadas }}@if($d->ultima_carta_at) · última {{ $d->ultima_carta_at->format('d/m') }}@endif
                    @if($d->respondio_at)<br><strong style="color:#047857">respondió {{ $d->respondio_at->format('d/m') }}</strong>@elseif($sig && ! $d->listoParaSiguiente())<br><span style="color:var(--text-muted)">la {{ $sig }} a partir del {{ $d->ultima_carta_at?->copy()->addDays(\App\Support\CartasPropietario::ESPERA_DIAS[$sig] ?? 21)->format('d/m') }}</span>@endif</td>
                <td style="font-size:.78rem">
                    <a href="{{ route('prospeccion-predios.ficha', strtoupper($d->codigo())) }}" style="font-weight:600;color:var(--primary);margin-right:.5rem">📞 Ficha</a>
                    <a href="{{ route('prospeccion-predios.departamentos.carta', $sig ? [$d, 'n' => $sig] : $d) }}" target="_blank" style="font-weight:600;color:var(--primary)">Carta{{ $sig ? ' ' . $sig : '' }}</a>
                    @if($sig)
                    <form method="POST" action="{{ route('prospeccion-predios.departamentos.entregada', $d) }}">@csrf<input type="hidden" name="n" value="{{ $sig }}">
                        <button type="submit" style="background:none;border:0;padding:0;color:#1d4ed8;font-size:.7rem;cursor:pointer;text-decoration:underline">Marcar carta {{ $sig }} entregada</button></form>
                    @endif
                </td>
                <td>
                    <form method="POST" action="{{ route('prospeccion-predios.departamentos.update', $d) }}" style="display:flex;flex-direction:column;gap:.3rem;min-width:170px">
                        @csrf @method('PATCH')
                        <select name="estado" onchange="this.form.submit()" style="border:1px solid var(--border);border-radius:6px;padding:.25rem .4rem;font-size:.75rem">
                            @foreach(\App\Models\DepartamentoProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($d->estado === $k)>{{ $v }}</option>@endforeach
                        </select>
                        <input type="text" name="notas" value="{{ $d->notas }}" placeholder="Notas" onchange="this.form.submit()" style="border:1px solid var(--border);border-radius:6px;padding:.25rem .4rem;font-size:.72rem">
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div style="margin-top:.8rem">{{ $registrados->links() }}</div>
    @endif
</div>
@endsection
