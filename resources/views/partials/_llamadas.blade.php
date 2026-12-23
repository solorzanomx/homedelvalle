{{-- 📞 Llamadas y videollamadas con hora — la MISMA tarjeta en la ficha del lead, del cliente y en la app.
     docs/funcionalidades/agenda-llamadas-y-calendario.md. $para = FormSubmission (lead) o Client. $movil opcional. --}}
@php
    $L = \App\Support\Llamadas::class;
    $movil = $movil ?? false;
    $esLead = $para instanceof \App\Models\FormSubmission;
    $pend = $L::pendientes($para);
    $equipoLl = \App\Models\User::asignables()->orderBy('name')->get(['id', 'name']);
    $respLl = $esLead ? ($para->assigned_to ?? auth()->id()) : ($para->assigned_user_id ?? auth()->id());
    $libres = $L::libres(\App\Models\User::find($respLl) ?? auth()->user());
    $idLl = 'll' . ($esLead ? 'L' : 'C') . $para->id;
    $choques = session('llamada_choques');
    // Cerrada por default (una línea); se abre sola si hubo choque o error al agendar
    $abierto = $choques || $errors->has('hora') || $errors->has('fecha') || $errors->has('url');
    $fs = $movil ? '15px' : '.84rem';
    $fsIn = $movil ? '16px' : '.82rem';
    $btn = $movil ? 'btn gris' : 'btn btn-sm btn-outline';
