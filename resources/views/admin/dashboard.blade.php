@extends('layouts.app-sidebar')
@section('title', 'Hoy')

{{-- «Qué hago hoy» (docs/funcionalidades/dashboard-hoy.md), armado con el sistema de diseño <x-ui.*>
     (docs/funcionalidades/sistema-diseno.md, 2026-12-15). Mismos datos, ligas y acciones que antes: solo cambió cómo se ve. --}}
@section('content')
@php
    $saludo = now()->hour < 12 ? 'Buenos días' : (now()->hour < 19 ? 'Buenas tardes' : 'Buenas noches');
    $visitasHoy = $visitas->filter(fn ($v) => $v->scheduled_at->isToday() && ! $v->completed_at)->count();
    $pendientes = $tareas->count() + $seguimientosTotal + $visitasHoy + ($llamadasHoy ?? collect())->count() + ($porContactarTotal ?? 0);
    $vencidosSeg = $seguimientosVencidos;   // conteo real, no la lista de 15 (2026-12-20)
    $ligaSeg = route('admin.form-submissions.index', array_filter(['bandeja' => 'hoy', 'responsable' => $equipo ? null : 'mios']));
    $vencidasTar = $tareas->filter(fn ($t) => $t->due_date->lt(today()))->count();
    $origenUrl = fn ($o) => route('admin.form-submissions.index', ['origen' => $o]);
    $pct24 = $numeros['pct_24h'];
@endphp

{{-- ══ Franja: saludo y lo de hoy ══ --}}
<x-ui.franja :titulo="$saludo . ', ' . \Illuminate\Support\Str::before(trim($user->name), ' ')"
             :sub="ucfirst(now()->locale('es')->isoFormat('dddd D [de] MMMM')) . ' · ' . ($pendientes ? 'tienes ' . $pendientes . ' ' . ($pendientes === 1 ? 'pendiente' : 'pendientes') . ' para hoy' : 'todo al día, buen trabajo')">
    @if($esAdmin)
        <x-slot:derecha>
            <a href="{{ route('admin.dashboard', $equipo ? [] : ['equipo' => 1]) }}" class="ui-pildora" style="background:rgba(255,255,255,.12);color:#fff;text-decoration:none">{{ $equipo ? '👤 Ver solo lo mío' : '👥 Ver todo el equipo' }}</a>
        </x-slot:derecha>
    @endif
    <div class="ui-franja-cifras" style="gap:.6rem">
        <x-ui.cifra etiqueta="Visitas hoy" :valor="$visitasHoy" color="#93c5fd" href="#tu-dia">{{ $visitas->count() - $visitasHoy > 0 ? '+ ' . ($visitas->count() - $visitasHoy) . ' mañana o hechas' : 'en tu día' }}</x-ui.cifra>
        <x-ui.cifra etiqueta="Seguimientos" :valor="$seguimientosTotal" :color="$vencidosSeg ? '#fca5a5' : '#fff'" :href="$ligaSeg">{{ $vencidosSeg ? $vencidosSeg . ($vencidosSeg === 1 ? ' vencido' : ' vencidos') : 'de hoy' }}</x-ui.cifra>
        <x-ui.cifra etiqueta="Tareas" :valor="$tareas->count()" :color="$vencidasTar ? '#fca5a5' : '#fff'" :href="route('tasks.index')">{{ $vencidasTar ? $vencidasTar . ($vencidasTar === 1 ? ' vencida' : ' vencidas') : 'para hoy' }}</x-ui.cifra>
        <x-ui.cifra etiqueta="Por contactar" :valor="$porContactarTotal" :color="$porContactarTotal ? '#fcd34d' : '#6ee7b7'" :href="route('admin.form-submissions.index', ['bandeja' => 'por_contactar'])">leads sin ningún intento</x-ui.cifra>
    </div>
</x-ui.franja>

