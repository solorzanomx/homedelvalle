{{-- 🗺 Ruta a la escritura (2026-12-31, docs/funcionalidades/ruta-a-la-escritura.md): frentes con responsable, fecha y
     estado hacia la firma. Solo lee (RutaEscritura::para); los botones escriben en operations.ruta.paso. Estilos .rt-* en hdv-ui.css. --}}
@php
    $R = \App\Support\RutaEscritura::para($operation);
    $rs = $R['resumen'];
    $hoyR = $R['hoy'];
    $fechas = collect($R['frentes'])->flatMap(fn ($f) => collect($f['pasos'])->pluck('fecha'))->filter();
    $desde = collect([$R['inicio'], $hoyR, $fechas->min()])->filter()->min()->copy()->subDays(4);
    $hasta = collect([$R['firma'], $fechas->max(), $hoyR->copy()->addDays(30)])->filter()->max()->copy()->addDays(4);
    $span = max(1, $desde->diffInDays($hasta));
    $x = fn ($d) => round($desde->diffInDays($d) / $span * 100, 2) . '%';
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $fmt = fn ($d) => $d ? $d->day . ' ' . $meses[$d->month - 1] : '—';
    $marcas = [];
    for ($d = $desde->copy()->startOfMonth(); $d->lte($hasta); $d->addMonthNoOverflow()) {
        foreach ([1, 15] as $dia) {
            $m = $d->copy()->day($dia);
            // Sin encimarse con las etiquetas «Hoy» y «Firma»
            $cerca = fn ($o) => $o && abs($m->diffInDays($o, false)) <= 3;
            if ($m->gte($desde) && $m->lte($hasta) && ! $cerca($hoyR) && ! $cerca($R['firma'])) { $marcas[] = $m; }
        }
    }
    $venc = \App\Support\RutaEscritura::vencimientos($operation, $R);
    $tipoLabel = ['infonavit' => 'Crédito Infonavit', 'bancario' => 'Crédito bancario', 'contado' => 'Contado'][$R['tipo']];
