@extends('layouts.app-sidebar')
@section('title', 'Verificador externo')
{{-- Verificador externo del Observatorio (2026-12-03, docs/funcionalidades/observatorio-verificador-externo.md).
     Los data-* y #ver-payload / #ver-resultados los usa el skill revisar-precios-inmuebles24: no cambiarlos sin actualizarlo. --}}
@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Verificador externo de precios</div>
            <div class="ui-franja-sub">Una vez al mes Claude lee un portal grande que el servidor no puede leer y compara su mediana con la nuestra. Si se separan más de 8%, el Cierre del mes lo marca. Para casillas flacas (casas en condominio, con uso comercial, locales) suma comparables con antigüedad.</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('admin.market.cierre') }}" class="btn btn-outline">Cierre del mes →</a></div>
    </div>
</div>

@if($errors->any())<div class="card" style="margin-bottom:1rem;border-color:#fecaca;"><div class="card-body" style="color:#b91c1c;">@foreach($errors->all() as $e)<div>⚠️ {{ $e }}</div>@endforeach</div></div>@endif
@if($resultados)
<div class="card" style="margin-bottom:1rem;" id="ver-resultados">
    <div class="card-header"><strong>Lo que se recibió</strong></div>
    <div class="card-body" style="font-size:.85rem;">
        @foreach($resultados as $r)
            <div data-ver-resultado style="padding:.35rem 0;border-bottom:1px solid var(--border);">{{ $r['texto'] }} <span style="color:var(--text-muted);">· válidos {{ $r['validos'] }}@if($r['descartados']) · descartados: {{ collect($r['descartados'])->map(fn ($n, $k) => str_replace('_', ' ', $k) . " {$n}")->implode(', ') }}@endif</span></div>
        @endforeach
    </div>
</div>
@endif

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><strong>Qué toca este mes</strong></div>
    <div class="card-body" style="padding:0;">
        <table class="table" style="width:100%;" id="ver-objetivos">
            <thead><tr><th style="text-align:left;">Zona</th><th style="text-align:left;">Verificar</th><th style="text-align:left;">Casillas flacas</th></tr></thead>
            <tbody>
            @foreach($objetivos as $o)
                <tr data-ver-zona="{{ $o['zona']->name }}" data-colonias='@json($o['colonias'])'>
                    <td style="vertical-align:top;"><strong>{{ $o['zona']->name }}</strong><div style="font-size:.72rem;color:var(--text-muted);">{{ implode(' · ', $o['colonias']) }}</div></td>
                    <td style="vertical-align:top;font-size:.82rem;">
                        @foreach($o['verificar'] as $v)
                            <div data-ver-casilla data-op="{{ $v['op'] }}" data-tipo="{{ $v['tipo'] }}" data-hecho="{{ $v['hecho'] ? 1 : 0 }}">
                                {{ \App\Services\Market\VerificadorExterno::etiqueta($v['op'], $v['tipo']) }}:
                                @if($v['check'])
                                    <span style="{{ $v['check']->alerta() ? 'color:#b91c1c;font-weight:700;' : 'color:#15803d;' }}">{{ $v['check']->diferencia !== null ? ($v['check']->diferencia >= 0 ? '+' : '') . round($v['check']->diferencia * 100, 1) . '%' : 'muestra chica' }}</span>
                                    <span style="color:var(--text-muted);">(n={{ $v['check']->n }}, {{ $v['check']->nuevos }} nuevos)</span>
                                @else <span style="color:var(--text-muted);">pendiente</span> @endif
                            </div>
                        @endforeach
                    </td>
                    <td style="vertical-align:top;font-size:.82rem;">
                        @forelse($o['flacas'] as $f)
                            <div data-ver-flaca data-op="{{ $f['op'] }}" data-tipo="{{ $f['tipo'] }}">{{ \App\Services\Market\VerificadorExterno::etiqueta($f['op'], $f['tipo']) }} <span style="color:var(--text-muted);">({{ $f['n'] }} anuncios)</span></div>
                        @empty <span style="color:var(--text-muted);">—</span> @endforelse
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>Recibir lo leído</strong></div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.market.verificador.recibir') }}">
            @csrf
            <textarea name="payload" id="ver-payload" class="form-input" rows="6" style="font-family:monospace;font-size:.75rem;" placeholder='[{"modo":"verificacion","zona":"Del Valle","op":"sale","tipo":"apartment","anuncios":[{"id":"149325147","moneda":"MXN","precio":6313900,"m2":77,"rec":2,"banos":2,"estac":2,"colonia":"Del Valle Centro","nuevo":0}]}]'>{{ old('payload') }}</textarea>
            <button type="submit" class="btn btn-primary" style="margin-top:.6rem;" id="ver-enviar">Recibir</button>
        </form>
    </div>
</div>
@endsection
