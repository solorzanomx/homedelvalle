@extends('movil._layout')
@section('titulo', $lead->full_name ? \App\Support\SeguimientoMovil::nombre($lead->full_name) : 'Lead')
@section('atras', route('movil.hoy'))
@section('contenido')
    @if($preguntar)
        <div class="pregunta">
            <h2>¿Qué pasó?</h2>
            @foreach(['contesto' => '😊 Me contestó', 'no_contesto' => '🔁 No contestó'] as $k => $txt)
                <form method="POST" action="{{ route('movil.lead.resultado', $lead) }}">@csrf<input type="hidden" name="resultado" value="{{ $k }}"><button class="btn blanco" type="submit">{{ $txt }}</button></form>
            @endforeach
            <a class="btn azul" href="{{ route('movil.agendar', ['lead', $lead->id]) }}">📅 Quiere ver un inmueble</a>
            @unless($lead->sin_whatsapp_at)
            <form method="POST" action="{{ route('movil.lead.resultado', $lead) }}">@csrf<input type="hidden" name="resultado" value="sin_whatsapp"><button class="btn blanco" type="submit">🚫 No tiene WhatsApp</button></form>
            @else
            <form method="POST" action="{{ route('movil.lead.resultado', $lead) }}">@csrf<input type="hidden" name="resultado" value="numero_equivocado"><button class="btn rojo" type="submit">☎️ Número falso o equivocado</button></form>
            @endunless
            <form method="POST" action="{{ route('movil.lead.resultado', $lead) }}">@csrf<input type="hidden" name="resultado" value="no_interesa"><button class="btn rojo" type="submit">✋ Ya no le interesa</button></form>
        </div>
    @endif

    <div class="caja">
        <div style="font-size:17px;font-weight:700;">{{ \App\Support\LeadResumen::queQuiere($lead) }}</div>
        <div style="color:#7c3aed;font-size:15px;margin-top:2px;">{{ $deDonde }}</div>
        @if($tp = ($lead->payload ?? [])['tambien_por'] ?? null)<div style="color:#b91c1c;font-size:15px;font-weight:700;margin-top:2px;">🔥 Volvió a escribir: también por {{ collect($tp)->pluck('canal')->implode(', ') }}</div>@endif
        @if($lead->duplicate_of_id)<div style="margin-top:4px;"><a href="{{ route('movil.lead', $lead->duplicate_of_id) }}" style="font-weight:700;">🔁 Repetido: ver su lead principal →</a></div>@endif
        <div style="color:#64748b;margin-top:4px;font-size:15px;">Llegó {{ $lead->created_at->locale('es')->diffForHumans() }}@if($lead->unanswered_attempts) · le has escrito {{ $lead->unanswered_attempts }} {{ $lead->unanswered_attempts == 1 ? 'vez' : 'veces' }} sin respuesta @endif</div>
        @if(\App\Support\SinWhatsApp::pendiente($lead))
            <div style="margin-top:8px;padding:10px;border-radius:10px;background:#fff7ed;color:#9a3412;font-size:15px;">
                <strong>🚫 No tiene WhatsApp: llámale.</strong> Si no contesta, mándale un SMS.
                <div style="display:flex;gap:8px;margin-top:8px;">
                    <a class="btn azul" style="margin:0;flex:1;text-align:center;" href="{{ route('movil.llamar', ['lead', $lead->id]) }}">📞 Llamar</a>
                    @if($sms = \App\Support\SinWhatsApp::sms($lead, auth()->user()))<a class="btn blanco" style="margin:0;flex:1;text-align:center;" href="{{ $sms }}">📩 SMS</a>@endif
                </div>
            </div>
        @endif
        <div style="margin-top:6px;font-size:15px;">📱 {{ $lead->phone }}@if(\App\Support\LeadResumen::correoReal($lead->email)) · ✉️ {{ $lead->email }}@endif</div>
        @if($visita)<div style="margin-top:8px;font-weight:800;color:#15803d;">📅 Visita {{ $visita->scheduled_at->locale('es')->isoFormat('dddd D [a las] h:mm a') }}</div>@endif
    </div>

    {{-- Lo que pidió (2026-12-04): su mensaje, el anuncio que vio, sus datos y su situación --}}
    @if($mensaje || $datos || $situacion)
        <div class="titulo">Lo que pidió</div>
        <div class="caja">
            @if($mensaje)<div style="font-style:italic;color:#0f172a;margin-bottom:8px;">«{{ \Illuminate\Support\Str::limit($mensaje, 500) }}»</div>@endif
            @foreach($datos as [$k, $v])
                <div style="font-size:15px;padding:3px 0;"><span style="color:#64748b;">{{ $k }}:</span> <strong>{{ $v }}</strong></div>
            @endforeach
            @if($situacion)<div style="margin-top:8px;padding-top:8px;border-top:1px solid #f1f5f9;font-size:15px;color:#334155;">🧭 {{ \Illuminate\Support\Str::limit($situacion, 260) }}</div>@endif
        </div>
    @endif
    @if($inm)
        <div class="titulo">El inmueble que vio</div>
        <a class="tarjeta con-foto" href="{{ route('movil.inmueble', $inm) }}">
            @if($inm->cover_photo_url)<img src="{{ $inm->cover_photo_url }}" alt="" loading="lazy">@else<div class="sinfoto"></div>@endif
            <div>
                <div class="nom" style="font-size:16px;">{{ \Illuminate\Support\Str::limit($inm->title, 60) }}</div>
                <div class="lin">{{ \App\Services\InteresadosService::dinero(\App\Services\InteresadosService::precio($inm)) }}{{ in_array($inm->operation_type, ['rental', 'temporary_rental'], true) ? ' /mes' : '' }}{{ $inm->colony ? ' · ' . $inm->colony : '' }}</div>
                @if($inm->status !== 'available')<div class="cuando" style="color:#b45309;">{{ \App\Models\Property::STATUSES[$inm->status] ?? $inm->status }}</div>@endif
                @foreach(array_slice($inm->ganchosVigentes(), 0, 2) as $g)<div style="font-size:14px;color:#7c3aed;margin-top:3px;">🎣 {{ $g['texto'] }}@if($g['hasta']) <span style="color:#94a3b8;">(hasta {{ \Carbon\Carbon::parse($g['hasta'])->locale('es')->isoFormat('D MMM') }})</span>@endif</div>@endforeach
            </div>
        </a>
    @endif

    @if(! $preguntar)<div class="que">👉 {{ $accion }}</div>@endif

    @if($tel || \App\Support\LeadResumen::correoReal($lead->email))
        <form method="POST" action="{{ route('movil.lead.ia', $lead) }}" id="form-ia" onsubmit="var b=this.querySelector('button');b.disabled=true;b.textContent='✨ Escribiendo… (unos segundos)';">@csrf
            <button class="btn azul" type="submit">✨ Escribir respuesta con IA</button>
        </form>
        @if(request('ia') && ! $tieneRespuesta && ! $preguntar)
            {{-- Llegó desde el aviso de lead nuevo: la escribe sola al abrir (una vez) --}}
            <script>document.addEventListener('DOMContentLoaded', function () { var f = document.getElementById('form-ia'); if (f && f.requestSubmit) f.requestSubmit(); });</script>
        @endif
        @if($tieneRespuesta)<a class="btn gris" href="{{ route('movil.lead.responder', $lead) }}" style="margin-top:-4px;">Ver la última respuesta</a>@endif
    @endif
    @if($tel)
        <div class="dos" style="margin-bottom:10px;">
            <a class="btn verde" href="{{ route('movil.lead.whatsapp', $lead) }}">💬 WhatsApp</a>
            <a class="btn blanco" href="{{ route('movil.llamar', ['lead', $lead->id]) }}">📞 Llamar</a>
        </div>
    @else
        {{-- Solo dejó correo (portales): la respuesta va por correo con botón para que te escriba por WhatsApp --}}
        <div class="caja" style="font-size:15px;">📵 <strong>No dejó teléfono.</strong> Escríbele por correo con ✨ (lleva un botón para que te escriba por WhatsApp). Cuando te escriba, guarda su número:
            <form method="POST" action="{{ route('movil.lead.telefono', $lead) }}" style="display:flex;gap:8px;margin-top:8px;">@csrf
                <input type="tel" name="phone" placeholder="WhatsApp (10 dígitos)" inputmode="tel" style="flex:1;">
                <button class="btn azul" type="submit" style="width:auto;margin:0;padding:11px 14px;">Guardar</button>
            </form>
        </div>
    @endif
    @if(! $preguntar)<a class="btn gris" href="{{ route('movil.agendar', ['lead', $lead->id]) }}">📅 Agendar una visita</a>@endif

    @if(! $lead->assigned_to)
        <form method="POST" action="{{ route('movil.lead.tomar', $lead) }}">@csrf<button class="btn gris" type="submit">🙋 Lo tomo yo</button></form>
    @endif

    @if($parecidos->count())
        <div class="titulo">Otras opciones que le pueden cuadrar</div>
        @foreach($parecidos as $x)
            <a class="tarjeta con-foto" href="{{ route('movil.inmueble', $x) }}">
                @if($x->cover_photo_url)<img src="{{ $x->cover_photo_url }}" alt="" loading="lazy">@else<div class="sinfoto"></div>@endif
                <div><div class="nom" style="font-size:16px;">{{ \Illuminate\Support\Str::limit($x->title, 60) }}</div>
                <div class="lin">{{ \App\Services\InteresadosService::dinero(\App\Services\InteresadosService::precio($x)) }}{{ $x->colony ? ' · ' . $x->colony : '' }}</div></div>
            </a>
        @endforeach
        <div style="font-size:14px;color:#64748b;margin:-4px 2px 8px;">Puedes mandárselas con la respuesta de IA.</div>
    @endif

    {{-- 📥 Pegar lo que contestó → la IA anota y sugiere la respuesta (2026-12-16) --}}
    <div class="titulo">💬 Conversación</div>
    @include('admin.form-submissions._conversacion', ['lead' => $lead, 'movil' => true])

    @if(\App\Support\RutaHerencia::aplica($lead))
        <div class="titulo">🧭 Ruta de la herencia</div>
        @include('admin.form-submissions._ruta-herencia', ['lead' => $lead, 'movil' => true])
    @endif

    <div class="titulo">📍 Ubicación</div>
    <div class="caja">@include('admin.form-submissions._ubicacion', ['lead' => $lead, 'movil' => true])</div>

    @if(\App\Support\MaterialApoyo::posts()->count() && ($lead->responded_at || $lead->client_id))
        <div class="titulo">📎 Material de apoyo</div>
        <div class="caja">@include('admin._material-apoyo', ['para' => $lead, 'movil' => true])</div>
    @endif

    {{-- Por dónde quiere recibir material (2026-12-13, docs/funcionalidades/herencias-seguimiento.md) --}}
    <div class="titulo">📬 ¿Por dónde prefiere recibir material?</div>
    <div class="caja">
        @if($lead->canal_preferido)
            <div style="font-size:15px;color:#15803d;margin-bottom:8px;">Por {{ $lead->canal_preferido === 'correo' ? 'correo' : 'WhatsApp' }} ✓</div>
        @else
            <div style="font-size:14px;color:#64748b;margin-bottom:8px;">Pregúntaselo cuando conteste: «¿Te mando la guía por aquí o prefieres por correo?»</div>
        @endif
        <form method="POST" action="{{ route('admin.form-submissions.canal', $lead) }}">@csrf
            <button class="btn blanco" type="submit" name="canal" value="whatsapp">💬 Por WhatsApp</button>
            <input type="email" name="email" value="{{ filter_var($lead->email, FILTER_VALIDATE_EMAIL) ? $lead->email : '' }}" placeholder="Su correo" style="width:100%;font-size:16px;padding:10px;border:1px solid #cbd5e1;border-radius:10px;margin:8px 0;">
            <button class="btn blanco" type="submit" name="canal" value="correo">✉️ Por correo</button>
        </form>
    </div>

    <div class="titulo">Dejar una nota</div>
    <form method="POST" action="{{ route('movil.nota', ['lead', $lead->id]) }}" class="caja">@csrf
        <textarea name="texto" rows="3" placeholder="Toca aquí y luego el 🎤 del teclado para dictar"></textarea>
        <button class="btn azul" type="submit" style="margin:10px 0 0;">Guardar nota</button>
    </form>
    @if($notas->count())
        <div class="titulo">Lo último</div>
        <div class="caja" style="font-size:17px;">@foreach($notas as $n)<div style="padding:6px 0;border-bottom:1px solid #e2e8f0;">{{ \Illuminate\Support\Str::limit($n->description, 120) }} <span style="color:#94a3b8;">· {{ $n->created_at->locale('es')->diffForHumans() }}</span></div>@endforeach</div>
    @endif
@endsection
