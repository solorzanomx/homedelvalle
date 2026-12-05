@extends('layouts.app-sidebar')
@section('title', 'Dashboard')

@section('styles')
{{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles') en una (anidarla descartaba la
     primera regla). Dashboard "qué hago hoy": docs/funcionalidades/dashboard-hoy.md --}}
.greeting-bar { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 1.25rem; gap: 1rem; flex-wrap: wrap; }
.greeting h2 { font-size: 1.35rem; font-weight: 700; color: var(--text); margin-bottom: .15rem; }
.greeting p { font-size: .85rem; color: var(--text-muted); }
.greeting-date { font-size: .82rem; color: var(--text-muted); text-align: right; }

.nums { display: grid; grid-template-columns: 1.6fr repeat(3, 1fr); gap: .75rem; margin-bottom: 1.25rem; }
@media (max-width: 1100px) { .nums { grid-template-columns: 1fr 1fr; } }
.num-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: .8rem 1rem; text-decoration: none; color: inherit; display: block; }
a.num-card:hover { border-color: var(--primary); }
.num-val { font-size: 1.35rem; font-weight: 700; line-height: 1.1; }
.num-lbl { font-size: .72rem; color: var(--text-muted); margin-top: .1rem; }
.origenes { display: flex; gap: .35rem; flex-wrap: wrap; margin-top: .45rem; }
.origen-chip { font-size: .7rem; padding: 2px 8px; border-radius: 10px; background: var(--bg); color: var(--text-muted); text-decoration: none; }
.origen-chip:hover { color: var(--primary); }
.origen-chip b { color: var(--text); }

.dash-grid { display: grid; grid-template-columns: 1fr 360px; gap: 1.25rem; align-items: start; }
@media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr; } }
.section-head { display: flex; justify-content: space-between; align-items: center; gap: .5rem; padding: .9rem 1rem .4rem; }
.section-head h3 { font-size: .92rem; font-weight: 600; color: var(--text); }
.section-head a { font-size: .78rem; color: var(--primary); text-decoration: none; font-weight: 500; }
.sub-head { font-size: .66rem; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); padding: .6rem 1rem .2rem; }