@endphp
<div class="{{ $movil ? 'caja' : 'card' }}" id="llamadas" style="margin-bottom:{{ $movil ? '10px' : '1rem' }};{{ $movil ? 'font-size:' . $fs : '' }}">
    @unless($movil)
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
        <h3 class="card-title" style="margin:0">📞 Llamadas y videollamadas</h3>
        <a href="{{ route('tasks.calendario') }}" style="font-size:.74rem">Ver mi semana →</a>
    </div>
    @else
    <div style="font-weight:700;margin-bottom:8px;">📞 Llamadas y videollamadas</div>
    @endunless
    <div class="{{ $movil ? '' : 'card-body' }}" style="font-size:{{ $fs }}">
        @foreach($pend as $ll)
            @php
                $pasada = $ll->scheduled_at->copy()->addMinutes($ll->duracion_min ?: 30)->isPast();
                $ahora = ! $pasada && $ll->scheduled_at->copy()->subMinutes(15)->isPast();
                $tel = $L::telefono($ll);
                $aviso = $ll->ultimoEnvio('aviso');
                $esNueva = session('llamada_nueva') === $ll->id;
            @endphp
            <div style="border-radius:10px;padding:.6rem .7rem;margin-bottom:.5rem;background:{{ $pasada ? '#fff7ed' : ($ll->modalidad === 'video' ? '#f5f3ff' : '#eff6ff') }};{{ $esNueva ? 'box-shadow:0 0 0 2px #2563eb;' : '' }}">
                <div style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;align-items:baseline">
                    <strong style="color:{{ $pasada ? '#b45309' : ($ll->modalidad === 'video' ? '#6d28d9' : '#1d4ed8') }}">{{ $L::titulo($ll->modalidad) }} · {{ ucfirst($ll->scheduled_at->locale('es')->isoFormat('ddd D MMM')) }}, {{ $ll->scheduled_at->format('g:i a') }}</strong>
                    <span style="font-size:.74rem;color:#64748b">{{ $ll->duracion_min ?: 30 }} min{{ $ll->user && $ll->user_id !== auth()->id() ? ' · ' . $ll->user->name : '' }}</span>
                </div>
                @if(\Illuminate\Support\Str::contains((string) $ll->description, ': '))<div style="margin-top:.15rem">{{ \Illuminate\Support\Str::after($ll->description, ': ') }}</div>@endif
                <div style="font-size:.74rem;color:#64748b;margin-top:.15rem">
                    @if($pasada)⏰ Ya pasó la hora: ¿cómo te fue? @elseif($ahora)🔔 Es ahora @else{{ ucfirst($ll->scheduled_at->locale('es')->diffForHumans()) }} @endif
                    · {{ $aviso ? '✓ Le avisaste por ' . ($aviso['via'] === 'email' ? 'correo' : 'WhatsApp') . ' ' . $aviso['at']->locale('es')->diffForHumans() : 'Aún no le confirmas la hora' }}
                </div>

                <div style="display:flex;gap:.35rem;flex-wrap:wrap;margin-top:.45rem">
                    @if($ll->modalidad === 'video' && $ll->meeting_url)<a href="{{ $ll->meeting_url }}" target="_blank" rel="noopener" class="{{ $movil ? 'btn' : 'btn btn-sm btn-primary' }}">🎥 Abrir videollamada</a>@endif
                    @if($ll->modalidad !== 'video' && $tel)<a href="tel:{{ $tel }}" class="{{ $movil ? 'btn' : 'btn btn-sm btn-primary' }}">📞 Llamar ahora</a>@endif
                    @if($tel && ! $pasada)<a href="{{ route('llamadas.whatsapp', $ll) }}" target="_blank" class="{{ $btn }}" title="Abre WhatsApp con el mensaje listo">💬 {{ $aviso ? 'Recordarle' : 'Confirmarle por WhatsApp' }}</a>@endif
                    @if($L::correo($ll) && ! $pasada)
                        <form method="POST" action="{{ route('llamadas.correo', $ll) }}" style="display:inline;margin:0">@csrf<button type="submit" class="{{ $btn }}" title="Correo con el evento para su calendario">✉️ Correo + calendario</button></form>
                    @endif
                </div>

                <details style="margin-top:.4rem" @if($pasada) open @endif>
                    <summary style="cursor:pointer;font-size:.78rem;color:#2563eb;font-weight:600">{{ $pasada ? '¿Qué pasó?' : 'Resultado, cambiar hora o cancelar' }}</summary>
                    <form method="POST" action="{{ route('llamadas.resultado', $ll) }}" style="margin:.4rem 0 0;display:flex;flex-direction:column;gap:.35rem">@csrf
                        <input name="nota" class="form-input" maxlength="500" placeholder="Nota (opcional): qué platicaron o qué sigue" style="font-size:{{ $fsIn }}">
                        <div style="display:flex;gap:.3rem;flex-wrap:wrap">
                            <button name="resultado" value="contesto" class="{{ $movil ? 'btn' : 'btn btn-sm btn-primary' }}">✓ Hablamos</button>
                            <button name="resultado" value="no_contesto" class="{{ $btn }}">No contestó</button>
                            <button name="resultado" value="cancelada" class="{{ $btn }}" onclick="return confirm('¿Cancelar esta llamada?')">Cancelar</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('llamadas.cambiar', $ll) }}" style="margin:.45rem 0 0;display:flex;gap:.3rem;flex-wrap:wrap;align-items:center">@csrf
                        <span style="font-size:.76rem;color:#64748b">Cambiar a</span>
                        <input type="date" name="fecha" class="form-input" value="{{ $ll->scheduled_at->toDateString() }}" min="{{ today()->toDateString() }}" required style="font-size:{{ $fsIn }};width:auto">
                        <input type="time" name="hora" class="form-input" value="{{ $ll->scheduled_at->format('H:i') }}" step="900" required style="font-size:{{ $fsIn }};width:auto">
                        <button type="submit" class="{{ $btn }}">Guardar</button>
                    </form>
                    @if($esLead)<div style="font-size:.72rem;color:#64748b;margin-top:.3rem">«Hablamos» cuenta como que contestó y «No contestó» como intento sin respuesta en su seguimiento.</div>@endif
                </details>
            </div>
        @endforeach

        @if($choques)
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:.55rem .7rem;margin-bottom:.5rem;color:#991b1b">
                <strong>⚠ A esa hora ya tienes:</strong>
                <ul style="margin:.25rem 0 .2rem 1.1rem;padding:0">@foreach($choques as $c)<li>{{ $c }}</li>@endforeach</ul>
                Elige otra hora o pulsa «Agendar de todas formas».
            </div>
        @endif

        <details @if($abierto) open @endif>
            <summary style="cursor:pointer;font-weight:600;color:var(--primary, #2563eb);font-size:.82rem;margin:.2rem 0 .5rem">+ Agendar {{ $pend->isEmpty() ? 'una llamada o videollamada' : 'otra' }}</summary>
            <form method="POST" action="{{ route('llamadas.store') }}" style="display:flex;flex-direction:column;gap:.45rem" id="{{ $idLl }}">
                @csrf
                <input type="hidden" name="para" value="{{ $esLead ? 'lead' : 'cliente' }}">
                <input type="hidden" name="id" value="{{ $para->id }}">
                @if($movil)<input type="hidden" name="volver" value="{{ request()->getRequestUri() }}">@endif
                <div style="display:flex;gap:.3rem" role="radiogroup">
                    @foreach($L::MODALIDADES as $k => $lbl)
                        <label style="flex:1;display:flex;gap:.3rem;align-items:center;justify-content:center;border:1px solid #cbd5e1;border-radius:8px;padding:.35rem;cursor:pointer;font-weight:600">
                            <input type="radio" name="modalidad" value="{{ $k }}" @checked(old('modalidad', 'telefono') === $k) onchange="document.getElementById('{{ $idLl }}-video').style.display = this.value === 'video' ? '' : 'none'"> {{ $lbl }}
                        </label>
                    @endforeach
                </div>
                @if($libres->isNotEmpty())
                    <div style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center">
                        <span style="font-size:.74rem;color:#64748b">Libres:</span>
                        @foreach($libres as $c)
                            <button type="button" class="{{ $btn }}" style="font-size:.74rem;padding:.2rem .55rem" onclick="this.form.fecha.value='{{ $c->toDateString() }}';this.form.hora.value='{{ $c->format('H:i') }}'">{{ ucfirst($c->locale('es')->isoFormat('ddd D')) }} {{ $c->format('g:i a') }}</button>
                        @endforeach
                    </div>
                @endif
                <div style="display:flex;gap:.35rem;flex-wrap:wrap">
                    <input type="date" name="fecha" class="form-input" min="{{ today()->toDateString() }}" value="{{ old('fecha', $libres->first()?->toDateString()) }}" required style="font-size:{{ $fsIn }};flex:1;min-width:140px">
                    <input type="time" name="hora" class="form-input" step="900" value="{{ old('hora', $libres->first()?->format('H:i')) }}" required style="font-size:{{ $fsIn }};width:auto">
                    <select name="duracion" class="form-select" style="font-size:{{ $fsIn }};width:auto">
                        @foreach($L::DURACIONES as $m => $lbl)<option value="{{ $m }}" @selected((int) old('duracion', 30) === $m)>{{ $lbl }}</option>@endforeach
                    </select>
                </div>
                <div id="{{ $idLl }}-video" style="{{ old('modalidad') === 'video' ? '' : 'display:none' }}">
                    @if(\App\Support\GoogleMeet::disponible())
                    {{-- Google Meet conectado (2026-12-22): sin liga, el CRM crea la sala en el Google Calendar de quien la hace --}}
                    <div style="font-size:.76rem;color:#15803d;margin-bottom:.25rem">✓ La liga de Google Meet se crea sola. Llamadas, videollamadas y visitas quedan en el Google Calendar de quien las hace.</div>
                    <input type="url" name="url" class="form-input" value="{{ old('url') }}" placeholder="Solo si es por Zoom o Teams: pega aquí su liga" style="font-size:{{ $fsIn }};width:100%">
                    @else
                    <div style="display:flex;gap:.35rem;flex-wrap:wrap">
                        <input type="url" name="url" class="form-input" value="{{ old('url') }}" placeholder="Pega la liga (Google Meet, Zoom o Teams)" style="font-size:{{ $fsIn }};flex:1;min-width:200px">
                        <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="{{ $btn }}" title="Abre Google Meet con una sala nueva: copia la liga y pégala aquí">Crear liga de Meet ↗</a>
                    </div>
                    <div style="font-size:.72rem;color:#64748b;margin-top:.2rem">Si aún no la tienes, agenda sin liga y mándasela antes; el mensaje le dice que se la envías.</div>
                    @endif
                </div>
                <textarea name="motivo" class="form-input" rows="2" maxlength="240" style="font-size:{{ $fsIn }}" placeholder="¿Para qué es la llamada? Ej. Explicarle la opinión de valor y resolver dudas">{{ old('motivo') }}</textarea>
                <select name="user_id" class="form-select" style="font-size:{{ $fsIn }}">
                    @foreach($equipoLl as $u)<option value="{{ $u->id }}" @selected($u->id === (int) old('user_id', $respLl))>{{ $u->id === auth()->id() ? 'La hago yo' : 'La hace ' . $u->name }}</option>@endforeach
                </select>
                @if($choques)<input type="hidden" name="forzar" value="1">@endif
                <button type="submit" class="{{ $movil ? 'btn' : 'btn btn-primary btn-sm' }}">{{ $choques ? 'Agendar de todas formas' : 'Agendar' }}</button>
                <div style="font-size:.72rem;color:#64748b">Sale en tu calendario (Tareas → 📅), en Hoy y en el celular, y te aviso 10 minutos antes. Después de agendar, confírmale con 💬 WhatsApp o ✉️ correo con el evento para su calendario.</div>
            </form>
        </details>
    </div>
</div>
