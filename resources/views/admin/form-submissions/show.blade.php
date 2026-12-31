@extends('layouts.app-sidebar')
@section('title', 'Lead: ' . \App\Support\LeadResumen::nombreLista($submission))

{{-- CSS crudo: @yield('styles') vive DENTRO de un <style> del layout — no anidar etiquetas <style> aquí --}}
@section('styles')
.lead-grid { display: grid; grid-template-columns: 1fr 300px; gap: 1.5rem; align-items: start; }
.ls-lbl { font-size: .66rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); margin-bottom: .2rem; }
.ls-val { font-size: .86rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; }
.ls-sub { color: var(--text-muted); font-weight: 400; font-size: .78rem; }
.uc-ok { color: #15803d; } .uc-atento { color: #b45309; } .uc-frio { color: #dc2626; }
.kv { display: flex; gap: 1rem; padding: .6rem 1.2rem; border-bottom: 1px solid var(--border); font-size: .86rem; align-items: flex-start; }
.kv:last-child { border-bottom: none; }
.kv > span:first-child { width: 150px; flex-shrink: 0; font-size: .76rem; font-weight: 600; color: var(--text-muted); }
.kv > span:last-child { word-break: break-word; white-space: pre-line; }
.tl-item { display: flex; gap: .75rem; padding: .7rem 1.2rem; border-bottom: 1px solid var(--border); }
.tl-item:last-child { border-bottom: none; }
.tl-dot { width: 9px; height: 9px; border-radius: 50%; margin-top: .35rem; flex-shrink: 0; }
.tl-filtros { display: flex; gap: .35rem; flex-wrap: wrap; }
.tl-filtro { padding: .2rem .65rem; border-radius: 14px; font-size: .72rem; border: 1px solid var(--border); background: var(--card); color: var(--text-muted); cursor: pointer; }
.tl-filtro.active { background: var(--primary); border-color: var(--primary); color: #fff; }
.int-btns { display: grid; grid-template-columns: 1fr 1fr; gap: .4rem; }
.int-btns button { font-size: .76rem; padding: .45rem .4rem; justify-content: center; }
@media (max-width: 768px) {
    /* En el teléfono: una columna y las ACCIONES primero (WhatsApp, estado,
       convertir) — el broker responde desde la calle; los datos van después. */
    .lead-grid { grid-template-columns: 1fr; gap: 1rem; }
    .lead-actions { order: -1; }
    .lead-actions .card { margin-bottom: 0.75rem; }
}
@endsection

@section('content')
{{-- Ficha del lead con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15): franja con lo esencial y
     avisos de color; los bloques de abajo conservan su contenido y lógica, con el estilo de .ui-ficha. --}}
@php
    $tempHdr = match($submission->lead_temperature) {
        'hot' => ['🔥 Caliente', 'rgba(248,113,113,.2)', '#fca5a5'], 'warm' => ['☀ Tibio', 'rgba(251,191,36,.18)', '#fcd34d'], 'cold' => ['❄ Frío', 'rgba(147,197,253,.18)', '#93c5fd'], default => null,
    };
    $estadoHdr = ['new' => 'Nuevo', 'contacted' => 'Contactado', 'qualified' => 'Calificado', 'won' => 'Ganado', 'lost' => 'Perdido'][$submission->status] ?? $submission->status;
    $motivoHdr = $submission->status === 'lost' && $submission->lost_reason ? (\App\Support\LeadSeguimiento::MOTIVOS_PERDIDO[$submission->lost_reason] ?? \App\Support\LeadSeguimiento::etiquetaResultado($submission->lost_reason) ?? $submission->lost_reason) : null;
    $uc = $resumen['ultimo_contacto']; $px = $resumen['proximo']; $dup = $resumen['duplicados']; [$origenTxt, $origenUrl] = $resumen['origen'];
    $pf = 'font-size:.76rem;padding:.3rem .7rem;text-decoration:none';
    $ucColor = $uc ? (['ok' => '#6ee7b7', 'atento' => '#fcd34d', 'frio' => '#fca5a5'][$uc['nivel']] ?? '#fff') : '#fca5a5';
@endphp

<x-ui.franja :titulo="$submission->full_name"
             :sub="$submission->getFormTypeLabel() . ' · llegó ' . $submission->created_at->translatedFormat('d M Y · H:i') . ' · ' . ($submission->assignedUser?->name ? 'responsable: ' . $submission->assignedUser->name : 'sin responsable')">
    <x-slot:derecha>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;justify-content:flex-end;align-items:center">
            <span class="ui-pildora" style="{{ $pf }};background:rgba(255,255,255,.12);color:#fff">{{ $estadoHdr }}@if($motivoHdr) · {{ $motivoHdr }}@endif</span>
            @if($tempHdr)<span class="ui-pildora" style="{{ $pf }};background:{{ $tempHdr[1] }};color:{{ $tempHdr[2] }}">{{ $tempHdr[0] }}</span>@endif
            @if($submission->zona === 'fuera')<span class="ui-pildora" style="{{ $pf }};background:rgba(255,255,255,.1);color:#cbd5e1">Fuera de BJ</span>
            @elseif($submission->zona === 'bj')<span class="ui-pildora" style="{{ $pf }};background:rgba(16,185,129,.18);color:#6ee7b7">Benito Juárez</span>@endif
            <a href="{{ route('admin.form-submissions.index') }}" class="ui-pildora" style="{{ $pf }};background:rgba(255,255,255,.08);color:#fff">← Bandeja</a>
        </div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <x-ui.cifra etiqueta="Qué quiere" :valor="$resumen['que_quiere']" />
        <div class="ui-franja-cifra">
            <div class="ui-lbl">De dónde llegó</div>
            <div class="ui-num sm texto" title="{{ $origenTxt }}">@if($origenUrl)<a href="{{ $origenUrl }}" target="_blank" rel="noopener">{{ $origenTxt }} ↗</a>@else{{ $origenTxt }}@endif</div>
            <div class="ui-sub" style="color:rgba(255,255,255,.6)">{{ $submission->created_at->diffForHumans() }}</div>
        </div>
        <x-ui.cifra etiqueta="Último contacto" :valor="$uc ? $uc['texto'] : 'Nadie le ha escrito'" :color="$ucColor">{{ $uc ? $uc['canal'] : '' }}@if((int) $submission->unanswered_attempts > 0){{ $uc ? ' · ' : '' }}{{ $submission->unanswered_attempts }} {{ $submission->unanswered_attempts == 1 ? 'intento' : 'intentos' }} sin respuesta @endif@if(! $uc && ($esp = \App\Support\PrimerContacto::espera($submission)) && $esp['nivel'] !== 'ok')<span style="color:{{ $esp['nivel'] === 'rojo' ? '#b91c1c' : '#b45309' }};font-weight:700;">{{ $esp['nivel'] === 'rojo' ? '🚨' : '⏰' }} {{ $esp['horas'] }} h hábiles esperando{{ $esp['nivel'] === 'rojo' ? ' (le prometimos menos de 24 h)' : '' }}</span>@endif</x-ui.cifra>
        <x-ui.cifra etiqueta="Próximo" :valor="$px ? $px['texto'] : (in_array($submission->status, ['lost', 'won'], true) ? 'Cerrado' : 'Nada programado')" :color="$px && $px['alerta'] ? '#fca5a5' : '#fff'">@if($px){{ $px['fecha']->isToday() ? 'hoy' : ($px['fecha']->isPast() ? 'vencido ' . $px['fecha']->translatedFormat('d M') : $px['fecha']->translatedFormat('D d M')) }}@endif</x-ui.cifra>
    </div>
</x-ui.franja>

@if(session('success'))
    <x-ui.aviso color="verde">✓ {{ session('success') }}</x-ui.aviso>
@endif

{{-- Leads repetidos (2026-12-04, docs/funcionalidades/leads-repetidos.md) --}}
@if($submission->duplicate_of_id && $submission->duplicateOf)
<x-ui.aviso color="ambar" style="justify-content:space-between">
    <span>🔁 <strong>Repetido:</strong> esta persona ya había pedido informes. Todo se lleva en su lead principal:
        <a href="{{ route('admin.form-submissions.show', $submission->duplicate_of_id) }}">{{ $submission->duplicateOf->full_name }} · {{ \App\Support\LeadResumen::queQuiere($submission->duplicateOf) }} →</a></span>
    <form method="POST" action="{{ route('admin.form-submissions.separar', $submission) }}" onsubmit="return confirm('¿No es la misma persona? Se separa y vuelve a ser un lead aparte.')">@csrf
        <button class="btn btn-sm btn-outline" type="submit">No es la misma persona: separar</button></form>
</x-ui.aviso>
@endif
@php
    $tambienPor = collect(($submission->payload ?? [])['tambien_por'] ?? []);
    $posibles = $submission->duplicate_of_id ? collect() : \App\Support\LeadDuplicado::posibles($submission)->reject(fn ($o) => $o->duplicate_of_id === $submission->id || $o->id === $submission->duplicate_of_id);
@endphp
@if($tambienPor->isNotEmpty())
<x-ui.aviso color="rojo">
    <span>🔥 <strong>Volvió a escribir.</strong> También llegó por:
    @foreach($tambienPor as $t)<a href="{{ route('admin.form-submissions.show', $t['lead_id']) }}">{{ $t['canal'] }}{{ ! empty($t['at']) ? ' (' . \Carbon\Carbon::parse($t['at'])->translatedFormat('d M H:i') . ')' : '' }}</a>@if(! $loop->last) · @endif @endforeach
    — pidió informes {{ $tambienPor->count() + 1 }} veces: está interesado.</span>
</x-ui.aviso>
@endif
@if($posibles->isNotEmpty())
<x-ui.aviso color="indigo">
    <span>🤔 <strong>¿Es la misma persona?</strong> Mismo nombre y mismo inmueble, pero otro correo/teléfono (no se unen solos):
    @foreach($posibles->take(3) as $o)
        <form method="POST" action="{{ route('admin.form-submissions.unir', $submission) }}" style="display:inline">@csrf<input type="hidden" name="otro" value="{{ $o->id }}">
            <a href="{{ route('admin.form-submissions.show', $o) }}">{{ $o->full_name }} ({{ \App\Support\LeadDuplicado::canal($o) }}, {{ $o->created_at->translatedFormat('d M') }})</a>
            <button class="btn btn-sm btn-outline" type="submit" style="font-size:.72rem;padding:.1rem .5rem">Unir</button></form>@if(! $loop->last) · @endif
    @endforeach</span>
</x-ui.aviso>
@endif

@if($dup['cliente'] || $dup['leads']->isNotEmpty())
<x-ui.aviso color="indigo">
    <div>
    @if($dup['cliente'])
        👤 {{ $submission->client_id ? 'Ya es cliente' : 'Parece que ya es cliente' }}: <a href="{{ route('clients.show', $dup['cliente']) }}">{{ $dup['cliente']->name }}</a>@if(! $submission->client_id) (mismo correo o teléfono). Al convertir se liga a ese cliente.@endif
    @endif
    @if($dup['leads']->isNotEmpty())
        <div @if($dup['cliente']) style="margin-top:.3rem" @endif>🔁 Esta persona dejó {{ $dup['leads']->count() }} {{ $dup['leads']->count() === 1 ? 'lead más' : 'leads más' }}:
            @foreach($dup['leads']->take(4) as $d)<a href="{{ route('admin.form-submissions.show', $d) }}">{{ \App\Support\LeadResumen::queQuiere($d) }} ({{ $d->created_at->translatedFormat('d M') }}){{ $d->lost_reason === 'repetido' ? ' · repetido' : '' }}</a>@if(! $d->client_id && $d->id !== $submission->duplicate_of_id && $d->lost_reason !== 'repetido' && ! $submission->duplicate_of_id && ! $submission->client_id)<form method="POST" action="{{ route('admin.form-submissions.unir', $submission) }}" style="display:inline">@csrf<input type="hidden" name="otro" value="{{ $d->id }}"><button class="btn btn-sm btn-outline" type="submit" style="font-size:.72rem;padding:.1rem .5rem;margin-left:.25rem" title="Unir: queda un solo lead (el más antiguo) y el otro como repetido">Unir</button></form>@endif @if(! $loop->last) · @endif @endforeach
        </div>
    @endif
    </div>
</x-ui.aviso>
@endif

@include('admin.form-submissions._camino', ['lead' => $submission])
@include('admin.form-submissions._panorama', ['lead' => $submission])

<div class="lead-grid ui-ficha">

    {{-- Main --}}
    <div>
        @php
            // El mensaje de WhatsApp contextual (si el lead preguntó por una propiedad, se
            // menciona desde el primer mensaje) ya no se arma aquí — los botones de WhatsApp
            // pasan por admin.form-submissions.whatsapp (marca "contactado" y redirige), que usa
            // App\Support\LeadWhatsAppMessage::build() del lado del servidor. $propiedadLocal y
            // $nombreCorto sí se siguen usando en esta vista (tarjeta "Propiedad de interés",
            // preselección en "Agendar visita", encabezados).
            $propiedadLocal = null;
            if (!empty($submission->payload['propiedad_local_id'])) {
                $propiedadLocal = \App\Models\Property::find($submission->payload['propiedad_local_id']);
            }
            $nombreCorto = explode(' ', trim($submission->full_name))[0] ?: 'Hola';

            // «Soy asesor» en el formulario (Analiza tu predio, etc.) también cuenta (2026-12-21, lead 388: el botón solo salía en leads de EasyBroker)
            $dijoAsesor = str_contains(mb_strtolower((string) ($submission->payload['relacion'] ?? '')), 'asesor');
            $esPosibleBroker = ($submission->lead_tag === 'LEAD_BROKER') || !empty($submission->payload['posible_broker']) || $dijoAsesor;
            $verificacionBroker = $submission->payload['broker_verification_data'] ?? null;
            $verificacionCompletada = !empty($submission->payload['broker_verification_completed_at']);
            $verificacionDecidida = $submission->status === 'qualified' || ($submission->payload['broker_verification_decision'] ?? null) === 'rejected';
        @endphp

        @if(!empty($submission->payload['ai_resumen']))
        <div class="card" style="border-left:4px solid #6366f1;background:#eef2ff">
            <div class="card-body" style="padding:0.85rem 1.2rem">
                <p style="margin:0;font-size:0.88rem;color:#3730a3"><strong>🤖 IA:</strong> {{ $submission->payload['ai_resumen'] }}
                    @if(!empty($submission->payload['ai_rol']))
                    <span class="badge" style="margin-left:0.5rem;background:#e0e7ff;color:#3730a3">{{ str_replace('_', ' ', $submission->payload['ai_rol']) }}</span>
                    @endif
                </p>
            </div>
        </div>
        @endif

        {{-- Respuesta sugerida por IA (tono de marca + pregunta calificadora) --}}
        <div class="card" style="border-left:4px solid #10b981;background:#ecfdf5">
            <div class="card-body" style="padding:0.95rem 1.2rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
                    <div style="flex:1;min-width:240px">
                        <p style="margin:0 0 0.35rem;font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#047857">💬 Respuesta sugerida</p>
                        @if(!empty($submission->payload['ai_situacion']))
                        <p style="margin:0 0 0.5rem;font-size:0.8rem;color:#065f46;background:#d1fae5;border-radius:6px;padding:0.4rem 0.6rem"><strong>🧭 Su situación:</strong> {{ $submission->payload['ai_situacion'] }}</p>
                        @endif
                        @php
                            // Lo que de verdad sale con el botón verde (2026-12-16): antes mostraba el primer mensaje aunque fuera el toque 3
                            $toqueAhora = \App\Support\LeadWhatsAppMessage::toque($submission);
                            $cadencia = $toqueAhora >= 2 && ! \App\Support\LeadNutricion::activa($submission);
                            $msgAhora = \App\Support\LeadWhatsAppMessage::build($submission, auth()->user());
                            $vencidoAhora = \App\Support\LeadWhatsAppMessage::horariosVencidos($msgAhora);
                        @endphp
                        @if(!empty($submission->payload['ai_respuesta']) || $cadencia)
                        <p style="margin:0 0 .3rem;font-size:0.72rem;color:#047857">Lo que manda el botón verde · <strong>{{ \App\Support\LeadWhatsAppMessage::etiquetaToque($submission) }}</strong></p>
                        <p style="margin:0;font-size:0.88rem;color:#064e3b;line-height:1.55;white-space:pre-line">{{ $msgAhora }}</p>
                        @if($vencidoAhora)<p style="margin:.45rem 0 0;font-size:.8rem;color:#b45309;background:#fffbeb;border-radius:6px;padding:.35rem .55rem">⚠ Propone un día que ya pasó: pulsa <strong>Regenerar</strong> para que ofrezca horarios nuevos. Mientras, el botón de WhatsApp no lo manda.</p>@endif
                        <p style="margin:0.5rem 0 0;font-size:0.72rem;color:#059669">{{ $cadencia ? 'Es el mensaje de este toque de la cadencia; edítalo a tu gusto en «Contactar» antes de mandarlo.' : 'Redactada por IA con el brief y tus notas internas — edítala a tu gusto en «Contactar» antes de mandarla (la IA aprende de tus cambios). Tip: escribe una observación en Notas internas y pulsa Regenerar para afinarla (y que salga firmada con tu nombre).' }}</p>
                        @else
                        <p style="margin:0;font-size:0.85rem;color:#065f46">Genera con IA el primer mensaje: usa el brief del lead, tus <strong>Notas internas</strong> como contexto, y firma con tu nombre.</p>
                        @endif
                    </div>
                    @php
                        $porPedir = \App\Support\LeadSituacion::datosPorPedir($submission);
                        $yaContesto = $submission->responded_at && (int) $submission->unanswered_attempts === 0;
                    @endphp
                    {{-- Guía y ruta de herencia solo si el caso ES de herencia (un heredero que llegó por un predio sigue el procedimiento de predio, 2026-12-14) --}}
                    @if(\App\Support\RutaHerencia::aplica($submission))
                    @php
                        // La guía que le toca según su situación (GuiasLeads, 2026-12-13): con testamento, sin escrituras, quiere vender…
                        $guiaLead = \App\Support\GuiasLeads::paraLead($submission);
                        $ligaGuia = \App\Support\GuiasLeads::url($guiaLead['slug'], $submission);
                        $intencionInm = $submission->payload['intencion_inmueble'] ?? null;
                    @endphp
                    <div style="flex-basis:100%;order:4;background:#fff;border:1px solid #c7d2fe;border-radius:8px;padding:.5rem .7rem;font-size:.78rem;color:#3730a3;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                        <strong>📄 Guía «{{ $guiaLead['titulo'] }}»</strong>
                        <span style="color:#4f46e5">la que le toca por su caso · liga personal: si la abre, queda en su historial y sube a caliente</span>
                        <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ json_encode($ligaGuia) }});this.textContent='✓ Copiada'">Copiar liga</button>
                        <a href="{{ route('admin.form-submissions.guias.ver', $guiaLead['slug']) }}" target="_blank" class="btn btn-sm btn-outline">Ver PDF</a>
                        @if(\App\Support\LeadResumen::correoReal($submission->email))
                            <form method="POST" action="{{ route('admin.form-submissions.guia-correo', $submission) }}" style="display:inline" onsubmit="return confirm('¿Enviar la guía a {{ $submission->email }}?')">@csrf
                                <button type="submit" class="btn btn-sm" style="background:#1E3A5F;color:#fff">✉️ Enviar por correo</button>
                            </form>
                        @endif
                        @if($intencionInm)<span style="flex-basis:100%;color:#1e3a5f">🏠 Sobre el inmueble dijo: <strong>{{ ['vender' => 'quieren venderlo', 'conservar' => 'quieren conservarlo', 'resolver' => 'solo resolver la sucesión', 'no_sabemos' => 'aún no saben'][$intencionInm] ?? $intencionInm }}</strong></span>@endif
                    </div>
                    @include('admin.form-submissions._ruta-herencia', ['lead' => $submission])
                    @endif
                    @include('admin.form-submissions._conversacion', ['lead' => $submission])
                    @include('admin._material-apoyo', ['para' => $submission])
                    @include('admin.form-submissions._ubicacion', ['lead' => $submission])
                    @include('admin.form-submissions._inmueble-propio', ['lead' => $submission])
                    {{-- Por dónde quiere recibir material (2026-12-13): la nutrición respeta lo que elija --}}
                    <div style="flex-basis:100%;order:5;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:.5rem .7rem;font-size:.78rem;color:#374151">
                        <strong>📬 ¿Por dónde prefiere recibir material?</strong>
                        @if($typo = \App\Support\CorreoTypos::sugerencia($submission->email))
                            <div style="margin:.3rem 0;color:#b91c1c;font-weight:600">⚠ Su correo «{{ $submission->email }}» parece tener un error: ¿es <strong>{{ $typo }}</strong>?
                                <form method="POST" action="{{ route('admin.form-submissions.canal', $submission) }}" style="display:inline">@csrf
                                    <input type="hidden" name="canal" value="{{ $submission->canal_preferido ?: 'correo' }}"><input type="hidden" name="email" value="{{ $typo }}">
                                    <button class="btn btn-sm btn-outline" type="submit">Corregir a {{ $typo }}</button>
                                </form>
                            </div>
                        @endif
                        @if($submission->canal_preferido)
                            <span style="color:#15803d"> Por {{ $submission->canal_preferido === 'correo' ? 'correo' : 'WhatsApp' }} (dio permiso {{ $submission->permiso_nutricion_at?->locale('es')->diffForHumans() }}).</span>
                        @else
                            <span style="color:var(--text-muted)"> Pregúntaselo cuando conteste: «¿Te mando la guía por aquí o prefieres por correo?»</span>
                        @endif
                        <form method="POST" action="{{ route('admin.form-submissions.canal', $submission) }}" style="display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.35rem;align-items:center">
                            @csrf
                            <button name="canal" value="whatsapp" class="btn btn-sm btn-outline">Por WhatsApp</button>
                            <input type="email" name="email" value="{{ filter_var($submission->email, FILTER_VALIDATE_EMAIL) ? $submission->email : '' }}" placeholder="su correo" class="form-input" style="max-width:210px;padding:.25rem .5rem;font-size:.78rem">
                            <button name="canal" value="correo" class="btn btn-sm btn-outline">Por correo</button>
                        </form>
                    </div>
                    @if($porPedir)
                    <div style="flex-basis:100%;order:3;background:#fff;border:1px dashed #6ee7b7;border-radius:8px;padding:.55rem .7rem;font-size:.78rem;color:#065f46">
                        <strong>📋 Datos por conseguir y cómo pedirlos</strong>
                        <span style="color:#047857"> · {{ $yaContesto ? 'Ya contestó: pide UNO a la vez, después de darle algo útil.' : 'Aún no contesta: en el primer mensaje no pidas datos; dale algo útil.' }}</span>
                        <ul style="margin:.3rem 0 0;padding-left:1.1rem;line-height:1.5">
                            @foreach($porPedir as $d)<li><strong>{{ $d['dato'] }}:</strong> {{ $d['como'] }}</li>@endforeach
                        </ul>
                    </div>
                    @endif
                    @unless($cadencia ?? false)
                    <form method="POST" action="{{ route('admin.form-submissions.ai-suggest', $submission) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline" style="border-color:#10b981;color:#047857;white-space:nowrap">
                            🤖 {{ !empty($submission->payload['ai_respuesta']) ? 'Regenerar' : 'Sugerir respuesta' }}
                        </button>
                    </form>
                    @endunless
                </div>
            </div>
        </div>

        @if($verificacionCompletada && !$verificacionDecidida)
        <div class="card" style="border-left:4px solid #86198f;background:#fdf4ff">
            <div class="card-body">
                <p style="font-weight:700;color:#86198f;margin:0 0 0.5rem">✅ Verificación de broker completada</p>
                <div style="font-size:0.85rem;line-height:1.8;margin-bottom:1rem;">
                    <div><strong>Nombre:</strong> {{ $verificacionBroker['name'] ?? '—' }}</div>
                    <div><strong>Empresa:</strong> {{ $verificacionBroker['company_name'] ?? 'Independiente' }}</div>
                    <div><strong>Zonas de interés:</strong> {{ !empty($verificacionBroker['interest_zones']) ? implode(', ', $verificacionBroker['interest_zones']) : '—' }}</div>
                    <div><strong>Licencia:</strong> {{ $verificacionBroker['license_number'] ?? '—' }}</div>
                    <div><strong>Teléfono:</strong> {{ $verificacionBroker['phone'] ?? '—' }}</div>
                    <div><strong>Página web:</strong> {{ $verificacionBroker['website'] ?? '—' }}</div>
                    <div><strong>Operaciones/año:</strong> {{ \App\Models\Broker::OPERATIONS_PER_YEAR_LABELS[$verificacionBroker['operations_per_year'] ?? ''] ?? 'No dijo' }}</div>
                    <div><strong>Cumpleaños:</strong> {{ !empty($verificacionBroker['birth_date']) ? \Illuminate\Support\Carbon::parse($verificacionBroker['birth_date'])->translatedFormat('d \d\e F') : 'No dijo' }}</div>
                </div>
                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                    <form method="POST" action="{{ route('admin.form-submissions.convert-broker', $submission) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary" style="background:#86198f;border-color:#86198f">Aprobar y agregar a Brokers Externos</button>
                    </form>
                    <form method="POST" action="{{ route('admin.form-submissions.reject-broker', $submission) }}" onsubmit="return confirm('¿Descartar este contacto?')">
                        @csrf
                        <button type="submit" class="btn btn-outline" style="color:var(--danger)">Rechazar</button>
                    </form>
                </div>
            </div>
        </div>
        @elseif($esPosibleBroker)
        <div class="card" style="border-left:4px solid #86198f;background:#fdf4ff">
            <div class="card-body" style="display:flex;align-items:center;gap:1rem;justify-content:space-between;flex-wrap:wrap">
                <div>
                    <p style="font-weight:700;color:#86198f;margin:0">🤝 Posible broker pidiendo colaboración</p>
                    <p style="font-size:0.82rem;color:var(--text-muted);margin:0.25rem 0 0">
                        @if($dijoAsesor && $submission->lead_tag !== 'LEAD_BROKER' && empty($submission->payload['posible_broker']))
                            En el formulario dijo que es asesor inmobiliario. Si viene a colaborar, guárdalo en Brokers Externos.
                        @elseif(!empty($submission->payload['broker_verification_sent_at']))
                            Se le envió correo de verificación el {{ \Illuminate\Support\Carbon::parse($submission->payload['broker_verification_sent_at'])->format('d/m/Y') }} — esperando respuesta. También puedes registrarlo directo si ya lo conoces.
                        @else
                            El mensaje sugiere que es un asesor, no un comprador. Guárdalo en Brokers Externos: al guardarlo le llega el cuestionario de colaboración.
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.form-submissions.convert-broker', $submission) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" style="background:#86198f;border-color:#86198f">Guardar en Brokers Externos</button>
                </form>
            </div>
        </div>
        @endif

        @if($propiedadLocal || !empty($submission->payload['eb_property_id']))
        <div class="card">
            <div class="card-header"><h3>Propiedad de interés</h3></div>
            <div class="card-body" style="display:flex;gap:1rem;align-items:center;flex-wrap:wrap">
                @if($propiedadLocal)
                    @if($propiedadLocal->photo)
                    <img src="{{ asset('storage/' . $propiedadLocal->photo) }}" alt="" style="width:88px;height:66px;object-fit:cover;border-radius:8px">
                    @endif
                    <div style="flex:1;min-width:200px">
                        <p style="font-weight:700;margin:0">{{ $propiedadLocal->title }}</p>
                        <p style="font-size:0.85rem;color:var(--text-muted);margin:0.2rem 0 0">
                            ${{ number_format((float) $propiedadLocal->price) }} {{ $propiedadLocal->currency }}
                            · {{ $propiedadLocal->colony ?: $propiedadLocal->city }}
                            · {{ ucfirst($propiedadLocal->status) }}
                        </p>
                    </div>
                    <a href="{{ route('properties.show', $propiedadLocal) }}" class="btn btn-outline">Ver propiedad</a>
                @elseif(!empty($submission->payload['eb_titulo']))
                    <div style="flex:1;min-width:200px">
                        <p style="font-weight:700;margin:0">{{ $submission->payload['eb_titulo'] }}</p>
                        <p style="font-size:0.85rem;color:var(--text-muted);margin:0.2rem 0 0">
                            @if(!empty($submission->payload['eb_operacion']))
                            <span class="badge {{ $submission->payload['eb_operacion'] === 'venta' ? 'badge-blue' : 'badge-green' }}">{{ ucfirst($submission->payload['eb_operacion']) }}</span>
                            @endif
                            {{ $submission->payload['eb_precio'] ?? '' }}
                            @if(!empty($submission->payload['eb_ubicacion'])) · {{ $submission->payload['eb_ubicacion'] }} @endif
                            <span style="color:var(--text-muted)">· solo en EasyBroker</span>
                        </p>
                    </div>
                    <a href="{{ $submission->payload['eb_url'] ?? 'https://www.easybroker.com/agent/properties?search=' . urlencode($submission->payload['eb_property_id'] ?? '') }}" target="_blank" rel="noopener" class="btn btn-outline">Ver en EasyBroker ↗</a>
                @else
                    <div style="flex:1">
                        <p style="font-weight:600;margin:0">{{ $submission->payload['eb_property_id'] }} <span style="font-weight:400;color:var(--text-muted)">(solo en EasyBroker — no está en el sitio)</span></p>
                    </div>
                    <a href="https://www.easybroker.com/agent/properties?search={{ urlencode($submission->payload['eb_property_id']) }}" target="_blank" rel="noopener" class="btn btn-outline">Buscar en EasyBroker ↗</a>
                @endif
            </div>
        </div>
        @endif

        @if($submission->form_type === 'inmuebles24')
        <div class="card">
            <div class="card-header"><h3>Aviso que consultó</h3></div>
            <div class="card-body">
                <p style="font-weight:700;margin:0">{{ $submission->payload['titulo_aviso'] ?? 'Aviso de Inmuebles24' }}</p>
                <p style="font-size:0.85rem;color:var(--text-muted);margin:0.2rem 0 0">
                    @if(!empty($submission->payload['tipo_operacion']))
                    <span class="badge {{ $submission->payload['tipo_operacion'] === 'Venta' ? 'badge-blue' : 'badge-green' }}">{{ $submission->payload['tipo_operacion'] }}</span>
                    @endif
                    {{ $submission->payload['tipo_propiedad'] ?? '' }}
                    · {{ $submission->payload['precio'] ?? 'precio no especificado' }}
                    @if(!empty($submission->payload['ubicacion'])) · {{ $submission->payload['ubicacion'] }} @endif
                </p>
                <p style="font-size:0.78rem;color:var(--text-muted);margin:0.5rem 0 0">
                    Código de aviso: {{ $submission->payload['codigo_aviso'] ?? '—' }}
                    · Código de anunciante: {{ $submission->payload['codigo_anunciante'] ?? '—' }}
                </p>
            </div>
        </div>

        @if(!empty($submission->payload['busca_tipo']) || !empty($submission->payload['busca_presupuesto']) || !empty($submission->payload['busca_zonas']))
        <div class="card">
            <div class="card-header"><h3>Lo que busca {{ $nombreCorto }}</h3></div>
            <div class="card-body">
                @if(!empty($submission->payload['busca_tipo']))
                <p style="margin:0 0 0.5rem"><strong>Tipo:</strong> {{ $submission->payload['busca_tipo'] }}</p>
                @endif
                @if($submission->budget_min || $submission->budget_max)
                <p style="margin:0 0 0.5rem"><strong>Presupuesto:</strong>
                    ${{ number_format((float) $submission->budget_min) }}
                    @if($submission->budget_max && $submission->budget_max != $submission->budget_min)
                        – ${{ number_format((float) $submission->budget_max) }}
                    @endif
                </p>
                @endif
                @if(!empty($submission->payload['busca_zonas']))
                <p style="margin:0 0 0.4rem"><strong>Zonas de interés:</strong></p>
                <div style="display:flex;gap:0.4rem;flex-wrap:wrap">
                    @foreach($submission->payload['busca_zonas'] as $zona)
                    <span class="badge badge-blue">{{ $zona }}</span>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
        @endif
        @endif

        {{-- 📋 Sus consultas (2026-12-17): la misma persona escribió varias veces → todas en su lead principal, con lo que pidió en cada una --}}
        @php $consultas = $submission->duplicate_of_id ? collect() : \App\Models\FormSubmission::where('duplicate_of_id', $submission->id)->oldest()->get(); @endphp
        @if($consultas->isNotEmpty())
        <div class="card">
            <div class="card-header"><h3>📋 Sus consultas ({{ $consultas->count() + 1 }})</h3></div>
            <div class="card-body" style="padding:.4rem 1rem .8rem;font-size:.84rem">
                <p style="margin:0 0 .5rem;color:var(--text-muted);font-size:.78rem">Es la misma persona (mismo teléfono o correo): sus consultas viven aquí y los repetidos ya no salen en la lista. Si no es la misma, ábrela y pulsa «Separar».</p>
                @foreach(collect([$submission])->concat($consultas)->sortBy('created_at') as $c)
                    <details style="border-top:1px solid var(--border);padding:.45rem 0" @if($loop->last) open @endif>
                        <summary style="cursor:pointer">
                            <strong>{{ $c->created_at->translatedFormat('d M Y · H:i') }}</strong>
                            <span style="color:var(--text-muted)">· {{ \App\Support\LeadDuplicado::canal($c) }}</span>
                            · {{ \App\Support\LeadResumen::queQuiere($c) }}
                            @if($c->id === $submission->id)<span style="font-size:.72rem;color:#047857;font-weight:600"> · primera</span>@else <a href="{{ route('admin.form-submissions.show', $c) }}" style="font-size:.72rem">ver</a>@endif
                        </summary>
                        @php $ped = \App\Support\LeadResumen::pedido($c); $men = \App\Support\LeadMovil::mensaje($c); @endphp
                        @if($men)<p style="margin:.35rem 0 .2rem;color:var(--text)">«{{ \Illuminate\Support\Str::limit($men, 400) }}»</p>@endif
                        @foreach(array_slice($ped, 0, 12) as [$k, $v])
                            <div style="display:flex;justify-content:space-between;gap:1rem;font-size:.8rem;padding:.12rem 0"><span style="color:var(--text-muted)">{{ $k }}</span><span style="text-align:right">{{ $v }}</span></div>
                        @endforeach
                    </details>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Lo que pidió: el formulario en español; lo técnico va plegado (LeadResumen::pedido/tecnico) --}}
        <div class="card">
            <div class="card-header"><h3>Lo que pidió</h3></div>
            <div class="card-body" style="padding:0">
                <div class="kv"><span>Teléfono</span><span>@if($submission->phone && $submission->phone !== 'sin teléfono'){{ $submission->phone }} @if($ladaLead = \App\Support\LeadSituacion::lada($submission->phone))<span style="color:var(--text-muted);font-size:.78rem;">· 📍 {{ $ladaLead }}</span>@endif @else<span style="color:var(--text-muted)">No dejó</span>@endif</span></div>
                <div class="kv"><span>Correo</span><span>@if(\App\Support\LeadResumen::correoReal($submission->email))<a href="mailto:{{ $submission->email }}" style="color:var(--primary)">{{ $submission->email }}</a>@else<span style="color:var(--text-muted)">No dejó</span>@endif</span></div>
                @php $faltaNombre = \App\Support\LeadSituacion::nombreReal($submission) === null; $faltaCorreo = ! \App\Support\LeadResumen::correoReal($submission->email); $faltaTel = ! \App\Support\LeadResumen::tel10($submission->phone); @endphp
                <details style="border-top:1px solid var(--border);padding:.5rem 1rem" @if($faltaNombre || $faltaCorreo || $faltaTel) open @endif>
                    <summary style="font-size:.8rem;cursor:pointer;color:var(--primary);font-weight:600">✏️ {{ $faltaNombre || $faltaCorreo || $faltaTel ? 'Completar sus datos (' . collect([$faltaNombre ? 'nombre' : null, $faltaTel ? 'WhatsApp' : null, $faltaCorreo ? 'correo' : null])->filter()->implode(', ') . ')' : 'Corregir nombre, WhatsApp o correo' }}{{ $submission->birth_date ? ' · 🎂 ' . \App\Support\Cumpleanos::texto($submission->birth_date) : ' · 🎂 cumpleaños' }}</summary>
                    <form method="POST" action="{{ route('admin.form-submissions.contacto', $submission) }}" style="display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.45rem">
                        @csrf @method('PATCH')
                        <input type="text" name="full_name" class="form-input" maxlength="150" placeholder="Nombre" value="{{ $faltaNombre ? '' : $submission->full_name }}" style="flex:1;min-width:140px;font-size:.8rem">
                        <input type="tel" name="phone" class="form-input" maxlength="20" placeholder="WhatsApp (10 dígitos)" value="{{ $faltaTel ? '' : $submission->phone }}" style="flex:1;min-width:130px;font-size:.8rem">
                        <input type="email" name="email" class="form-input" maxlength="190" placeholder="correo@ejemplo.com" value="{{ $faltaCorreo ? '' : $submission->email }}" style="flex:1;min-width:160px;font-size:.8rem">
                        <span style="display:flex;gap:.3rem;align-items:center;font-size:.78rem;color:var(--text-muted)">🎂
                            <select name="birth_day" class="form-input" style="width:auto;padding:.25rem .4rem;font-size:.8rem"><option value="">Día</option>@for($d = 1; $d <= 31; $d++)<option value="{{ $d }}" @selected($submission->birth_date?->day === $d)>{{ $d }}</option>@endfor</select>
                            <select name="birth_month" class="form-input" style="width:auto;padding:.25rem .4rem;font-size:.8rem"><option value="">Mes</option>@foreach(\App\Support\Cumpleanos::MESES as $i => $m)<option value="{{ $i + 1 }}" @selected($submission->birth_date?->month === $i + 1)>{{ $m }}</option>@endforeach</select>
                        </span>
                        <button type="submit" class="btn btn-sm btn-outline">Guardar</button>
                    </form>
                    <p style="font-size:.72rem;color:var(--text-muted);margin:.3rem 0 0">El cumpleaños (día y mes) es para mandarle una felicitación ese día. Cuando te los dé en la conversación. Pasan a su perfil al convertirlo y, si está en nutrición, con correo le llega por ahí.</p>
                </details>
                @php $analisisPredio = \App\Support\LeadResumen::analisisPredio($submission); @endphp
                @if($analisisPredio)<div style="padding:.5rem 1rem .1rem;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);border-top:1px solid var(--border)">Lo que nos dijo</div>@endif
                @foreach($resumen['pedido'] as [$k, $v])
                <div class="kv"><span>{{ $k }}</span><span>{{ $v }}</span></div>
                @endforeach
                {{-- Análisis del predio que hizo el sistema, aparte de lo que dijo (2026-12-14) --}}
                @if($analisisPredio)
                <div style="padding:.6rem 1rem .2rem;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#1E3A5F;border-top:1px solid var(--border);background:#F0F7FF">🏗 Análisis del predio (SEDUVI + catastro, lo calculó el sistema)</div>
                <div style="background:#F0F7FF;padding:.1rem 1rem .6rem;font-size:.8rem;color:#1E3A5F">
                    <ul style="margin:.2rem 0 .4rem;padding-left:1.1rem;line-height:1.5">
                        @foreach(\App\Support\AnalisisPredio::lectura($submission->payload ?? []) as $lec)<li>{{ $lec }}</li>@endforeach
                    </ul>
                </div>
                @foreach($analisisPredio as [$k, $v])
                <div class="kv" style="background:#F8FBFF"><span>{{ $k }}</span><span>{{ $v }}</span></div>
                @endforeach
                {{-- 📄 Panorama de valor de su casa (2026-12-17): rango amplio con catastro + Observatorio, para quien no da datos --}}
                @php $pano = \App\Support\PanoramaValor::datos($submission); @endphp
                <div style="padding:.6rem 1rem .7rem;border-top:1px solid var(--border);font-size:.8rem">
                    <strong>📄 Panorama de valor de su casa</strong>
                    @if($pano)
                        <span style="color:var(--text-muted)">· para ti: {{ '$' . number_format($pano['bajo']) }} – {{ '$' . number_format($pano['alto']) }} (rango amplio, {{ $pano['metodo'] === 'comparables' ? 'con comparables' : 'con la zona' }}; el cliente lo ve solo en su página)</span>
                        <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.35rem">
                            <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ json_encode(\App\Support\PanoramaValor::mensaje($submission)) }});this.textContent='✓ Mensaje copiado'">Copiar mensaje con la liga</button>
                            <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ json_encode(\App\Support\PanoramaValor::url($submission)) }});this.textContent='✓ Liga copiada'">Copiar solo la liga</button>
                        </div>
                        <div style="color:var(--text-muted);font-size:.74rem;margin-top:.25rem">Para quien no quiere dar datos: le das un panorama y el gancho para pedirle fotos y metros. Cuando lo abra, lo verás en su historial.</div>
                    @else
                        <span style="color:var(--text-muted)">· {{ \App\Support\PanoramaValor::motivoSin($submission) }}</span>
                    @endif
                </div>
                @endif
                <details style="border-top:1px solid var(--border)">
                    <summary style="padding:.6rem 1.2rem;font-size:.78rem;color:var(--text-muted);cursor:pointer">Detalles técnicos</summary>
                    @foreach($resumen['tecnico'] as $k => $v)
                    <div class="kv"><span>{{ $k }}</span><span style="font-size:.78rem;color:var(--text-muted)">{{ $v }}</span></div>
                    @endforeach
                </details>
            </div>
        </div>

        {{-- Historial: llegada, intentos, notas, visitas y mensajes (LeadResumen::timeline) --}}
        @php $tl = $resumen['timeline']; $tlGrupos = $tl->countBy('grupo'); @endphp
        <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap">
                <h3>Historial</h3>
                @if($tlGrupos->count() > 1)
                <div class="tl-filtros">
                    <button type="button" class="tl-filtro active" data-g="todo">Todo {{ $tl->count() }}</button>
                    @foreach(['contacto' => 'Contacto', 'visitas' => 'Visitas', 'automatico' => 'Automáticos'] as $g => $l)
                        @if($tlGrupos->get($g))<button type="button" class="tl-filtro" data-g="{{ $g }}">{{ $l }} {{ $tlGrupos->get($g) }}</button>@endif
                    @endforeach
                </div>
                @endif
            </div>
            <div class="card-body" style="padding:0">
                @foreach($tl as $it)
                <div class="tl-item" data-g="{{ $it['grupo'] }}">
                    <span class="tl-dot" style="background:{{ $it['color'] }}"></span>
                    <div style="flex:1;min-width:0">
                        <div style="font-size:.7rem;font-weight:600;text-transform:uppercase;letter-spacing:.4px;color:{{ $it['color'] }}">{{ $it['tipo'] }} · <span title="{{ $it['fecha']?->diffForHumans() }}">{{ $it['fecha']?->translatedFormat('d M Y · H:i') }}</span></div>
                        <div style="font-size:.86rem;font-weight:600">{{ $it['titulo'] }}@if($it['badge']) <span class="badge" style="font-size:.68rem">{{ $it['badge'] }}</span>@endif</div>
                        @if($it['detalle'])<div style="font-size:.8rem;color:var(--text-muted);white-space:pre-line">{{ $it['detalle'] }}</div>@endif
                        @if($it['autor'])<div style="font-size:.7rem;color:var(--text-muted)">Por {{ $it['autor'] }}</div>@endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Notas con fecha y autor: van al Historial y al texto que lee la IA (LeadSeguimiento::nota) --}}
        <div class="card">
            <div class="card-header"><h3>Notas</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.form-submissions.nota', $submission) }}">
                    @csrf
                    <textarea name="nota" class="form-textarea" rows="3" required maxlength="2000" placeholder="Qué platicaron, qué pidió, qué sigue…"></textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:0.6rem">Agregar nota</button>
                    <span style="font-size:.74rem;color:var(--text-muted);margin-left:.5rem">Queda en el Historial con fecha y tu nombre. La IA la toma en cuenta al sugerir la respuesta.</span>
                </form>
                <details style="margin-top:1rem;border-top:1px solid var(--border);padding-top:.6rem">
                    <summary style="font-size:.78rem;color:var(--text-muted);cursor:pointer">Texto completo que lee la IA (editar)</summary>
                    <form method="POST" action="{{ route('admin.form-submissions.notes', $submission) }}" style="margin-top:.6rem">
                        @csrf @method('PATCH')
                        <textarea name="notes" class="form-textarea" rows="5">{{ $submission->notes }}</textarea>
                        <button type="submit" class="btn btn-outline btn-sm" style="margin-top:0.5rem">Guardar texto</button>
                    </form>
                </details>
            </div>
        </div>
    </div>

    {{-- Sidebar (en móvil sube al inicio: .lead-actions con order:-1) --}}
    <div class="lead-actions">
        {{-- Contactar y registrar el intento (LeadSeguimiento). El botón de WhatsApp ya cuenta como
             intento al abrirse; los demás botones son para lo que pasa fuera del CRM. --}}
        @php $abierto = ! in_array($submission->status, ['lost', 'won'], true); $sug = $resumen['sugerencia']; @endphp
        <div class="card" style="margin-bottom:1rem">
            <div class="card-header"><h3>Contactar</h3></div>
            <div class="card-body">
                @if($submission->phone && $submission->phone !== 'sin teléfono')
                {{-- Mensaje editable antes de mandarlo (2026-12-27, docs/funcionalidades/estilo-respuestas.md): lo que guardes lo
                     mandan todos los botones de WhatsApp de este toque, y la IA aprende tu estilo de cada corrección. --}}
                @php $editadoWa = \App\Support\LeadWhatsAppMessage::editado($submission); @endphp
                <form method="POST" action="{{ route('admin.form-submissions.whatsapp-editado', $submission) }}" target="_blank">
                    @csrf
                    <label style="display:block;font-size:.74rem;color:var(--text-muted);margin-bottom:.25rem">
                        <strong>{{ \App\Support\LeadWhatsAppMessage::etiquetaToque($submission) }}</strong> · edítalo a tu gusto antes de mandarlo
                        @if($editadoWa)<span style="color:#047857;font-weight:600"> · ✏️ tu versión</span>@endif
                    </label>
                    <textarea name="texto" rows="7" maxlength="3000" class="form-textarea" style="width:100%;font-size:.82rem;line-height:1.5;background:#f0fdf4;border-color:#bbf7d0">{{ \App\Support\LeadWhatsAppMessage::build($submission) }}</textarea>
                    <button type="submit" name="accion" value="whatsapp" class="btn btn-primary" style="width:100%;justify-content:center;background:#25D366;border-color:#25D366;margin-top:.4rem">
                        💬 Responder por WhatsApp
                    </button>
                    <button type="submit" name="accion" value="guardar" formtarget="_self" class="btn btn-outline btn-sm" style="width:100%;justify-content:center;margin-top:.35rem">
                        💾 Guardar cambios sin mandar
                    </button>
                </form>
                <p style="font-size:0.72rem;color:var(--text-muted);margin:0.4rem 0 0;line-height:1.4">Al abrir WhatsApp queda registrado como intento y se programa el siguiente seguimiento. La IA aprende de tus cambios: <a href="{{ route('admin.estilo-respuestas') }}" style="color:var(--primary)">🧠 lo que ya aprendió de ti</a>.</p>
                @endif

                @if($submission->email && !empty($submission->payload['ai_respuesta'] ?? null))
                <form method="POST" action="{{ route('admin.form-submissions.send-email', $submission) }}" style="margin-top:0.6rem"
                      onsubmit="return confirm('¿Enviar la respuesta sugerida por correo a {{ $submission->email }}?')">
                    @csrf
                    <button type="submit" class="btn btn-outline" style="width:100%;justify-content:center;border-color:#1d4ed8;color:#1d4ed8">
                        ✉️ Enviar la respuesta por correo
                    </button>
                </form>
                @endif

                {{-- Sin WhatsApp (2026-12-14): llámale o mándale SMS; contestó / no contestó / número equivocado abajo --}}
                @if(\App\Support\SinWhatsApp::pendiente($submission))
                <div style="margin-top:.75rem;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:.6rem .7rem;font-size:.8rem;color:#9a3412">
                    <strong>🚫 Este número no tiene WhatsApp.</strong> Está en la bandeja «📞 Por llamar». Llámale; si no contesta, mándale un SMS.
                    <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-top:.45rem">
                        @if($t10 = \App\Support\LeadResumen::tel10($submission->phone))<a href="tel:+52{{ $t10 }}" class="btn btn-sm" style="background:#1E3A5F;color:#fff">📞 Llamar</a>@endif
                        @if($sms = \App\Support\SinWhatsApp::sms($submission, auth()->user()))<a href="{{ $sms }}" class="btn btn-sm btn-outline">📩 SMS</a>@endif
                        <form method="POST" action="{{ route('admin.form-submissions.tiene-whatsapp', $submission) }}">@csrf<button class="btn btn-sm btn-outline" type="submit">Sí tiene WhatsApp</button></form>
                    </div>
                </div>
                @endif

                @if($abierto)
                <form method="POST" action="{{ route('admin.form-submissions.intento', $submission) }}" style="margin-top:.85rem;padding-top:.85rem;border-top:1px solid var(--border)">
                    @csrf
                    <div style="font-size:.75rem;font-weight:700;color:var(--text-muted);margin-bottom:.4rem">¿Qué pasó? Regístralo</div>
                    <input type="text" name="nota" class="form-input" placeholder="Nota (opcional)" maxlength="500" style="margin-bottom:.45rem;font-size:.8rem">
                    <div class="int-btns">
                        <button type="submit" name="resultado" value="llamada_sin_respuesta" class="btn btn-outline">📵 Llamé, no contestó</button>
                        <button type="submit" name="resultado" value="whatsapp_enviado" class="btn btn-outline" title="Solo si le escribiste fuera del CRM: el botón verde ya lo registra solo">💬 Le escribí desde mi celular</button>
                        <button type="submit" name="resultado" value="contesto" class="btn btn-outline" style="border-color:#86efac;color:#15803d">✅ Contestó</button>
                        <button type="submit" name="resultado" value="sin_whatsapp" class="btn btn-outline" title="Su número no aparece en WhatsApp: pasa a la bandeja «Por llamar»">🚫 No tiene WhatsApp</button>
                        <button type="submit" name="resultado" value="numero_equivocado" class="btn btn-outline" style="color:#b91c1c;grid-column:1 / -1" onclick="return confirm('¿Cerrar el lead como «Número equivocado»?')">☎️ Número equivocado</button>
                    </div>
                    <div style="font-size:.72rem;color:var(--text-muted);margin-top:.4rem">Si le escribiste con el botón verde, ya quedó registrado. Si no contesta, no hay que marcar nada: cada mensaje cuenta como intento sin respuesta y el siguiente toque te sale en «Seguimiento hoy».</div>
                </form>
                {{-- «No le interesa» en dos: no le gustó ESTE inmueble (sigue buscando) / ya no busca (2026-12-16) --}}
                <div style="margin-top:.45rem">@include('admin.form-submissions._rechazo', ['lead' => $submission])</div>

                {{-- Fuera de Benito Juárez: desde 2026-12-14 se atiende igual; cerrar/referir solo si de plano no interesa (docs/funcionalidades/leads-fuera-de-zona.md) --}}
                @if($submission->zona === 'fuera')
                <div style="margin-top:.75rem;background:#F0F7FF;border:1px solid #93C5FD;border-radius:8px;padding:.6rem .7rem;font-size:.78rem;color:#1E3A5F">
                    <strong>Es de fuera de Benito Juárez: atiéndelo igual.</strong> Para un predio, pide la boleta predial (la consulta de SEDUVI todavía es solo de BJ).
                    <details style="margin-top:.35rem"><summary style="cursor:pointer;color:#64748b">Si no lo vas a atender</summary>
                    <form method="POST" action="{{ route('admin.form-submissions.status', $submission) }}" style="margin-top:.45rem;display:flex;flex-direction:column;gap:.35rem">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="lost">
                        <input type="text" name="nota" class="form-input" maxlength="500" placeholder="¿A quién lo refieres? (opcional)" style="font-size:.78rem">
                        <div style="display:flex;gap:.35rem">
                            <button type="submit" name="lost_reason" value="referido" class="btn btn-sm btn-outline" style="flex:1">Referir a un colega</button>
                            <button type="submit" name="lost_reason" value="fuera_de_zona" class="btn btn-sm btn-outline" style="flex:1;color:#b91c1c">Cerrar: fuera de zona</button>
                        </div>
                    </form>
                    </details>
                </div>
                @endif

                @if($sug)
                <div style="margin-top:.75rem;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.6rem .7rem;font-size:.78rem;color:#92400e">
                    {{ $sug[0] }}
                    @if($sug[1] === 'nutrir')
                    <div style="display:flex;gap:.35rem;margin-top:.4rem;flex-wrap:wrap">
                        <form method="POST" action="{{ route('admin.form-submissions.nutricion', $submission) }}">@csrf<button type="submit" class="btn btn-sm btn-outline" style="color:#15803d;border-color:#86efac">🌱 Mandar a nutrición</button></form>
                        <form method="POST" action="{{ route('admin.form-submissions.status', $submission) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="lost"><input type="hidden" name="lost_reason" value="no_responde"><button type="submit" class="btn btn-sm btn-outline" style="color:#b91c1c">Cerrar: no responde</button></form>
                    </div>
                    @endif
                    @if($sug[1] === 'cerrar')
                    <form method="POST" action="{{ route('admin.form-submissions.status', $submission) }}" style="margin-top:.4rem">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="lost"><input type="hidden" name="lost_reason" value="no_responde">
                        <button type="submit" class="btn btn-sm btn-outline" style="color:#b91c1c">Cerrar: no responde</button>
                    </form>
                    @endif
                </div>
                @endif

                @if(\App\Support\LeadNutricion::activa($submission))
                <div style="margin-top:.75rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.6rem .7rem;font-size:.78rem;color:#166534">
                    <strong>🌱 En nutrición</strong> desde {{ $submission->nutricion_desde->format('d/m/Y') }} · {{ (int) $submission->nutricion_toques }} de {{ \App\Support\LeadNutricion::MAX_TOQUES }} envíos · próximo {{ $submission->nutricion_proximo?->format('d/m') }}
                    <div style="color:#15803d;margin-top:.2rem">{{ \App\Support\LeadResumen::correoReal($submission->email) ? 'Le llega por correo (con baja en un clic).' : 'Sin correo: ese día te dejo una tarea con el WhatsApp listo.' }} Si contesta, sale sola.</div>
                    <form method="POST" action="{{ route('admin.form-submissions.nutricion', $submission) }}" style="margin-top:.35rem">@csrf<input type="hidden" name="accion" value="salir"><button type="submit" class="btn btn-sm btn-outline">Sacar de nutrición</button></form>
                </div>
                @endif

                {{-- La fecha del siguiente toque de la cadencia; para «háblame en enero» usa 📅 Recordatorios (con motivo) --}}
                <details style="margin-top:.75rem">
                    <summary style="cursor:pointer;font-size:.76rem;color:var(--text-muted)">Siguiente toque automático: {{ $submission->next_follow_up_at ? $submission->next_follow_up_at->locale('es')->isoFormat('ddd D MMM') : 'ninguno' }} · cambiar</summary>
                    <form method="POST" action="{{ route('admin.form-submissions.seguimiento', $submission) }}" style="margin-top:.4rem;display:flex;gap:.4rem;align-items:flex-end">
                        @csrf @method('PATCH')
                        <input type="date" name="next_follow_up_at" class="form-input" min="{{ now()->toDateString() }}" value="{{ $submission->next_follow_up_at?->toDateString() }}" style="font-size:.8rem;flex:1">
                        <button type="submit" class="btn btn-sm btn-outline">Guardar</button>
                    </form>
                </details>
                @endif

                @if(\App\Support\LeadNutricion::puede($submission) && ! ($sug && $sug[1] === 'nutrir'))
                <form method="POST" action="{{ route('admin.form-submissions.nutricion', $submission) }}" style="margin-top:.6rem">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline" style="width:100%;justify-content:center;color:#15803d;border-color:#86efac" title="Para quien dijo «todavía no» o dejó de contestar">🌱 Mandar a nutrición</button>
                </form>
                @endif
            </div>
        </div>

        {{-- 📅 Recordatorios: misma tarjeta que en la ficha del cliente (docs/funcionalidades/recordatorios.md) --}}
        {{-- 💬 Grupo de WhatsApp: folio del caso y estado del ícono (docs/funcionalidades/grupos-whatsapp.md) --}}
        @include('partials._ya_lo_conociamos', ['telefono' => $submission->phone, 'email' => $submission->email])
        @include('partials._grupo_whatsapp', ['para' => $submission])
        @include('partials._llamadas', ['para' => $submission])
        @include('partials._recordatorio', ['para' => $submission])

        {{-- Visitas: agendar manualmente (sin auto-agendado público, decisión 2026-09-21),
             confirmación, y calificación de la visita — el lead no necesita convertirse a
             Client para pasar por este flujo. Movido al sidebar 2026-10-02 (antes era el primer
             bloque del área central): es la acción más frecuente sobre un lead nuevo, y aquí
             queda junto al resto de acciones rápidas (convertir, WhatsApp, estado). --}}
        <div class="card" style="margin-bottom:1rem">
            <div class="card-header"><h3>Visitas</h3></div>
            <div class="card-body">
                @forelse($visits as $visit)
                <div style="padding:0.9rem 0;{{ !$loop->last ? 'border-bottom:1px solid var(--border);' : '' }}">
                    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;align-items:flex-start">
                        <div>
                            @if($visit->scheduled_at)
                            <p style="margin:0;font-size:0.85rem;font-weight:600">📅 {{ $visit->scheduled_at->format('d/m/Y · H:i') }} h</p>
                            @endif
                            @if($visit->property)
                            <p style="margin:0.2rem 0 0;font-size:0.82rem;color:var(--text-muted)">🏠 {{ $visit->property->address }}{{ $visit->property->colony ? ', '.$visit->property->colony : '' }}</p>
                            @endif
                        </div>
                        @if($visit->confirmed_at)
                        <span class="badge" style="background:#d1fae5;color:#065f46">✓ Confirmada · {{ $visit->confirmed_at->format('d/m H:i') }}</span>
                        @elseif($visit->reschedule_requested_at)
                        <span class="badge" style="background:#fef3c7;color:#92400e">↩ Pidió reagendar</span>
                        @elseif($visit->scheduled_at?->isFuture())
                        <span class="badge" style="background:#eff6ff;color:#1d4ed8">⏳ Pendiente de confirmar</span>
                        @endif
                    </div>

                    @if($visit->reschedule_message)
                    <p style="margin:0.5rem 0 0;font-size:0.82rem;color:var(--text-muted);background:#fffbeb;padding:0.5rem 0.7rem;border-radius:6px;border-left:3px solid #f59e0b">"{{ $visit->reschedule_message }}"</p>
                    @endif

                    @include('admin.visitas._acciones', ['visit' => $visit])

                    <div style="display:flex;gap:0.4rem;flex-wrap:wrap;margin-top:0.6rem">
                        {{-- Paso 1: confirmación --}}
                        @if(!$visit->confirmed_at && ! $visit->completed_at && $visit->scheduled_at?->isFuture())
                            <form method="POST" action="{{ route('admin.form-submissions.visit.send-confirmation', [$submission, $visit]) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline" style="font-size:0.78rem">
                                    {{ $visit->reminder_sent_at ? '↩ Reenviar confirmación' : '📤 Enviar confirmación' }}
                                </button>
                            </form>
                        @endif

                        {{-- Paso 2: opinión — visible cuando ya confirmó o ya pasó la fecha,
                             igual que en clients/show (fix 2026-07-03, misma razón aplica aquí). --}}
                        @if($visit->confirmed_at || $visit->scheduled_at?->isPast())
                            @if($visit->feedback_submitted_at)
                                @php
                                    $reactionMeta = match($visit->visitor_reaction) {
                                        'liked' => ['👍 Le gustó', '#d1fae5', '#065f46'],
                                        'neutral' => ['🤔 Tiene dudas', '#fef3c7', '#92400e'],
                                        'disliked' => ['❌ No cumplió', '#fee2e2', '#991b1b'],
                                        default => null,
                                    };
                                    $priceMeta = match($visit->price_perception) {
                                        'fair' => ['✅ Precio justo', '#d1fae5', '#065f46'],
                                        'negotiable' => ['💬 Negociable', '#fef3c7', '#92400e'],
                                        'high' => ['💸 Precio alto', '#fee2e2', '#991b1b'],
                                        default => null,
                                    };
                                @endphp
                                @if($reactionMeta)
                                <span class="badge" style="background:{{ $reactionMeta[1] }};color:{{ $reactionMeta[2] }}">{{ $reactionMeta[0] }}</span>
                                @endif
                                @if($priceMeta)
                                <span class="badge" style="background:{{ $priceMeta[1] }};color:{{ $priceMeta[2] }}">{{ $priceMeta[0] }}</span>
                                @endif
                                @if($visit->advisor_rating)
                                <span class="badge" style="background:#fefce8;color:#92400e" title="Calificación del asesor">{{ str_repeat('★', $visit->advisor_rating) }}{{ str_repeat('☆', 5 - $visit->advisor_rating) }}</span>
                                @endif
                                @if($visit->visitor_comment)
                                <p style="width:100%;margin:0.4rem 0 0;font-size:0.82rem;color:var(--text-muted);font-style:italic">"{{ $visit->visitor_comment }}"</p>
                                @endif
                            @else
                                <form method="POST" action="{{ route('admin.form-submissions.visit.send-feedback', [$submission, $visit]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline" style="font-size:0.78rem;border-color:#ddd6fe;color:#7c3aed" @disabled(! $submission->email) title="{{ $submission->email ? 'Por correo' : 'Sin correo: usa WhatsApp' }}">✉️ Pedir opinión</button>
                                </form>
                                {{-- 2026-12-03: también por WhatsApp (muchos leads no dejan correo) --}}
                                @if($waOp = $visit->whatsappFeedbackUrl())
                                <a href="{{ $waOp }}" target="_blank" rel="noopener" class="btn btn-outline" style="font-size:0.78rem;border-color:#bbf7d0;color:#166534">💬 Pedir opinión por WhatsApp</a>
                                @endif
                                @if($visit->feedback_requested_at)<span style="font-size:.72rem;color:var(--text-muted);">Pedida el {{ $visit->feedback_requested_at->format('d/m H:i') }}</span>@endif
                            @endif
                        @endif
                    </div>
                </div>
                @empty
                <p style="color:var(--text-muted);font-size:0.85rem;margin:0 0 1rem">Aún no se ha agendado ninguna visita.</p>
                @endforelse

                {{-- Agendar visita nueva — abierta por default cuando todavía no hay ninguna,
                     para que agendar sea un clic menos en el caso más común (lead nuevo). --}}
                <details {{ $visits->isEmpty() ? 'open' : '' }} style="{{ $visits->isNotEmpty() ? 'margin-top:0.75rem;padding-top:0.75rem;border-top:1px solid var(--border)' : '' }}">
                    <summary style="cursor:pointer;font-size:0.85rem;font-weight:600;color:var(--primary)">+ Agendar visita</summary>
                    <form method="POST" action="{{ route('admin.form-submissions.schedule-visit', $submission) }}" style="margin-top:0.75rem">
                        @csrf
                        <div class="form-group">
                            <label class="form-label">Inmueble a visitar</label>
                            <select name="property_id" class="form-select">
                                <option value="">— Sin inmueble específico —</option>
                                @foreach($properties as $prop)
                                <option value="{{ $prop->id }}" {{ ($propiedadLocal && $propiedadLocal->id === $prop->id) ? 'selected' : '' }}>
                                    {{ $prop->address }}{{ $prop->colony ? ' — '.$prop->colony : '' }}
                                </option>
                                @endforeach
                            </select>
                            @if($propiedadLocal)
                            <p style="font-size:0.72rem;color:var(--text-muted);margin:0.3rem 0 0">Preseleccionado — es el inmueble por el que llegó. Puedes cambiarlo si la visita es de otro.</p>
                            @endif
                        </div>
                        {{-- Una sola columna: el sidebar es angosto, dos columnas aprieta demasiado los selects. --}}
                        <div class="form-group">
                            <label class="form-label">Fecha</label>
                            <input type="date" name="scheduled_at_date" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hora</label>
                            <input type="time" name="scheduled_at_time" class="form-input" value="10:00" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Duración</label>
                            <select name="duracion" class="form-select">
                                <option value="30">30 min</option>
                                <option value="60">1 hora</option>
                                <option value="90">1:30 h</option>
                                <option value="120">2 horas</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Asesor que acompaña</label>
                            <select name="asesor_id" class="form-select">
                                <option value="">— Sin asesor —</option>
                                @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ $u->id === auth()->id() ? 'selected' : '' }}>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="display:flex;align-items:center;gap:0.5rem;margin:0.5rem 0 0.75rem">
                            <input type="checkbox" name="send_confirmation_email" id="send_confirmation_email" value="1" checked>
                            <label for="send_confirmation_email" style="font-size:0.82rem">Enviar correo de confirmación al lead</label>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Agendar visita</button>
                    </form>
                </details>
            </div>
        </div>

        {{-- Enviar checklist de requisitos (inquilino) — solo informativo,
             NO convierte a cliente ni crea acceso al portal. Eso queda para
             "Convertir a cliente" cuando decidas avanzar con este prospecto.
             Mismo criterio de "es inquilino" que usa convertToClient()
             (interest_types del formulario del sitio, o client_type directo
             — los leads de EasyBroker/clasificados por IA no traen
             interest_types, solo client_type='renter'). --}}
        @if((\App\Models\Client::deriveClientType($submission->interest_types ?? []) ?? $submission->client_type) === 'renter')
        <div style="display:flex;gap:0.4rem;margin-bottom:0.4rem;">
            <form method="POST" action="{{ route('admin.form-submissions.send-tenant-checklist', $submission) }}" style="flex:1;">
                @csrf
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;background:#7c3aed;border-color:#7c3aed">
                    ✉️ Checklist por correo
                </button>
            </form>
            @if($waChecklistUrl = \App\Support\TenantDocumentChecklist::whatsappUrl($submission->phone, $submission->full_name))
            <a href="{{ $waChecklistUrl }}" target="_blank" rel="noopener" class="btn btn-outline" style="flex:1;justify-content:center;border-color:#25D366;color:#128C4A;">
                💬 Por WhatsApp
            </a>
            @endif
        </div>
        <p style="font-size:0.72rem;color:var(--text-muted);margin:0 0 1rem;line-height:1.4;">Solo informa qué documentos se piden — no lo convierte a cliente ni abre su portal. Eso es "Convertir a cliente", cuando decidas avanzar con él.</p>
        @endif

        {{-- Inquilino que quiere formalizar o apartar → nace el trato (TratoRentaService). Convierte a
             cliente si aún no lo es y abre el formulario del trato con el inquilino ya puesto. --}}
        @if(in_array($submission->form_type, ['arrendatario'], true) || in_array('renta_inquilino', $submission->interest_types ?? [], true) || $submission->client_type === 'renter')
        <form method="POST" action="{{ route('admin.form-submissions.convert-client', $submission) }}" style="margin-bottom:.5rem">
            @csrf
            <input type="hidden" name="iniciar_trato" value="1">
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;background:#7c3aed;border-color:#7c3aed">✍️ Quiere apartar: iniciar trato</button>
        </form>
        <p style="font-size:0.72rem;color:var(--text-muted);margin:0 0 1rem;line-height:1.4">Lo convierte a cliente (si aún no lo es) y abre el trato con él como inquilino: apartado, investigación, póliza y contrato.</p>
        @endif

        {{-- Cartera con permiso (docs/funcionalidades/cartera-con-permiso.md) --}}
        @php
            $invCartera = \App\Models\CarteraInvitacion::where('form_submission_id', $submission->id)->latest()->first();
            $esDueno = in_array($submission->form_type, ['vendedor', 'vendedor_predio', 'propietario_renta', 'b2b'], true) || $submission->client_type === 'owner';
        @endphp
        @if(! $esDueno)
        <div class="card" style="margin-bottom:1rem">
            <div class="card-body" style="padding:.85rem 1rem">
                <div style="font-size:.82rem;font-weight:700;margin-bottom:.25rem">¿Le avisamos de opciones parecidas?</div>
                @if($invCartera?->confirmed_at)
                    <p style="font-size:.78rem;color:#065f46;margin:0">✅ En tu cartera desde el {{ $invCartera->confirmed_at->format('d/m/Y') }}
                        @if(!empty($invCartera->data['hasta'])) · hasta {{ \App\Services\InteresadosService::dinero($invCartera->data['hasta']) }}@endif
                        @if(!empty($invCartera->data['recamaras'])) · {{ $invCartera->data['recamaras'] }}+ rec.@endif
                    </p>
                @elseif($invCartera?->declined_at)
                    <p style="font-size:.78rem;color:var(--text-muted);margin:0">Dijo que no el {{ $invCartera->declined_at->format('d/m/Y') }}.</p>
                @else
                    @if($invCartera)<p style="font-size:.72rem;color:var(--text-muted);margin:0 0 .4rem">Invitado el {{ $invCartera->created_at->format('d/m/Y') }}{{ $invCartera->email_status === 'detenido' ? ' (correo detenido: modo prueba)' : '' }}; aún no responde.</p>@endif
                    <div style="display:flex;gap:.4rem">
                        @if(\App\Models\ContactConsent::telefono($submission->phone))
                        <form method="POST" action="{{ route('admin.form-submissions.cartera', $submission) }}" target="_blank" style="flex:1">
                            @csrf <input type="hidden" name="canal" value="whatsapp">
                            <button class="btn btn-sm" style="width:100%;justify-content:center;background:#25d366;color:#fff">Invitar por WhatsApp</button>
                        </form>
                        @endif
                        @if(\App\Models\ContactConsent::correo($submission->email))
                        <form method="POST" action="{{ route('admin.form-submissions.cartera', $submission) }}" style="flex:1">
                            @csrf <input type="hidden" name="canal" value="email">
                            <button class="btn btn-sm btn-outline" style="width:100%;justify-content:center">Por correo</button>
                        </form>
                        @endif
                    </div>
                    <p style="font-size:.7rem;color:var(--text-muted);margin:.4rem 0 0;line-height:1.35">Le pregunta qué busca (rango, recámaras, colonias) y por dónde avisarle. A los leads ya contactados con correo les llega solo al día siguiente.</p>
                @endif
            </div>
        </div>
        @endif

        {{-- Convertir a cliente --}}
        @if(!$submission->client_id)
        <form method="POST" action="{{ route('admin.form-submissions.convert-client', $submission) }}" style="margin-bottom:1rem"
              onsubmit="return confirm('¿Convertir a «{{ $submission->full_name }}» en cliente?')">
            @csrf
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;background:#1d4ed8;border-color:#1d4ed8">
                ✦ Convertir a cliente
            </button>
        </form>
        @else
        <div style="background:#d1fae5;border:1px solid #a7f3d0;border-radius:var(--radius);padding:0.75rem 1rem;margin-bottom:1rem;display:flex;align-items:center;gap:0.5rem">
            <svg style="width:16px;height:16px;color:#059669;flex-shrink:0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <span style="font-size:0.82rem;font-weight:600;color:#065f46">Ya es cliente — <a href="{{ route('clients.show', $submission->client_id) }}" style="color:#065f46;text-decoration:underline">ver su ficha</a></span>
        </div>
        @endif

        <div class="card">
            <div class="card-header"><h3>Estado del lead</h3></div>
            <div class="card-body">
                {{-- Responsable y temperatura (Fase 4): el responsable pasa al cliente al convertir --}}
                <form method="POST" action="{{ route('admin.form-submissions.asignar', $submission) }}" style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin-bottom:.75rem">
                    @csrf @method('PATCH')
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Responsable</label>
                        <select name="assigned_to" class="form-select" onchange="this.form.submit()">
                            <option value="">Sin asignar</option>
                            @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ (int) $submission->assigned_to === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Temperatura</label>
                        <select name="lead_temperature" class="form-select" onchange="this.form.submit()">
                            @foreach(\App\Support\LeadSeguimiento::TEMPERATURAS as $v => $l)
                            <option value="{{ $v }}" {{ $submission->lead_temperature === $v ? 'selected' : '' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.form-submissions.status', $submission) }}">
                    @csrf @method('PATCH')
                    <div class="form-group">
                        <label class="form-label">Estado actual</label>
                        <select name="status" class="form-select" onchange="document.getElementById('motivoPerdido').style.display = this.value === 'lost' ? 'block' : 'none'; if (this.value !== 'lost') this.form.submit();">
                            @foreach(['new'=>'Nuevo','contacted'=>'Contactado','qualified'=>'Calificado','won'=>'Ganado','lost'=>'Perdido'] as $v=>$l)
                            <option value="{{ $v }}" {{ $submission->status === $v ? 'selected':'' }}>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="motivoPerdido" style="display:none">
                        <label class="form-label">Motivo</label>
                        <select name="lost_reason" class="form-select" style="margin-bottom:.5rem">
                            @foreach(\Illuminate\Support\Arr::except(\App\Support\LeadSeguimiento::MOTIVOS_PERDIDO, ['repetido']) as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline" style="color:#b91c1c;width:100%;justify-content:center">Cerrar como perdido</button>
                    </div>
                </form>

                <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border)">
                    @foreach([
                        ['Registrado',$submission->created_at->format('d/m/Y H:i')],
                        ['Primer contacto',$submission->contacted_at?->format('d/m/Y H:i') ?? '—'],
                        ['Contestó',$submission->responded_at?->format('d/m/Y H:i') ?? '—'],
                    ] as [$label,$value])
                    <div style="display:flex;justify-content:space-between;font-size:0.8rem;padding:0.35rem 0">
                        <span style="color:var(--text-muted)">{{ $label }}</span>
                        <span style="font-weight:500">{{ $value }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Eliminar vive aquí (y en la selección múltiple de la lista), no en cada fila: era muy fácil apretarlo por error --}}
                <form method="POST" action="{{ route('admin.form-submissions.destroy', $submission) }}" style="margin-top:.75rem"
                      onsubmit="return confirm('¿Eliminar este lead? No se puede deshacer. Si solo no sirve, mejor ciérralo como Perdido con su motivo.')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline" style="width:100%;justify-content:center;color:var(--danger);border-color:rgba(239,68,68,.35)">Eliminar lead</button>
                </form>

                @if(!$esPosibleBroker)
                <form method="POST" action="{{ route('admin.form-submissions.convert-broker', $submission) }}" style="margin-top:0.5rem">
                    @csrf
                    <button type="submit" class="btn btn-outline" style="width:100%;justify-content:center;font-size:0.8rem"
                            onclick="return confirm('¿Registrar a {{ $submission->full_name }} como broker externo (red de colaboración)?')">
                        🤝 Es un broker — guardar en red de colaboración
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
document.querySelectorAll('.tl-filtro').forEach(function (b) {
    b.addEventListener('click', function () {
        var g = b.dataset.g;
        document.querySelectorAll('.tl-filtro').forEach(function (x) { x.classList.toggle('active', x === b); });
        document.querySelectorAll('.tl-item').forEach(function (it) { it.style.display = (g === 'todo' || it.dataset.g === g) ? '' : 'none'; });
    });
});
</script>
@endsection