.row { display: flex; align-items: center; gap: .7rem; padding: .6rem 1rem; border-bottom: 1px solid var(--border); }
.row:last-child { border-bottom: none; }
.row:hover { background: var(--bg); }
.row-ico { width: 30px; height: 30px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: .9rem; flex-shrink: 0; background: var(--bg); }
.row-body { flex: 1; min-width: 0; }
.row-tit { font-size: .85rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.row-tit a { color: inherit; text-decoration: none; }
.row-tit a:hover { color: var(--primary); }
.row-sub { font-size: .73rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.row-acts { display: flex; gap: .25rem; flex-shrink: 0; }
.act-btn { min-width: 30px; height: 30px; padding: 0 .4rem; border-radius: 8px; border: 1px solid var(--border); background: var(--card); display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; text-decoration: none; color: var(--text); cursor: pointer; }
.act-btn:hover { border-color: var(--primary); }
.act-btn.wa { border-color: #bbf7d0; background: #f0fdf4; }
.chk { width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--border); background: var(--card); cursor: pointer; padding: 0; flex-shrink: 0; }
.chk:hover { border-color: #10b981; background: #ecfdf5; }
.tag { font-size: .66rem; font-weight: 700; padding: 1px 7px; border-radius: 10px; white-space: nowrap; }
.tag-red { background: #fee2e2; color: #b91c1c; } .tag-amber { background: #fef3c7; color: #92400e; }
.tag-blue { background: #eff6ff; color: #1d4ed8; } .tag-green { background: #dcfce7; color: #166534; }
.vacio { padding: .9rem 1rem; font-size: .82rem; color: var(--text-muted); }
.alerta-docs { display: flex; align-items: center; gap: .6rem; padding: .65rem 1rem; background: #fffbeb; border-top: 1px solid #fde68a; font-size: .82rem; color: #92400e; text-decoration: none; }
.predio-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .5rem; padding: .2rem 1rem .6rem; }
.predio-stat { text-align: center; background: var(--bg); border-radius: 8px; padding: .5rem .3rem; text-decoration: none; color: inherit; }
.predio-stat b { display: block; font-size: 1.15rem; }
.predio-stat span { font-size: .66rem; color: var(--text-muted); }
@endsection

@section('content')
@php
    $saludo = now()->hour < 12 ? 'Buenos días' : (now()->hour < 19 ? 'Buenas tardes' : 'Buenas noches');
    $pendientes = $tareas->count() + $seguimientos->count() + $visitas->filter(fn ($v) => $v->scheduled_at->isToday() && ! $v->completed_at)->count() + ($porContactarTotal ?? 0);
    $origenUrl = fn ($o) => route('admin.form-submissions.index', ['origen' => $o]);
@endphp

<div class="greeting-bar">
    <div class="greeting">
        <h2>{{ $saludo }}, {{ $user->name }}</h2>
        <p>{{ $pendientes ? "Tienes {$pendientes} " . ($pendientes === 1 ? 'pendiente' : 'pendientes') . ' para hoy' : 'Todo al día — buen trabajo' }}</p>
    </div>
    <div class="greeting-date">
        {{ ucfirst(now()->translatedFormat('l, d M Y')) }}
        @if($esAdmin)
        <div style="margin-top:.3rem">
            <a href="{{ route('admin.dashboard', $equipo ? [] : ['equipo' => 1]) }}" style="font-size:.75rem;color:var(--primary)">{{ $equipo ? 'Ver solo lo mío' : 'Ver todo el equipo' }}</a>
        </div>
        @endif
    </div>
</div>

{{-- ===== NÚMEROS DEL MES: cada uno lleva a la lista filtrada ===== --}}
<div class="nums">
    <div class="num-card">
        <div class="num-val">{{ $numeros['leads'] }}</div>
        <div class="num-lbl">Leads este mes · por origen
            @if($numeros['leads'])· <a href="{{ route('admin.form-submissions.index', ['zona' => 'bj']) }}" style="color:#15803d;font-weight:600" title="Leads de Benito Juárez (los que sí puedes atender)">{{ (int) round($numeros['en_bj'] / $numeros['leads'] * 100) }}% en BJ</a>@endif
        </div>
        <div class="origenes">
            @foreach(\App\Support\LeadResumen::ORIGENES as $o => $lbl)
                @if($numeros['por_origen'][$o] ?? 0)
                <a href="{{ $origenUrl($o) }}" class="origen-chip" title="{{ $numeros['bj_por_origen'][$o] ?? 0 }} de {{ $numeros['por_origen'][$o] }} son de Benito Juárez">{{ $lbl }} <b>{{ $numeros['por_origen'][$o] }}</b> <span style="color:#15803d">· {{ $numeros['bj_por_origen'][$o] ?? 0 }} BJ</span></a>
                @endif
            @endforeach
            @if(! $numeros['leads'])<span class="origen-chip">Aún ninguno</span>@endif
        </div>
    </div>
    <a href="{{ route('admin.form-submissions.index') }}" class="num-card" title="Leads del mes contactados dentro de las primeras 24 horas">
        <div class="num-val" style="color:{{ $numeros['pct_24h'] === null ? 'inherit' : ($numeros['pct_24h'] >= 80 ? '#15803d' : ($numeros['pct_24h'] >= 50 ? '#b45309' : '#dc2626')) }}">{{ $numeros['pct_24h'] === null ? '—' : $numeros['pct_24h'] . '%' }}</div>
        <div class="num-lbl">Contactados en menos de 24 h</div>
    </a>
    <a href="{{ route('admin.form-submissions.index', ['bandeja' => 'convertidos']) }}" class="num-card">
        <div class="num-val">{{ $numeros['convertidos'] }}</div>
        <div class="num-lbl">Leads del mes ya clientes</div>
    </a>
    <a href="{{ route('operations.index') }}" class="num-card">
        <div class="num-val">{{ $numeros['cerradas'] }}</div>
        <div class="num-lbl">Operaciones cerradas este mes</div>
    </a>
</div>

<div class="dash-grid">
    {{-- ===== IZQUIERDA: HOY ===== --}}
    <div>
        <div class="card">
            <div class="card-body" style="padding:0">
                <div class="section-head"><h3>Hoy</h3><a href="{{ route('tasks.index') }}">Todas las tareas</a></div>

                {{-- Visitas de hoy y mañana --}}
                @if($visitas->isNotEmpty())
                <div class="sub-head">Visitas</div>
                @foreach($visitas as $v)
                    @php
                        $nombre = $v->contactName() ?? 'Visita';
                        $url = $v->client_id ? route('clients.show', $v->client_id) : ($v->form_submission_id ? route('admin.form-submissions.show', $v->form_submission_id) : null);
                    @endphp
                    <div class="row" @if($v->completed_at) style="opacity:.55;" @endif>
                        <div class="row-ico">{{ $v->completed_at ? '✅' : '📅' }}</div>
                        <div class="row-body">
                            <div class="row-tit">@if($url)<a href="{{ $url }}">{{ $nombre }}</a>@else{{ $nombre }}@endif</div>
                            <div class="row-sub">{{ $v->scheduled_at->isToday() ? 'Hoy' : 'Mañana' }} {{ $v->scheduled_at->format('H:i') }}@if($v->property) · {{ $v->property->address }}{{ $v->property->colony ? ', ' . $v->property->colony : '' }}@endif</div>
                        </div>
                        @if($v->outcome === 'no_asistio')<span class="tag tag-amber">No llegó</span>
                        @elseif($v->feedback_submitted_at)<span class="tag tag-green">Terminó · opinó ⭐</span>
                        @elseif($v->completed_at)<span class="tag tag-green">Terminó</span>
                        @elseif($v->scheduled_at->isPast())<span class="tag tag-amber" title="Ábrela y marca cómo le fue">Por cerrar</span>
                        @elseif($v->confirmed_at)<span class="tag tag-green">Confirmada</span>
                        @elseif($v->reschedule_requested_at)<span class="tag tag-amber">Pide reagendar</span>
                        @else<span class="tag tag-blue">Sin confirmar</span>@endif
                    </div>
                @endforeach
                @endif

                {{-- Seguimientos de leads (cadencia 0/3/7/14) --}}
                @if($seguimientos->isNotEmpty())
                <div class="sub-head">Seguimiento de leads</div>
                @foreach($seguimientos as $l)
                    @php $vencido = $l->next_follow_up_at->lt(today()); @endphp
                    <div class="row">
                        <div class="row-ico">🔁</div>
                        <div class="row-body">
                            <div class="row-tit"><a href="{{ route('admin.form-submissions.show', $l) }}">{{ $l->full_name }}</a> <span class="row-sub">· {{ \App\Support\LeadResumen::queQuiere($l) }}</span></div>
                            <div class="row-sub">{{ $l->unanswered_attempts ? $l->unanswered_attempts . ' sin respuesta' : 'Contestó' }} · @if($equipo){{ $l->assignedUser?->name ?? 'Sin asignar' }} · @endif{{ $vencido ? 'vencido ' . $l->next_follow_up_at->translatedFormat('d M') : 'hoy' }}</div>
                        </div>
                        @if($vencido)<span class="tag tag-red">Vencido</span>@endif
                        <div class="row-acts">
                            @if($l->phone && $l->phone !== 'sin teléfono')
                            <a href="{{ route('admin.form-submissions.whatsapp', $l) }}" target="_blank" class="act-btn wa" title="WhatsApp (cuenta como intento)">💬</a>
                            @endif
                            <a href="{{ route('admin.form-submissions.show', $l) }}" class="act-btn" title="Abrir">→</a>
                        </div>
                    </div>
                @endforeach
                @endif

                {{-- Tareas vencidas y de hoy --}}
                <div class="sub-head">Tareas {{ $equipo ? 'del equipo' : '' }}</div>
                @forelse($tareas as $t)
                    @php $vencida = $t->due_date->lt(today()); @endphp
                    <div class="row">
                        <form method="POST" action="{{ route('tasks.toggleComplete', $t->id) }}" style="margin:0">@csrf @method('PATCH')
                            <button type="submit" class="chk" title="Marcar como hecha"></button>
                        </form>
                        <div class="row-body">
                            <div class="row-tit">{{ $t->title }}</div>
                            <div class="row-sub">
                                @if($t->client)<a href="{{ route('clients.show', $t->client) }}" style="color:inherit">{{ $t->client->name }}</a> · @endif
                                {{ $vencida ? 'Vencida ' . $t->due_date->translatedFormat('d M') : 'Hoy' }}
                            </div>
                        </div>
                        @if($vencida)<span class="tag tag-red">Vencida</span>@endif
                    </div>
                @empty
                    <div class="vacio">Sin tareas para hoy.</div>
                @endforelse

                @if($docsPorRevisar > 0)
                <a href="{{ route('documents.inbox') }}" class="alerta-docs">📄 <span style="flex:1"><strong>{{ $docsPorRevisar }}</strong> {{ $docsPorRevisar === 1 ? 'documento' : 'documentos' }} por revisar</span> →</a>
                @endif
                @if(($observatorioPorRevisar ?? 0) > 0)
                <a href="{{ route('admin.market.cierre') }}" class="alerta-docs">📊 <span style="flex:1">Observatorio: <strong>{{ $observatorioPorRevisar }}</strong> {{ $observatorioPorRevisar === 1 ? 'casilla espera' : 'casillas esperan' }} tu revisión del cierre del mes</span> →</a>
                @endif
            </div>
        </div>

        {{-- Leads por contactar --}}
        <div class="card" style="margin-top:1rem">
            <div class="card-body" style="padding:0">
                <div class="section-head">
                    <h3 @if($porContactarTotal) style="color:var(--danger)" @endif>Leads por contactar @if($porContactarTotal)<span class="tag tag-red">{{ $porContactarTotal }}</span>@endif</h3>
                    <a href="{{ route('admin.form-submissions.index', ['bandeja' => 'por_contactar']) }}">Ver bandeja</a>
                </div>
                @forelse($porContactar as $l)
                    <div class="row">
                        <div class="row-ico">{{ $l->lead_temperature === 'hot' ? '🔥' : '✉️' }}</div>
                        <div class="row-body">
                            <div class="row-tit"><a href="{{ route('admin.form-submissions.show', $l) }}">{{ $l->full_name }}</a></div>
                            <div class="row-sub">{{ \App\Support\LeadResumen::queQuiere($l) }} · {{ \App\Support\LeadResumen::origen($l)[0] }} · {{ $l->created_at->diffForHumans() }}</div>
                        </div>
                        <div class="row-acts">
                            @if($l->phone && $l->phone !== 'sin teléfono')
                            <a href="{{ route('admin.form-submissions.whatsapp', $l) }}" target="_blank" class="act-btn wa" title="WhatsApp (cuenta como intento)">💬</a>
                            @endif
                            <a href="{{ route('admin.form-submissions.show', $l) }}" class="act-btn" title="Abrir">→</a>
                        </div>
                    </div>
                @empty
                    <div class="vacio">Todos los leads nuevos ya tienen al menos un intento. 👌</div>
                @endforelse
            </div>
        </div>

        {{-- Actividad reciente (clientes y leads) --}}
        <div class="card" style="margin-top:1rem">
            <div class="card-body" style="padding:0">
                <div class="section-head"><h3>Actividad reciente</h3></div>
                @forelse($actividad as $a)
                    @php
                        $nombre = $a->contactName() ?? '—';
                        $url = $a->client_id ? route('clients.show', $a->client_id) : ($a->form_submission_id ? route('admin.form-submissions.show', $a->form_submission_id) : null);
                        $que = \App\Support\LeadSeguimiento::etiquetaResultado($a->outcome)
                            ?? ['note' => 'Nota', 'call' => 'Llamada', 'visit' => 'Visita', 'meeting' => 'Reunión', 'whatsapp' => 'WhatsApp', 'email' => 'Correo', 'valuation' => 'Opinión de valor', 'presentation_email' => 'Presentación por correo', 'presentation_whatsapp' => 'Presentación por WhatsApp'][$a->type] ?? ucfirst((string) $a->type);
                    @endphp
                    <div class="row">
                        <div class="row-body">
                            <div class="row-tit">{{ $que }} · @if($url)<a href="{{ $url }}">{{ $nombre }}</a>@else{{ $nombre }}@endif @if(! $a->client_id && $a->form_submission_id)<span class="tag tag-blue">Lead</span>@endif</div>
                            <div class="row-sub">{{ $a->user?->name ?? 'Sistema' }} · {{ $a->created_at->diffForHumans() }}@if($a->description && $a->type === 'note') · {{ \Illuminate\Support\Str::limit($a->description, 70) }}@endif</div>
                        </div>
                    </div>
                @empty
                    <div class="vacio">Sin actividad todavía.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- ===== DERECHA: EL NEGOCIO ===== --}}
    <div>
        {{-- Predios → constructoras --}}
        <div class="card">
            <div class="card-body" style="padding:0">
                <div class="section-head"><h3>Predios → constructoras</h3>
                    @if(\Illuminate\Support\Facades\Route::has('prospeccion-predios.index'))<a href="{{ route('prospeccion-predios.index') }}">Prospección</a>@endif
                </div>
                <div class="predio-stats">
                    <a class="predio-stat" href="{{ route('admin.form-submissions.index', ['type' => 'vendedor_predio', 'bandeja' => 'por_contactar']) }}" title="Leads de Analiza tu predio sin ningún intento">
                        <b style="{{ $predios['analiza_sin_atender'] ? 'color:#dc2626' : '' }}">{{ $predios['analiza_sin_atender'] }}</b><span>Analiza tu predio sin atender</span>
                    </a>
                    <a class="predio-stat" href="{{ \Illuminate\Support\Facades\Route::has('prospeccion-predios.index') ? route('prospeccion-predios.index', ['estado' => 'interesado']) : '#' }}">
                        <b>{{ $predios['interesados_total'] }}</b><span>Prospectos interesados</span>
                    </a>
                    <a class="predio-stat" href="{{ route('admin.form-submissions.index', ['origen' => 'cartas']) }}" title="Cartas puestas en campaña este mes y respuestas (por el QR)">
                        <b>{{ $predios['respuestas_mes'] }}<span style="font-size:.75rem;color:var(--text-muted)">/{{ $predios['cartas_mes'] }}</span></b><span>Respuestas / cartas del mes</span>
                    </a>
                </div>
                @foreach($predios['interesados'] as $p)
                    <div class="row">
                        <div class="row-ico">🏗</div>
                        <div class="row-body">
                            <div class="row-tit">{{ $p->calle }} {{ $p->numero }}</div>
                            <div class="row-sub">{{ $p->colonia }}@if($p->viviendas) · hasta {{ $p->viviendas }} deptos @endif· interesado {{ $p->estado_at?->diffForHumans() }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Tratos estancados --}}
        <div class="card" style="margin-top:1rem">
            <div class="card-body" style="padding:0">
                <div class="section-head"><h3>Tratos estancados @if($estancadosTotal)<span class="tag tag-amber">{{ $estancadosTotal }}</span>@endif</h3><a href="{{ route('operations.index') }}">Pipeline</a></div>
                <div class="row-sub" style="padding:0 1rem .4rem">Activos sin cambiar de etapa en {{ \App\Http\Controllers\Admin\DashboardController::DIAS_ESTANCADO }}+ días</div>
                @forelse($estancados as $op)
                    @php $dias = (int) \Illuminate\Support\Carbon::parse($op->ultimo_cambio)->diffInDays(now()); @endphp
                    <div class="row">
                        <div class="row-body">
                            <div class="row-tit"><a href="{{ route('operations.show', $op) }}">{{ $op->client?->name ?? ($op->property?->title ?? 'Operación #' . $op->id) }}</a></div>
                            <div class="row-sub">{{ ['captacion' => 'Captación', 'venta' => 'Venta', 'renta' => 'Renta', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar'][$op->type] ?? ucfirst($op->type) }} · {{ $op->stage_label }}@if($op->property) · {{ $op->property->address ?: $op->property->title }}@endif</div>
                        </div>
                        <span class="tag {{ $dias >= 30 ? 'tag-red' : 'tag-amber' }}">{{ $dias }} días</span>
                    </div>
                @empty
                    <div class="vacio">Ningún trato parado. 👌</div>
                @endforelse
            </div>
        </div>

        {{-- Rentas por vencer --}}
        @if($rentasPorVencer->isNotEmpty())
        <div class="card" style="margin-top:1rem">
            <div class="card-body" style="padding:0">
                <div class="section-head"><h3>Rentas que vencen pronto</h3><a href="{{ route('rentals.index') }}">Rentas</a></div>
                @foreach($rentasPorVencer as $r)
                    <div class="row">
                        <div class="row-body">
                            <div class="row-tit"><a href="{{ route('rentals.show', $r) }}">{{ $r->property?->address ?: ($r->property?->title ?? 'Renta #' . $r->id) }}</a></div>
                            <div class="row-sub">{{ $r->tenantClient?->name ?? 'Inquilino' }} · vence {{ $r->lease_end_date->translatedFormat('d M Y') }}</div>
                        </div>
                        <span class="tag {{ $r->lease_end_date->diffInDays(now()) <= 30 ? 'tag-red' : 'tag-amber' }}">{{ (int) now()->diffInDays($r->lease_end_date) }} días</span>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Acciones rápidas --}}
        <div class="card" style="margin-top:1rem">
            <div class="card-body">
                <div style="display:flex; flex-direction:column; gap:.4rem;">
                    <a href="{{ route('admin.form-submissions.create') }}" class="btn btn-primary" style="justify-content:center; width:100%;">+ Nuevo lead</a>
                    <a href="{{ route('clients.create') }}" class="btn btn-outline" style="justify-content:center; width:100%;">+ Nuevo cliente</a>
                    <a href="{{ route('operations.create') }}" class="btn btn-outline" style="justify-content:center; width:100%;">+ Nueva operación</a>
                    <a href="{{ route('properties.create') }}" class="btn btn-outline" style="justify-content:center; width:100%;">+ Nueva propiedad</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