{{-- ══ Lo urgente ══ --}}
@if($docsPorRevisar > 0)
    <x-ui.aviso color="ambar">📄 <strong>{{ $docsPorRevisar }}</strong> {{ $docsPorRevisar === 1 ? 'documento' : 'documentos' }} por revisar. <a href="{{ route('documents.inbox') }}">Revisar →</a></x-ui.aviso>
@endif
@if(($observatorioPorRevisar ?? 0) > 0)
    <x-ui.aviso color="indigo">📊 Observatorio: <strong>{{ $observatorioPorRevisar }}</strong> {{ $observatorioPorRevisar === 1 ? 'casilla espera' : 'casillas esperan' }} tu revisión del cierre del mes. <a href="{{ route('admin.market.cierre') }}">Revisar →</a></x-ui.aviso>
@endif

{{-- ══ Números del mes ══ --}}
<x-ui.seccion titulo="📊 Este mes" :ayuda="ucfirst(now()->locale('es')->isoFormat('MMMM YYYY')) . ' · cada número lleva a su lista'" />
<x-ui.rejilla min="220px">
    <x-ui.kpi etiqueta="Leads este mes" :valor="$numeros['leads']" color="indigo"
              :sub="$numeros['leads'] ? round($numeros['en_bj'] / $numeros['leads'] * 100) . ' % en Benito Juárez' : 'aún ninguno'">
        @php $orig = collect(\App\Support\LeadResumen::ORIGENES)->filter(fn ($lbl, $o) => ($numeros['por_origen'][$o] ?? 0) > 0); @endphp
        @if($orig->isNotEmpty())
        <div style="display:flex;gap:.3rem;flex-wrap:wrap;margin-top:.5rem">
            @foreach($orig as $o => $lbl)
                <a href="{{ $origenUrl($o) }}" class="ui-pildora" style="text-decoration:none;font-weight:600" title="{{ $numeros['bj_por_origen'][$o] ?? 0 }} de {{ $numeros['por_origen'][$o] }} son de Benito Juárez">{{ $lbl }} <b style="color:var(--ui-texto)">{{ $numeros['por_origen'][$o] }}</b></a>
            @endforeach
        </div>
        @endif
    </x-ui.kpi>
    <x-ui.kpi etiqueta="Contactados en menos de 24 h" :valor="$pct24 === null ? '—' : $pct24 . ' %'" :color="$pct24 === null ? null : ($pct24 >= 80 ? 'verde' : ($pct24 >= 50 ? 'ambar' : 'rojo'))"
              sub="de los leads del mes · meta 80 %" :href="route('admin.form-submissions.index')" liga="Ver leads →">
        <div class="ui-barra" style="height:8px;margin-top:.6rem;position:relative"><div style="width:{{ $pct24 ?? 0 }}%;background:{{ ($pct24 ?? 0) >= 80 ? 'var(--ui-verde)' : (($pct24 ?? 0) >= 50 ? 'var(--ui-ambar)' : 'var(--ui-rojo)') }}"></div><div style="position:absolute;left:80%;top:-2px;bottom:-2px;width:2px;background:#0f172a;opacity:.35"></div></div>
    </x-ui.kpi>
    <x-ui.kpi etiqueta="Leads del mes ya clientes" :valor="$numeros['convertidos']" color="verde" :href="route('admin.form-submissions.index', ['bandeja' => 'convertidos'])" liga="Ver convertidos →" />
    <x-ui.kpi etiqueta="Operaciones cerradas" :valor="$numeros['cerradas']" color="verde" sub="este mes" :href="route('operations.index')" liga="Ver operaciones →" />
</x-ui.rejilla>

