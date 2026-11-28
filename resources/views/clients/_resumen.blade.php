{{-- Franja "en qué va y qué sigue" del encabezado de la ficha. Datos: App\Support\ClienteResumen.
     docs/funcionalidades/ficha-cliente-resumen.md --}}
@php
    $uc = $resumen['ultimo_contacto'];
    $px = $resumen['proxima'];
    $ta = $resumen['tratos_activos'];
@endphp
<div class="cli-resumen">
    <div class="cli-resumen-cell">
        <div class="cli-resumen-lbl">Qué es</div>
        <div class="cli-resumen-val">{{ $resumen['que_es'] }}</div>
    </div>
    <div class="cli-resumen-cell">
        <div class="cli-resumen-lbl">Responsable</div>
        <div class="cli-resumen-val">{{ $resumen['responsable'] ?? 'Sin asignar' }}</div>
    </div>
    <div class="cli-resumen-cell">
        <div class="cli-resumen-lbl">Trato activo</div>
        <div class="cli-resumen-val">
            @if($ta->isNotEmpty())
                @php $t = $ta->first(); @endphp
                <a href="{{ $t['url'] }}" style="color:inherit;">{{ $t['tipo'] }} · <span style="color:{{ $t['color'] }};">{{ $t['etapa'] }}</span></a>
                @if($ta->count() > 1)<span class="cli-resumen-sub"> +{{ $ta->count() - 1 }} más</span>@endif
            @else
                <span class="cli-resumen-sub">Ninguno</span>
            @endif
        </div>
    </div>
    <div class="cli-resumen-cell">
        <div class="cli-resumen-lbl">Último contacto</div>
        <div class="cli-resumen-val">
            @if($uc)
                <span class="cli-contacto-{{ $uc['nivel'] }}">{{ $uc['texto'] }}</span>
                <span class="cli-resumen-sub">· {{ $uc['canal'] }}</span>
            @else
                <span class="cli-contacto-frio">Nunca</span>
            @endif
        </div>
    </div>
    <div class="cli-resumen-cell">
        <div class="cli-resumen-lbl">Próxima acción</div>
        <div class="cli-resumen-val">
            @if($px)
                <span @if($px['alerta']) style="color:#dc2626;" @endif>{{ \Illuminate\Support\Str::limit($px['texto'], 38) }}</span>
                @if($px['fecha'])<span class="cli-resumen-sub">· {{ $px['fecha']->isToday() ? 'hoy' : $px['fecha']->translatedFormat('d M') }}</span>@endif
            @else
                <span class="cli-resumen-sub">Nada agendado</span>
            @endif
        </div>
    </div>
</div>
