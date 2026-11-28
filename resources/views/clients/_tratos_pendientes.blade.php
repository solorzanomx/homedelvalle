{{-- Tarjetas "Sus tratos" y "Pendientes" de la ficha. Datos: App\Support\ClienteResumen.
     docs/funcionalidades/ficha-cliente-resumen.md --}}
@php
    $tratos = $resumen['tratos'];
    $activos = $tratos->where('activo', true);
    $cerrados = $tratos->where('activo', false);
    $tareas = $resumen['tareas'];
    $visitas = $resumen['visitas'];
@endphp
<div class="cli-duo">
    <div class="side-card" style="margin-bottom:0;">
        <div class="side-card-header">Sus tratos @if($activos->count())<span class="cli-tab-count">{{ $activos->count() }}</span>@endif</div>
        <div class="side-card-body" style="padding:.5rem 1rem;">
            @forelse($activos as $t)
                <a href="{{ $t['url'] }}" class="cli-trato">
                    <span class="cli-trato-dot" style="background:{{ $t['color'] }};"></span>
                    <span style="flex:1;min-width:0;">
                        <span class="cli-trato-tit">{{ $t['tipo'] }}@if($t['rol']) <span class="cli-resumen-sub">· {{ $t['rol'] }}</span>@endif</span>
                        @if($t['inmueble'])<span class="cli-trato-sub">{{ $t['inmueble'] }}</span>@endif
                    </span>
                    <span class="cli-trato-etapa" style="color:{{ $t['color'] }};border-color:{{ $t['color'] }}55;">{{ $t['etapa'] }}</span>
                </a>
            @empty
                <div class="cli-vacio">Sin tratos activos.</div>
            @endforelse
            @if($cerrados->count())
                <details style="margin-top:.35rem;">
                    <summary class="cli-resumen-sub" style="cursor:pointer;font-size:.75rem;">Cerrados o cancelados ({{ $cerrados->count() }})</summary>
                    @foreach($cerrados as $t)
                        <a href="{{ $t['url'] }}" class="cli-trato" style="opacity:.7;">
                            <span class="cli-trato-dot" style="background:#cbd5e1;"></span>
                            <span style="flex:1;min-width:0;">
                                <span class="cli-trato-tit">{{ $t['tipo'] }}@if($t['rol']) <span class="cli-resumen-sub">· {{ $t['rol'] }}</span>@endif</span>
                                @if($t['inmueble'])<span class="cli-trato-sub">{{ $t['inmueble'] }}</span>@endif
                            </span>
                            <span class="cli-resumen-sub" style="font-size:.72rem;">{{ $t['estado'] }}</span>
                        </a>
                    @endforeach
                </details>
            @endif
        </div>
    </div>

    <div class="side-card" style="margin-bottom:0;">
        <div class="side-card-header">Pendientes @if($tareas->count() + $visitas->count())<span class="cli-tab-count">{{ $tareas->count() + $visitas->count() }}</span>@endif</div>
        <div class="side-card-body" style="padding:.5rem 1rem;">
            @foreach($visitas as $v)
                <div class="cli-pend">
                    <span style="font-size:.95rem;">📅</span>
                    <span style="flex:1;min-width:0;">
                        <span class="cli-trato-tit">Visita {{ $v['fecha']->isToday() ? 'hoy' : $v['fecha']->translatedFormat('D d M') }} · {{ $v['fecha']->format('H:i') }}</span>
                        @if($v['inmueble'])<span class="cli-trato-sub">{{ $v['inmueble'] }}</span>@endif
                    </span>
                    @if($v['confirmada'])
                        <span class="cli-trato-etapa" style="color:#166534;border-color:#bbf7d0;">Confirmada</span>
                    @elseif($v['reagendar'])
                        <span class="cli-trato-etapa" style="color:#92400e;border-color:#fde68a;">Pide reagendar</span>
                    @else
                        <span class="cli-trato-etapa" style="color:#1d4ed8;border-color:#bfdbfe;">Sin confirmar</span>
                    @endif
                </div>
            @endforeach
            @foreach($tareas as $t)
                <div class="cli-pend">
                    <form method="POST" action="{{ route('tasks.toggleComplete', $t['id']) }}" style="margin:0;">
                        @csrf @method('PATCH')
                        <button type="submit" class="cli-check" title="Marcar como hecha" aria-label="Marcar como hecha"></button>
                    </form>
                    <span style="flex:1;min-width:0;">
                        <span class="cli-trato-tit">{{ $t['titulo'] }}</span>
                        <span class="cli-trato-sub" @if($t['vencida']) style="color:#dc2626;font-weight:600;" @endif>
                            @if($t['fecha']){{ $t['vencida'] ? 'Vencida · ' : ($t['hoy'] ? 'Hoy · ' : '') }}{{ $t['fecha']->translatedFormat('d M Y') }}@else Sin fecha @endif
                        </span>
                    </span>
                </div>
            @endforeach
            @if($tareas->isEmpty() && $visitas->isEmpty())
                <div class="cli-vacio">Nada pendiente. Usa <strong>Tarea</strong> arriba o agenda una visita.</div>
            @endif
        </div>
    </div>
</div>