@endphp
<div class="card rt" id="ruta" style="margin-bottom:1rem;">
    <div class="card-body" style="padding:1rem;">
        <div class="rt-head">
            <div style="min-width:0;">
                <div style="font-size:.95rem;font-weight:700;">🗺 Ruta a la escritura</div>
                <div class="rt-sub">{{ $tipoLabel }} · {{ $rs['hechos'] }} de {{ $rs['total'] }} pasos hechos · los plazos son propuestas: cambia la fecha de cualquier paso</div>
            </div>
            <div class="rt-legend">
                @foreach(['hecho' => 'Hecho', 'esperando' => 'Esperando a un tercero', 'riesgo' => 'En riesgo', 'atrasado' => 'Atrasado', 'incumplido' => 'No cumplió lo que quedó', 'por_empezar' => 'Por empezar'] as $k => $l)
                <span><i class="rt-c-{{ $k }}"></i>{{ $l }}</span>
                @endforeach
            </div>
        </div>

        <div class="rt-kpis">
            <div class="rt-kpi"><span>Firma objetivo</span><b>{{ $R['firma'] ? $fmt($R['firma']) . ' ' . $R['firma']->year : 'Sin fecha' }}</b></div>
            @if($rs['corre_firma'] > 0)
            <div class="rt-kpi rt-mal"><span>La firma se correría</span><b>{{ $rs['corre_firma'] }} {{ $rs['corre_firma'] == 1 ? 'día' : 'días' }}</b></div>
            @elseif($rs['holgura'] !== null)
            <div class="rt-kpi {{ $rs['holgura'] < 5 ? 'rt-aviso' : '' }}"><span>Holgura</span><b>{{ $rs['holgura'] }} {{ $rs['holgura'] == 1 ? 'día' : 'días' }}</b></div>
            @endif
            @if($rs['incumplidos'])
            <div class="rt-kpi rt-mal"><span>No cumplió lo que quedó</span><b>{{ \Illuminate\Support\Str::limit($rs['incumplidos'][0]['titulo'], 38) }}@if(count($rs['incumplidos']) > 1) <small>+{{ count($rs['incumplidos']) - 1 }}</small>@endif</b></div>
            @endif
            @if($rs['atrasados'])
            <div class="rt-kpi rt-mal"><span>Atrasado</span><b>{{ \Illuminate\Support\Str::limit($rs['atrasados'][0]['titulo'], 38) }}@if(count($rs['atrasados']) > 1) <small>+{{ count($rs['atrasados']) - 1 }}</small>@endif</b></div>
            @endif
            @if($rs['riesgo'])
            <div class="rt-kpi rt-aviso"><span>En riesgo</span><b>{{ \Illuminate\Support\Str::limit($rs['riesgo'][0]['titulo'], 38) }}@if(count($rs['riesgo']) > 1) <small>+{{ count($rs['riesgo']) - 1 }}</small>@endif</b></div>
            @endif
            @if($rs['esperando'])
            <div class="rt-kpi"><span>Esperando a</span><b>{{ implode(' · ', $rs['esperando']) }}</b></div>
            @endif
        </div>
        @if($venc)
        <div class="rt-venc">
            <span class="rt-et">⏳ Vencimientos</span>
            @foreach($venc as $v)
            <span class="rt-pill rt-v-{{ $v['estado'] }}" title="{{ $v['nota'] }}">{{ $v['que'] }}: vence {{ $fmt($v['vence']) }}{{ ['vencido' => ' · ya venció', 'antes_firma' => ' · antes de la firma', 'pronto' => ' · pronto', 'ok' => ''][$v['estado']] }}</span>
            @endforeach
        </div>
        @endif
        @if($rs['sin_firma'])
        <div class="rt-sub" style="color:#b45309;margin-top:.5rem;">Pon la fecha de firma (Editar → fecha de cierre) para calcular los plazos de la notaría y del crédito.</div>
        @endif

        <div class="rt-scroll">
            <div class="rt-tl">
                <div class="rt-axis">
                    @foreach($marcas as $m)<span style="left:{{ $x($m) }}">{{ $fmt($m) }}</span>@endforeach
                </div>
                @foreach($R['frentes'] as $i => $f)
                <div class="rt-lane">
                    <div class="rt-name">{{ $f['titulo'] }}<small>{{ $f['sub'] }}</small>@if($f['critico'])<em>camino crítico</em>@endif</div>
                    <div class="rt-track">
                        <div class="rt-hoy" style="left:{{ $x($hoyR) }}">@if($i === 0)<span>Hoy</span>@endif</div>
                        @if($R['firma'])<div class="rt-firma" style="left:{{ $x($R['firma']) }}">@if($i === 0)<span>Firma</span>@endif</div>@endif
                        @foreach($f['pasos'] as $j => $p)
                        @if($p['fecha'])
                        <div class="rt-ms {{ $j % 2 ? 'rt-alt' : '' }}" style="left:{{ $x($p['fecha']) }}" title="{{ $p['titulo'] }} · {{ $p['responsable_label'] }} · {{ \App\Support\RutaEscritura::ESTADOS[$p['estado']] }}">
                            <i class="rt-c-{{ $p['estado'] }}"></i><span><b>{{ \Illuminate\Support\Str::limit($p['titulo'], 30) }}</b><em>{{ $fmt($p['fecha']) }}</em></span>
                        </div>
                        @endif
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        @foreach($R['frentes'] as $f)
        @php $abrir = collect($f['pasos'])->contains(fn ($p) => in_array($p['estado'], ['atrasado', 'riesgo', 'incumplido'], true) || $p['compromiso_fecha']); $hf = collect($f['pasos'])->where('hecho', true)->count(); @endphp
        <details class="rt-frente" {{ $abrir ? 'open' : '' }}>
            <summary><b>{{ $f['titulo'] }}</b> <span class="rt-sub">· {{ $hf }} de {{ count($f['pasos']) }}</span>
                @foreach(collect($f['pasos'])->whereIn('estado', ['incumplido', 'atrasado', 'riesgo'])->pluck('estado')->unique() as $e)<span class="rt-pill rt-p-{{ $e }}">{{ \App\Support\RutaEscritura::ESTADOS[$e] }}</span>@endforeach
            </summary>
            @foreach($f['pasos'] as $p)
            <div class="rt-paso">
                <div class="rt-who">{{ $p['responsable_label'] }}<br><span>{{ $p['hecho'] && $p['hecho_at'] ? 'hecho ' . $fmt($p['hecho_at']) : ($p['fecha'] ? ($p['fecha_manual'] ? '' : 'obj. ') . $fmt($p['fecha']) : 'sin fecha') }}</span></div>
                <div style="min-width:0;">
                    <b>{{ $p['titulo'] }}</b>
                    <div class="rt-sub">{{ $p['hecho_auto'] ? '✓ Lo marcó el CRM: ' . lcfirst($p['ayuda']) : $p['ayuda'] }}</div>
                    @if($p['compromiso_fecha'])
                    <div class="rt-compromiso {{ $p['estado'] === 'incumplido' ? 'rt-vencido' : '' }}">🤝 {{ $p['responsable_label'] }} quedó para el {{ $fmt($p['compromiso_fecha']) }}{{ $p['compromiso_texto'] ? ': ' . $p['compromiso_texto'] : '' }}{{ $p['estado'] === 'incumplido' ? ' · no ha cumplido' : '' }}</div>
                    @endif
                    @php $ico = ['avance' => '💬', 'compromiso' => '🤝', 'recordatorio' => '📅', 'hecho' => '✓', 'deshacer' => '↺', 'fecha' => '🗓', 'sistema' => '⚙']; @endphp
                    @if($ult = $p['bitacora']->first(fn ($b) => ! ($p['compromiso_fecha'] && $b->tipo === 'compromiso') && ! in_array($b->tipo, ['hecho', 'deshacer', 'fecha'], true)))
                    <div class="rt-nota">{{ $ico[$ult->tipo] ?? '📝' }} {{ \Illuminate\Support\Str::limit($ult->texto, 140) }} <span class="rt-sub">· {{ $fmt($ult->created_at) }}{{ $ult->user ? ' · ' . $ult->user->name : '' }}</span></div>
                    @endif
                    <details class="rt-mas" @if($p['estado'] === 'incumplido') open @endif><summary>Seguimiento{{ $p['bitacora']->count() ? ' (' . $p['bitacora']->count() . ')' : '' }}</summary>
                        @php $rutaUrl = route('operations.ruta.paso', [$operation, $p['clave']]); $manana = \App\Support\RutaSeguimiento::siguienteHabil(today())->format('Y-m-d');
                            $tercero = in_array($p['responsable'], \App\Support\RutaEscritura::TERCEROS, true);
                            $ct = $tercero ? \App\Support\RutaSeguimiento::contacto($operation, $p['clave']) : null; @endphp
                        @if($tercero && ! $p['hecho'])
                        <div class="rt-form rt-form-caja">
                            <span class="rt-et">👤 {{ $p['responsable_label'] }}:</span>
                            <span style="font-size:.8rem;">{{ $ct['nombre'] ?: 'sin nombre' }}{{ $ct['tel'] ? ' · ' . $ct['tel'] : '' }}{{ $ct['correo'] ? ' · ' . $ct['correo'] : '' }}</span>
                            @if($ct['de'] && $ct['de'] !== 'paso')<span class="rt-sub">(de {{ $ct['de'] }})</span>@endif
                            @if($ct['tel'])
                            <a href="{{ route('operations.ruta.avance', [$operation, $p['clave']]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">💬 Pedir avance</a>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline" data-copiar="{{ \App\Support\RutaSeguimiento::mensaje($operation, $p['clave'], auth()->user(), $ct['nombre']) }}" onclick="var b=this; navigator.clipboard.writeText(b.dataset.copiar).then(function(){ b.textContent='✓ Copiado'; }).catch(function(){ prompt('Copia el mensaje:', b.dataset.copiar); });">Copiar mensaje</button>
                            <details style="flex-basis:100%;"><summary class="rt-sub" style="cursor:pointer;">{{ $ct['tel'] || $ct['correo'] ? 'Cambiar contacto' : 'Capturar contacto' }}</summary>
                                <form method="POST" action="{{ $rutaUrl }}" class="rt-form">@csrf
                                    <input type="hidden" name="accion" value="contacto">
                                    <input type="text" name="contacto_nombre" class="form-input" maxlength="120" value="{{ $ct['de'] === 'paso' ? $ct['nombre'] : '' }}" placeholder="Nombre (ej. Ing. Pérez)" aria-label="Nombre del contacto">
                                    <input type="tel" name="contacto_tel" class="form-input" maxlength="30" value="{{ $ct['de'] === 'paso' ? $ct['tel'] : '' }}" placeholder="WhatsApp" aria-label="Teléfono del contacto">
                                    <input type="email" name="contacto_correo" class="form-input" maxlength="150" value="{{ $ct['de'] === 'paso' ? $ct['correo'] : '' }}" placeholder="Correo (opcional)" aria-label="Correo del contacto">
                                    <button class="btn btn-sm btn-outline">Guardar contacto</button>
                                </form>
                            </details>
                            <span class="rt-sub" style="flex-basis:100%;">El mensaje lo mandas tú: «Pedir avance» abre WhatsApp con el texto listo y lo anota en la bitácora.</span>
                        </div>
                        @endif
                        @if($p['bitacora']->isNotEmpty())
                        <ul class="rt-bitacora">
                            @foreach($p['bitacora']->take(12) as $b)
                            <li><span class="rt-sub">{{ $fmt($b->created_at) }}{{ $b->user ? ' · ' . $b->user->name : '' }}</span> {{ $ico[$b->tipo] ?? '📝' }} {{ $b->texto }}</li>
                            @endforeach
                        </ul>
                        @endif
                        <form method="POST" action="{{ $rutaUrl }}" class="rt-form">@csrf
                            <input type="hidden" name="accion" value="observacion">
                            <input type="text" name="texto" class="form-input" maxlength="500" required placeholder="📝 Observación: «hablé con el valuador, visita el martes»" aria-label="Observación" style="flex:1;min-width:220px;">
                            <button class="btn btn-sm btn-outline">Anotar</button>
                        </form>
                        @if(! $p['hecho'])
                        <form method="POST" action="{{ $rutaUrl }}" class="rt-form rt-form-caja">@csrf
                            <input type="hidden" name="accion" value="compromiso">
                            <span class="rt-et">🤝 {{ $p['responsable_label'] }} quedó para el</span>
                            <input type="date" name="fecha" class="form-input" required value="{{ today()->format('Y-m-d') }}" aria-label="Fecha para la que quedó">
                            <input type="text" name="texto" class="form-input" maxlength="300" placeholder="qué (ej. subir el avalúo)" aria-label="Qué quedó de hacer" style="flex:1;min-width:160px;">
                            <span class="rt-et">recordarme el</span>
                            <input type="date" name="recordar_el" class="form-input" value="{{ $manana }}" min="{{ today()->format('Y-m-d') }}" aria-label="Cuándo recordar">
                            <button class="btn btn-sm btn-primary">Guardar</button>
                            <span class="rt-sub" style="flex-basis:100%;">Si para entonces el paso ya está hecho (a mano o porque se subió el documento), el recordatorio se cierra solo.</span>
                        </form>
                        @endif
                        <form method="POST" action="{{ $rutaUrl }}" class="rt-form">@csrf
                            <input type="hidden" name="accion" value="recordatorio">
                            <span class="rt-et">📅 Recordarme el</span>
                            <input type="date" name="recordar_el" class="form-input" required value="{{ $manana }}" min="{{ today()->format('Y-m-d') }}" aria-label="Fecha del recordatorio">
                            <input type="text" name="texto" class="form-input" maxlength="300" required placeholder="preguntar a la notaría por los puntos" aria-label="Qué recordar" style="flex:1;min-width:180px;">
                            <button class="btn btn-sm btn-outline">Guardar</button>
                        </form>
                        <form method="POST" action="{{ $rutaUrl }}" class="rt-form">@csrf
                            <input type="hidden" name="accion" value="fecha">
                            <span class="rt-et">🗓 Fecha objetivo</span>
                            <input type="date" name="fecha" class="form-input" value="{{ $p['fecha_manual'] ? $p['fecha']->format('Y-m-d') : '' }}" aria-label="Fecha objetivo del paso">
                            <button class="btn btn-sm btn-outline">Guardar fecha</button>
                            <span class="rt-sub">Vacía = se calcula sola{{ $p['fecha'] && ! $p['fecha_manual'] ? ' (hoy: ' . $fmt($p['fecha']) . ')' : '' }}</span>
                        </form>
                    </details>
                </div>
                <div class="rt-acc">
                    <span class="rt-pill rt-p-{{ $p['estado'] }}">{{ \App\Support\RutaEscritura::ESTADOS[$p['estado']] }}</span>
                    @if(! $p['hecho'])
                    <form method="POST" action="{{ route('operations.ruta.paso', [$operation, $p['clave']]) }}">@csrf<input type="hidden" name="accion" value="hecho"><button class="btn btn-sm btn-primary">✓ Hecho</button></form>
                    @elseif($p['hecho_at'])
                    <form method="POST" action="{{ route('operations.ruta.paso', [$operation, $p['clave']]) }}">@csrf<input type="hidden" name="accion" value="deshacer"><button class="btn btn-sm btn-outline">Deshacer</button></form>
                    @endif
                </div>
            </div>
            @endforeach
        </details>
        @endforeach
    </div>
</div>