<div class="ui-dos" style="margin-top:1.2rem">
    {{-- ══ Izquierda: tu día ══ --}}
    <div class="ui-pila">
        <div class="ui-lista" id="tu-dia">
            <div class="ui-lista-cab"><h3>☀️ Tu día {{ $equipo ? '(equipo)' : '' }}</h3><span><a href="{{ route('tasks.calendario') }}">📅 Mi semana</a> · <a href="{{ route('tasks.index') }}">Todas las tareas →</a></span></div>

            @if(($llamadasHoy ?? collect())->isNotEmpty())
                <div class="ui-subtitulo">Llamadas y videollamadas</div>
                @foreach($llamadasHoy as $ll)
                    @php
                        $pasoLl = $ll->scheduled_at->copy()->addMinutes($ll->duracion_min ?: 30)->isPast();
                        $telLl = \App\Support\Llamadas::telefono($ll);
                    @endphp
                    <div class="ui-renglon">
                        <div class="ui-renglon-ico {{ $pasoLl ? 'ambar' : 'indigo' }}">{{ $ll->modalidad === 'video' ? '🎥' : '📞' }}</div>
                        <div class="ui-renglon-cuerpo">
                            <div class="ui-renglon-tit"><a href="{{ \App\Support\Calendario::urlCita($ll) }}">{{ \App\Support\Llamadas::nombre($ll) }}</a> <span class="ui-renglon-sub" style="font-weight:400">· {{ $ll->scheduled_at->format('g:i a') }}</span></div>
                            <div class="ui-renglon-sub">{{ \Illuminate\Support\Str::contains((string) $ll->description, ': ') ? \Illuminate\Support\Str::after($ll->description, ': ') : \App\Support\Llamadas::titulo($ll->modalidad) }}{{ $pasoLl ? ' · ya pasó: anota cómo te fue' : '' }}</div>
                        </div>
                        <div class="ui-acciones">
                            @if($ll->modalidad === 'video' && $ll->meeting_url)<a href="{{ $ll->meeting_url }}" target="_blank" rel="noopener" class="ui-btn-mini" title="Abrir videollamada">🎥</a>
                            @elseif($telLl)<a href="tel:{{ $telLl }}" class="ui-btn-mini" title="Llamar">📞</a>@endif
                            <a href="{{ \App\Support\Calendario::urlCita($ll) }}" class="ui-btn-mini" title="Abrir">→</a>
                        </div>
                    </div>
                @endforeach
            @endif

            @if($visitas->isNotEmpty())
                <div class="ui-subtitulo">Visitas</div>
                @foreach($visitas as $v)
                    @php
                        $nombre = $v->contactName() ?? 'Visita';
                        $url = $v->client_id ? route('clients.show', $v->client_id) : ($v->form_submission_id ? route('admin.form-submissions.show', $v->form_submission_id) : null);
                    @endphp
                    <div class="ui-renglon {{ $v->completed_at ? 'hecho' : '' }}">
                        <div class="ui-renglon-ico {{ $v->completed_at ? 'verde' : 'indigo' }}">{{ $v->completed_at ? '✅' : '📅' }}</div>
                        <div class="ui-renglon-cuerpo">
                            <div class="ui-renglon-tit">@if($url)<a href="{{ $url }}">{{ $nombre }}</a>@else{{ $nombre }}@endif</div>
                            <div class="ui-renglon-sub">{{ $v->scheduled_at->isToday() ? 'Hoy' : 'Mañana' }} {{ $v->scheduled_at->format('H:i') }}@if($v->property) · {{ $v->property->address }}{{ $v->property->colony ? ', ' . $v->property->colony : '' }}@endif</div>
                        </div>
                        @if($v->outcome === 'no_asistio')<x-ui.pildora color="ambar">No llegó</x-ui.pildora>
                        @elseif($v->feedback_submitted_at)<x-ui.pildora color="verde">Terminó · opinó ⭐</x-ui.pildora>
                        @elseif($v->completed_at)<x-ui.pildora color="verde">Terminó</x-ui.pildora>
                        @elseif($v->scheduled_at->isPast())<x-ui.pildora color="ambar" title="Ábrela y marca cómo le fue">Por cerrar</x-ui.pildora>
                        @elseif($v->confirmed_at)<x-ui.pildora color="verde">Confirmada</x-ui.pildora>
                        @elseif($v->reschedule_requested_at)<x-ui.pildora color="ambar">Pide reagendar</x-ui.pildora>
                        @else<x-ui.pildora color="indigo">Sin confirmar</x-ui.pildora>@endif
                    </div>
                @endforeach
            @endif

            @if($seguimientos->isNotEmpty())
                <div class="ui-subtitulo">Seguimiento de leads{{ $seguimientosTotal > $seguimientos->count() ? ' · los ' . $seguimientos->count() . ' más atrasados de ' . $seguimientosTotal : '' }}</div>
                @foreach($seguimientos as $l)
                    @php $vencido = $l->next_follow_up_at->lt(today()); @endphp
                    <div class="ui-renglon">
                        <div class="ui-renglon-ico {{ $vencido ? 'rojo' : 'ambar' }}">🔁</div>
                        <div class="ui-renglon-cuerpo">
                            <div class="ui-renglon-tit"><a href="{{ route('admin.form-submissions.show', $l) }}">{{ \App\Support\LeadResumen::nombreLista($l) }}</a> <span class="ui-renglon-sub" style="font-weight:400">· {{ \App\Support\LeadResumen::queQuiere($l) }}</span></div>
                            <div class="ui-renglon-sub">{{ $l->unanswered_attempts ? $l->unanswered_attempts . ' sin respuesta' : 'Contestó' }} · @if($equipo){{ $l->assignedUser?->name ?? 'Sin asignar' }} · @endif{{ $vencido ? 'vencido ' . $l->next_follow_up_at->translatedFormat('d M') : 'hoy' }}</div>
                        </div>
                        @if($vencido)<x-ui.pildora color="rojo">Vencido</x-ui.pildora>@endif
                        <div class="ui-acciones">
                            @if($l->phone && $l->phone !== 'sin teléfono')
                                <a href="{{ route('admin.form-submissions.whatsapp', $l) }}" target="_blank" class="ui-btn-mini wa" title="WhatsApp (cuenta como intento)">💬</a>
                            @endif
                            <a href="{{ route('admin.form-submissions.show', $l) }}" class="ui-btn-mini" title="Abrir">→</a>
                        </div>
                    </div>
                @endforeach
                @if($seguimientosTotal > $seguimientos->count())
                    <div style="padding:.5rem 0 .2rem;"><a href="{{ $ligaSeg }}">Ver los {{ $seguimientosTotal }} seguimientos →</a></div>
                @endif
            @endif

            <div class="ui-subtitulo">Tareas {{ $equipo ? 'del equipo' : '' }}</div>
            @forelse($tareas as $t)
                @php $vencida = $t->due_date->lt(today()); $destino = $t->destino(); @endphp
                <div class="ui-renglon">
                    <form method="POST" action="{{ route('tasks.toggleComplete', $t->id) }}" style="margin:0">@csrf @method('PATCH')
                        <button type="submit" class="ui-check" title="Marcar como hecha"></button>
                    </form>
                    <div class="ui-renglon-cuerpo">
                        {{-- Igual que en Tareas (2026-12-31): el título lleva al contexto, ✎ edita, y debajo con quién es --}}
                        <div class="ui-renglon-tit"><a href="{{ $destino['url'] ?? route('tasks.edit', $t) }}" title="{{ $destino['ir'] ?? 'Abrir la tarea' }}" style="color:inherit;text-decoration:none">{{ $t->title }}</a>@if($destino) <a href="{{ route('tasks.edit', $t) }}" title="Editar la tarea" aria-label="Editar la tarea" style="color:var(--ui-tenue);font-weight:400;text-decoration:none">✎</a>@endif</div>
                        <div class="ui-renglon-sub">
                            @if($t->client)<a href="{{ route('clients.show', $t->client) }}">👤 {{ $t->client->name }}</a> · @endif
                            @if($t->formSubmission)<a href="{{ route('admin.form-submissions.show', $t->formSubmission) }}">🎯 Lead · {{ $t->formSubmission->full_name ?: 'sin nombre' }}</a> · @endif
                            @if($t->broker)<a href="{{ route('brokers.show', $t->broker) }}">🤝 Broker · {{ $t->broker->name }}</a> · @endif
                            @if($t->contactoHistorico)<a href="{{ route('admin.contactos-historicos.index', ['q' => $t->contactoHistorico->email ?: $t->contactoHistorico->telefono]) }}">🗂 {{ $t->contactoHistorico->nombre ?: $t->contactoHistorico->email }}</a> · @endif
                            @if($t->operation)<a href="{{ route('operations.show', $t->operation) }}{{ $t->source === 'ruta' ? '#ruta' : '' }}">🏠 {{ \Illuminate\Support\Str::limit($t->operation->property?->address ?: ($t->operation->property?->title ?? 'Operación #' . $t->operation->id), 30) }}</a> · 
                            @elseif($t->rentalProcess)<a href="{{ route('rentals.show', $t->rentalProcess) }}">🔑 {{ \Illuminate\Support\Str::limit($t->rentalProcess->property?->address ?: ($t->rentalProcess->property?->title ?? 'Renta #' . $t->rentalProcess->id), 30) }}</a> · 
                            @elseif($t->property)<a href="{{ route('properties.show', $t->property) }}">🏠 {{ \Illuminate\Support\Str::limit($t->property->address ?: $t->property->title, 30) }}</a> · @endif
                            {{ $vencida ? 'Vencida ' . $t->due_date->translatedFormat('d M') : 'Hoy' }}
                        </div>
                    </div>
                    @if($vencida)<x-ui.pildora color="rojo">Vencida</x-ui.pildora>@endif
                    @if($t->wa_url)<div class="ui-acciones"><a href="{{ $t->wa_url }}" target="_blank" rel="noopener" class="ui-btn-mini wa" title="Abre WhatsApp con el mensaje listo">💬</a></div>@endif
                </div>
            @empty
                <div class="ui-vacio">Sin tareas para hoy. 👌</div>
            @endforelse
        </div>

        <div class="ui-lista">
            <div class="ui-lista-cab">
                <h3>✉️ Leads por contactar @if($porContactarTotal)<x-ui.pildora color="rojo">{{ $porContactarTotal }}</x-ui.pildora>@endif</h3>
                <a href="{{ route('admin.form-submissions.index', ['bandeja' => 'por_contactar']) }}">Ver bandeja →</a>
            </div>
            @forelse($porContactar as $l)
                <div class="ui-renglon">
                    <div class="ui-renglon-ico {{ $l->lead_temperature === 'hot' ? 'rojo' : '' }}">{{ $l->lead_temperature === 'hot' ? '🔥' : '✉️' }}</div>
                    <div class="ui-renglon-cuerpo">
                        <div class="ui-renglon-tit"><a href="{{ route('admin.form-submissions.show', $l) }}">{{ $l->full_name }}</a></div>
                        <div class="ui-renglon-sub">{{ \App\Support\LeadResumen::queQuiere($l) }} · {{ \App\Support\LeadResumen::origen($l)[0] }} · {{ $l->created_at->diffForHumans() }}</div>
                    </div>
                    <div class="ui-acciones">
                        @if($l->phone && $l->phone !== 'sin teléfono')
                            <a href="{{ route('admin.form-submissions.whatsapp', $l) }}" target="_blank" class="ui-btn-mini wa" title="WhatsApp (cuenta como intento)">💬</a>
                        @endif
                        <a href="{{ route('admin.form-submissions.show', $l) }}" class="ui-btn-mini" title="Abrir">→</a>
                    </div>
                </div>
            @empty
                <div class="ui-vacio">Todos los leads nuevos ya tienen al menos un intento. 👌</div>
            @endforelse
        </div>

        <div class="ui-lista">
            <div class="ui-lista-cab"><h3>🕑 Actividad reciente</h3></div>
            @forelse($actividad as $a)
                @php
                    $nombre = $a->contactName() ?? '—';
                    $url = $a->client_id ? route('clients.show', $a->client_id) : ($a->form_submission_id ? route('admin.form-submissions.show', $a->form_submission_id) : null);
                    $que = \App\Support\LeadSeguimiento::etiquetaResultado($a->outcome)
                        ?? ['note' => 'Nota', 'call' => 'Llamada', 'llamada' => 'Llamada agendada', 'visit' => 'Visita', 'meeting' => 'Reunión', 'whatsapp' => 'WhatsApp', 'email' => 'Correo', 'valuation' => 'Opinión de valor', 'presentation_email' => 'Presentación por correo', 'presentation_whatsapp' => 'Presentación por WhatsApp'][$a->type] ?? ucfirst((string) $a->type);
                @endphp
                <div class="ui-renglon">
                    <div class="ui-renglon-cuerpo">
                        <div class="ui-renglon-tit">{{ $que }} · @if($url)<a href="{{ $url }}">{{ $nombre }}</a>@else{{ $nombre }}@endif @if(! $a->client_id && $a->form_submission_id)<x-ui.pildora color="indigo">Lead</x-ui.pildora>@endif</div>
                        <div class="ui-renglon-sub">{{ $a->user?->name ?? 'Sistema' }} · {{ $a->created_at->diffForHumans() }}@if($a->description && $a->type === 'note') · {{ \Illuminate\Support\Str::limit($a->description, 70) }}@endif</div>
                    </div>
                </div>
            @empty
                <div class="ui-vacio">Sin actividad todavía.</div>
            @endforelse
        </div>
    </div>

    {{-- ══ Derecha: el negocio ══ --}}
    <div class="ui-pila">
        <div class="ui-lista">
            <div class="ui-lista-cab"><h3>🏗 Predios → constructoras</h3>
                @if(\Illuminate\Support\Facades\Route::has('prospeccion-predios.index'))<a href="{{ route('prospeccion-predios.index') }}">Prospección →</a>@endif
            </div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;padding:.2rem 1.1rem .8rem">
                <a href="{{ route('admin.form-submissions.index', ['type' => 'vendedor_predio', 'bandeja' => 'por_contactar']) }}" class="ui-tarjeta" style="padding:.6rem .4rem;text-align:center;text-decoration:none;box-shadow:none" title="Leads de Analiza tu predio sin ningún intento">
                    <div class="ui-num sm {{ $predios['analiza_sin_atender'] ? 'ui-c-rojo' : '' }}">{{ $predios['analiza_sin_atender'] }}</div><div class="ui-sub" style="margin:0;font-size:.66rem">Analiza tu predio sin atender</div>
                </a>
                <a href="{{ \Illuminate\Support\Facades\Route::has('prospeccion-predios.index') ? route('prospeccion-predios.index', ['estado' => 'interesado']) : '#' }}" class="ui-tarjeta" style="padding:.6rem .4rem;text-align:center;text-decoration:none;box-shadow:none">
                    <div class="ui-num sm ui-c-verde">{{ $predios['interesados_total'] }}</div><div class="ui-sub" style="margin:0;font-size:.66rem">Prospectos interesados</div>
                </a>
                <a href="{{ route('admin.form-submissions.index', ['origen' => 'cartas']) }}" class="ui-tarjeta" style="padding:.6rem .4rem;text-align:center;text-decoration:none;box-shadow:none" title="Cartas puestas en campaña este mes y respuestas (por el QR)">
                    <div class="ui-num sm">{{ $predios['respuestas_mes'] }}<span style="font-size:.75rem;color:var(--ui-tenue)">/{{ $predios['cartas_mes'] }}</span></div><div class="ui-sub" style="margin:0;font-size:.66rem">Respuestas / cartas del mes</div>
                </a>
            </div>
            @foreach($predios['interesados'] as $p)
                <div class="ui-renglon">
                    <div class="ui-renglon-ico verde">🏗</div>
                    <div class="ui-renglon-cuerpo">
                        <div class="ui-renglon-tit">{{ $p->calle }} {{ $p->numero }}</div>
                        <div class="ui-renglon-sub">{{ $p->colonia }}@if($p->viviendas) · hasta {{ $p->viviendas }} deptos @endif· interesado {{ $p->estado_at?->diffForHumans() }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="ui-lista">
            <div class="ui-lista-cab"><h3>⏸ Tratos estancados @if($estancadosTotal)<x-ui.pildora color="ambar">{{ $estancadosTotal }}</x-ui.pildora>@endif</h3><a href="{{ route('operations.index') }}">Pipeline →</a></div>
            <div class="ui-renglon-sub" style="padding:0 1.1rem .4rem">Activos sin cambiar de etapa en {{ \App\Http\Controllers\Admin\DashboardController::DIAS_ESTANCADO }}+ días</div>
            @forelse($estancados as $op)
                @php $dias = (int) \Illuminate\Support\Carbon::parse($op->ultimo_cambio)->diffInDays(now()); @endphp
                <div class="ui-renglon">
                    <div class="ui-renglon-cuerpo">
                        <div class="ui-renglon-tit"><a href="{{ route('operations.show', $op) }}">{{ $op->client?->name ?? ($op->property?->title ?? 'Operación #' . $op->id) }}</a></div>
                        <div class="ui-renglon-sub">{{ ['captacion' => 'Captación', 'venta' => 'Venta', 'renta' => 'Renta', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar'][$op->type] ?? ucfirst($op->type) }} · {{ $op->stage_label }}@if($op->property) · {{ $op->property->address ?: $op->property->title }}@endif</div>
                    </div>
                    <x-ui.pildora :color="$dias >= 30 ? 'rojo' : 'ambar'">{{ $dias }} días</x-ui.pildora>
                </div>
            @empty
                <div class="ui-vacio">Ningún trato parado. 👌</div>
            @endforelse
        </div>

        @if($rentasPorVencer->isNotEmpty())
        <div class="ui-lista">
            <div class="ui-lista-cab"><h3>🔑 Rentas que vencen pronto</h3><a href="{{ route('rentals.index') }}">Rentas →</a></div>
            @foreach($rentasPorVencer as $r)
                @php $faltan = (int) now()->diffInDays($r->lease_end_date); @endphp
                <div class="ui-renglon">
                    <div class="ui-renglon-cuerpo">
                        <div class="ui-renglon-tit"><a href="{{ route('rentals.show', $r) }}">{{ $r->property?->address ?: ($r->property?->title ?? 'Renta #' . $r->id) }}</a></div>
                        <div class="ui-renglon-sub">{{ $r->tenantClient?->name ?? 'Inquilino' }} · vence {{ $r->lease_end_date->translatedFormat('d M Y') }}</div>
                    </div>
                    <x-ui.pildora :color="$faltan <= 30 ? 'rojo' : 'ambar'">{{ $faltan }} días</x-ui.pildora>
                </div>
            @endforeach
        </div>
        @endif

        <x-ui.tarjeta>
            <div class="ui-lbl" style="margin-bottom:.6rem">Acciones rápidas</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.45rem">
                <a href="{{ route('admin.form-submissions.create') }}" class="btn btn-primary" style="justify-content:center;grid-column:1 / -1">+ Nuevo lead</a>
                <a href="{{ route('clients.create') }}" class="btn btn-outline" style="justify-content:center">+ Cliente</a>
                <a href="{{ route('properties.create') }}" class="btn btn-outline" style="justify-content:center">+ Propiedad</a>
                <a href="{{ route('operations.create') }}" class="btn btn-outline" style="justify-content:center;grid-column:1 / -1">+ Nueva operación</a>
            </div>
        </x-ui.tarjeta>
    </div>
</div>
@endsection
