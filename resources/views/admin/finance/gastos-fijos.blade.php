@extends('layouts.app-sidebar')
@section('title', 'Gastos fijos')

@section('styles')
{{-- Sin etiqueta style propia (el layout ya envuelve @yield('styles')). docs/funcionalidades/finanzas-gastos-fijos.md --}}
.gf-grid { display:grid; grid-template-columns:minmax(0, 1fr) 340px; gap:1.1rem; align-items:start; }
.gf-fila { display:flex; align-items:center; gap:.8rem; padding:.75rem 1.1rem; border-top:1px solid #f1f4f8; }
.gf-fila:first-child { border-top:0; }
.gf-fila.pausado { opacity:.55; }
.gf-ico { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1.05rem; flex-shrink:0; background:#eff6ff; }
.gf-nom { font-weight:700; font-size:.9rem; }
.gf-sub { font-size:.74rem; color:var(--ui-tenue-2); margin-top:.1rem; }
.gf-monto { font-weight:800; font-size:.95rem; text-align:right; white-space:nowrap; }
.gf-acc { display:flex; gap:.3rem; }
.gf-acc a, .gf-acc button { font-size:.72rem; padding:.25rem .55rem; border:1px solid var(--ui-linea); background:#fff; border-radius:8px; cursor:pointer; color:var(--ui-texto); text-decoration:none; }
.gf-form { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:.55rem; }
.gf-form label { font-size:.72rem; font-weight:600; color:var(--ui-tenue-2); display:flex; flex-direction:column; gap:.2rem; }
.gf-form .ancho { grid-column:1 / -1; }
.gf-sug { display:flex; flex-wrap:wrap; gap:.3rem; margin-bottom:.7rem; }
.gf-sug button { font-size:.72rem; padding:.25rem .6rem; border:1px dashed #93c5fd; background:#f8fbff; border-radius:99px; cursor:pointer; color:#1d4ed8; font-weight:600; }
.gf-prox { display:flex; justify-content:space-between; gap:.5rem; padding:.45rem 0; border-top:1px solid #f1f4f8; font-size:.82rem; }
@media (max-width: 1000px) { .gf-grid { grid-template-columns:1fr; } }
@endsection

@section('content')
@php
    use App\Support\GastosFijos as GF;
    $cats = \App\Models\Transaction::CATEGORIAS;
    $iconos = ['portales' => '🏘️', 'telefono' => '📞', 'software' => '💻', 'rent' => '🏢', 'marketing' => '📣', 'office' => '🗂️', 'salary' => '👥', 'tax' => '🧾', 'ai_tools' => '🤖'];
    $f = $editar ? $editar->only(['nombre', 'categoria', 'monto', 'moneda', 'dia', 'frecuencia', 'metodo', 'variable', 'notas']) + ['desde' => $editar->desde->toDateString(), 'hasta' => $editar->hasta?->toDateString()]
        : ($prellenado ?? ['moneda' => 'MXN', 'frecuencia' => 'mensual', 'metodo' => 'card', 'dia' => 1]);
    $v = fn ($k, $def = null) => old($k, $f[$k] ?? $def);
@endphp

<x-ui.franja titulo="Gastos fijos" sub="Se registran solos cada mes en Transacciones: das de alta una vez y listo.">
    <div class="ui-franja-cifras" style="gap:.6rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Al mes</div><div class="ui-num sm">${{ number_format($resumen['al_mes'], 0) }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Al año</div><div class="ui-num sm">${{ number_format($resumen['al_anio'], 0) }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Activos</div><div class="ui-num sm">{{ $resumen['activos'] }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Próximos 30 días</div><div class="ui-num sm">${{ number_format($proximos->sum('monto'), 0) }}</div></div>
    </div>
</x-ui.franja>

@include('admin.finance._nav', ['activo' => 'fijos'])

@if($errors->any())
    <x-ui.aviso color="rojo"><div><strong>No se guardó:</strong> {{ implode(' ', $errors->all()) }}</div></x-ui.aviso>
@endif

@if($porConfirmar->isNotEmpty())
    <div class="ui-tarjeta" style="margin-bottom:1rem;border:1px solid #fde68a;background:#fffbeb">
        <div style="font-weight:800;margin-bottom:.4rem">⏳ Confirma el monto real ({{ $porConfirmar->count() }})</div>
        <div style="font-size:.8rem;color:var(--ui-tenue-2);margin-bottom:.5rem">Son gastos de monto variable: se registraron con el monto de referencia. Pon lo que de verdad se cobró.</div>
        @foreach($porConfirmar as $t)
            <form method="POST" action="{{ route('admin.finance.transactions.confirmar', $t) }}" style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;padding:.35rem 0;border-top:1px solid #fde68a">@csrf
                <span style="flex:1;min-width:200px"><strong>{{ $t->description }}</strong> · {{ \Carbon\Carbon::parse($t->date)->locale('es')->isoFormat('D MMM') }}</span>
                <input type="number" name="amount" step="any" min="0.01" value="{{ (float) $t->amount }}" class="form-input" style="width:140px">
                <button type="submit" class="btn btn-sm btn-primary">Confirmar</button>
            </form>
        @endforeach
    </div>
@endif

<div class="gf-grid">
    <div>
        <div class="ui-tarjeta" style="padding:0;overflow:hidden">
            <div style="padding:.8rem 1.1rem;border-bottom:1px solid var(--ui-linea);font-weight:800;display:flex;justify-content:space-between">
                <span>Tus gastos fijos</span><span style="color:var(--ui-tenue-2);font-weight:600;font-size:.8rem">${{ number_format($resumen['al_mes'], 0) }} al mes</span>
            </div>
            @forelse($gastos as $g)
                @php $prox = GF::proximoCobro($g); @endphp
                <div class="gf-fila {{ $g->activo ? '' : 'pausado' }}">
                    <div class="gf-ico">{{ $iconos[$g->categoria] ?? '🔁' }}</div>
                    <div style="flex:1;min-width:0">
                        <div class="gf-nom">{{ $g->nombre }} @if($g->variable)<span class="ui-pildora" style="font-size:.62rem;background:#fef3c7;color:#92400e">monto variable</span>@endif @unless($g->activo)<span class="ui-pildora" style="font-size:.62rem;background:#f1f5f9;color:#64748b">en pausa</span>@endunless</div>
                        <div class="gf-sub">{{ $cats[$g->categoria] ?? $g->categoria }} · {{ GF::FRECUENCIA_TXT[$g->frecuencia] ?? $g->frecuencia }}, el día {{ $g->dia }} · {{ \App\Models\Transaction::METODOS[$g->metodo] ?? $g->metodo }}
                            @if($prox) · próximo <strong>{{ $prox->locale('es')->isoFormat('D [de] MMM') }}</strong>@endif
                            @if($g->hasta) · hasta {{ $g->hasta->format('d/m/Y') }}@endif
                            · {{ $g->transacciones_count }} {{ $g->transacciones_count === 1 ? 'cargo registrado' : 'cargos registrados' }}</div>
                    </div>
                    <div class="gf-monto">${{ number_format((float) $g->monto, 2) }} <span style="font-size:.68rem;color:var(--ui-tenue-2);font-weight:500">{{ $g->moneda }}</span>
                        @if($g->frecuencia !== 'mensual' || $g->moneda === 'USD')<div style="font-size:.68rem;color:var(--ui-tenue-2);font-weight:500">≈ ${{ number_format(GF::alMes($g), 0) }} MXN al mes</div>@endif</div>
                    <div class="gf-acc">
                        <a href="{{ route('admin.finance.fijos', ['editar' => $g->id]) }}#gf-form" title="Editar">✎</a>
                        <form method="POST" action="{{ route('admin.finance.fijos.pausar', $g) }}" style="margin:0">@csrf<button type="submit" title="{{ $g->activo ? 'Pausar' : 'Reactivar' }}">{{ $g->activo ? '⏸' : '▶' }}</button></form>
                        <a href="{{ route('admin.finance.transactions', ['q_fijo' => $g->id]) }}" title="Ver sus cargos">☰</a>
                    </div>
                </div>
            @empty
                <div style="padding:2rem;text-align:center;color:var(--ui-tenue-2);font-size:.88rem">Aún no tienes gastos fijos. Da de alta el primero a la derecha (Inmuebles24, EasyBroker, el teléfono…).</div>
            @endforelse
        </div>

        @if($resumen['por_categoria']->isNotEmpty())
        <div class="ui-tarjeta" style="margin-top:1rem">
            <div class="ui-lbl" style="margin-bottom:.5rem">En qué se van, al mes</div>
            @foreach($resumen['por_categoria'] as $cat => $mxn)
                @php $pct = $resumen['al_mes'] > 0 ? $mxn / $resumen['al_mes'] * 100 : 0; @endphp
                <div style="display:flex;align-items:center;gap:.6rem;margin:.35rem 0;font-size:.82rem">
                    <span style="width:170px">{{ $iconos[$cat] ?? '🔁' }} {{ $cats[$cat] ?? $cat }}</span>
                    <div style="flex:1;background:#f1f5f9;border-radius:99px;height:8px;overflow:hidden"><div style="width:{{ $pct }}%;background:#2563eb;height:100%"></div></div>
                    <span style="width:90px;text-align:right;font-weight:700">${{ number_format($mxn, 0) }}</span>
                </div>
            @endforeach
        </div>
        @endif
    </div>

    <div>
        <div class="ui-tarjeta" id="gf-form">
            <div style="font-weight:800;margin-bottom:.6rem">{{ $editar ? 'Editar «' . $editar->nombre . '»' : ($prellenado ? 'Hacer fijo este gasto' : '+ Nuevo gasto fijo') }}</div>
            @unless($editar || $prellenado)
                <div class="gf-sug">
                    @foreach(GF::SUGERIDOS as $sg)
                        @unless($gastos->contains(fn ($g) => mb_strtolower($g->nombre) === mb_strtolower($sg['nombre'])))
                            <button type="button" onclick="var f=document.getElementById('gfForm');f.nombre.value={{ json_encode($sg['nombre']) }};f.categoria.value='{{ $sg['categoria'] }}';f.variable.checked={{ ! empty($sg['variable']) ? 'true' : 'false' }};f.monto.focus();">+ {{ $sg['nombre'] }}</button>
                        @endunless
                    @endforeach
                </div>
            @endunless
            @if($prellenado)<div style="font-size:.76rem;color:var(--ui-tenue-2);margin-bottom:.5rem">El gasto del {{ \Carbon\Carbon::parse($prellenado['desde'])->format('d/m/Y') }} queda como el cargo de ese mes (no se duplica). Desde el siguiente se registra solo.</div>@endif
            <form method="POST" action="{{ $editar ? route('admin.finance.fijos.update', $editar) : route('admin.finance.fijos.store') }}" class="gf-form" id="gfForm">
                @csrf @if($editar) @method('PUT') @endif
                @if($prellenado)<input type="hidden" name="transaction_id" value="{{ $prellenado['transaction_id'] }}">@endif
                <label class="ancho">Nombre<input name="nombre" class="form-input" required maxlength="120" value="{{ $v('nombre') }}" placeholder="Ej. Inmuebles24"></label>
                <label>Monto<input type="number" name="monto" step="any" min="0.01" class="form-input" required value="{{ $v('monto') }}"></label>
                <label>Moneda<select name="moneda" class="form-select"><option value="MXN" @selected($v('moneda') === 'MXN')>MXN</option><option value="USD" @selected($v('moneda') === 'USD')>USD</option></select></label>
                <label>Se cobra<select name="frecuencia" class="form-select">@foreach(GF::FRECUENCIA_TXT as $k => $lbl)<option value="{{ $k }}" @selected($v('frecuencia') === $k)>{{ $lbl }}</option>@endforeach</select></label>
                <label>El día<input type="number" name="dia" min="1" max="31" class="form-input" required value="{{ $v('dia', 1) }}" oninput="gfSugerirDesde(this.value)"></label>
                <label>Categoría<select name="categoria" class="form-select">@foreach($cats as $k => $lbl)@if($k !== 'commission')<option value="{{ $k }}" @selected($v('categoria', 'portales') === $k)>{{ $lbl }}</option>@endif @endforeach</select></label>
                <label>Cómo se paga<select name="metodo" class="form-select">@foreach(\App\Models\Transaction::METODOS as $k => $lbl)<option value="{{ $k }}" @selected($v('metodo', 'card') === $k)>{{ $lbl }}</option>@endforeach</select></label>
                <label>Primer cobro a registrar<input type="date" name="desde" class="form-input" required value="{{ $v('desde', GF::primerCobroSugerido((int) $v('dia', 1))->toDateString()) }}"></label>
                <label>Termina (opcional)<input type="date" name="hasta" class="form-input" value="{{ $v('hasta') }}"></label>
                <label class="ancho" style="flex-direction:row;align-items:flex-start;gap:.4rem;font-weight:500;color:var(--ui-texto)"><input type="checkbox" name="variable" value="1" @checked($v('variable')) style="margin-top:.15rem"> <span><strong>El monto cambia cada mes</strong> (ej. el teléfono): se registra con este monto y te pido confirmar el real.</span></label>
                <label class="ancho">Notas (opcional)<input name="notas" class="form-input" maxlength="1000" value="{{ $v('notas') }}" placeholder="Ej. Plan 20 anuncios · renueva en marzo"></label>
                <div class="ancho" style="display:flex;gap:.4rem;align-items:center">
                    <button type="submit" class="btn btn-primary btn-sm">{{ $editar ? 'Guardar cambios' : 'Dar de alta' }}</button>
                    @if($editar || $prellenado)<a href="{{ route('admin.finance.fijos') }}" class="btn btn-outline btn-sm">Cancelar</a>@endif
                </div>
            </form>
            @if($editar)
                <form method="POST" action="{{ route('admin.finance.fijos.destroy', $editar) }}" style="margin-top:.6rem" onsubmit="return confirm('¿Quitar «{{ $editar->nombre }}» de gastos fijos? Sus cargos ya registrados se quedan en Transacciones.')">@csrf @method('DELETE')
                    <button type="submit" style="background:none;border:0;color:#b91c1c;font-size:.76rem;text-decoration:underline;cursor:pointer;padding:0">Ya no es gasto fijo (quitar)</button>
                </form>
            @endif
        </div>

        <div class="ui-tarjeta" style="margin-top:1rem">
            <div style="font-weight:800;margin-bottom:.3rem">📅 Próximos cobros (30 días)</div>
            @forelse($proximos as $p)
                <div class="gf-prox"><span>{{ ucfirst($p['fecha']->locale('es')->isoFormat('ddd D MMM')) }} · {{ $p['gasto']->nombre }}</span><strong>${{ number_format($p['monto'], 0) }}</strong></div>
            @empty
                <div style="font-size:.82rem;color:var(--ui-tenue-2)">Nada en los próximos 30 días.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function gfSugerirDesde(dia) {
    var f = document.getElementById('gfForm'); if (!f || f.querySelector('[name=transaction_id]') || {{ $editar ? 'true' : 'false' }}) return;
    dia = Math.min(31, Math.max(1, parseInt(dia || 1, 10)));
    var hoy = new Date(); var y = hoy.getFullYear(), m = hoy.getMonth();
    function fecha(y, m) { var ult = new Date(y, m + 1, 0).getDate(); return new Date(y, m, Math.min(dia, ult)); }
    var d = fecha(y, m); if (d < new Date(y, m, hoy.getDate())) d = fecha(y, m + 1);
    f.desde.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
</script>
@endsection
