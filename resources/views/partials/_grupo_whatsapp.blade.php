{{-- 💬 Grupo de WhatsApp del caso: folio que ven el cliente y el equipo + estado del ícono según el Manual de Íconos
     (docs/funcionalidades/grupos-whatsapp.md). $para = FormSubmission (lead), Operation o Client. --}}
@php
    $GW = \App\Support\GruposWhatsapp::class;
    $gwPara = match (true) { $para instanceof \App\Models\FormSubmission => 'lead', $para instanceof \App\Models\Operation => 'operacion', default => 'cliente' };
    $gwGrupos = $GW::de($para);
    $gwLinea = $lineaSugerida ?? ($gwPara === 'operacion' ? 'inmobiliaria' : 'legal');
    $gwEquipo = \App\Models\User::asignables()->orderBy('name')->get(['id', 'name']);
    $gwId = 'gw' . $gwPara . $para->getKey();
@endphp
<span id="gw"></span>
<div class="card" id="{{ $gwId }}" style="margin-bottom:1rem">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
        <h3 class="card-title" style="margin:0">💬 Grupo de WhatsApp</h3>
        <a href="{{ route('grupos-whatsapp.index') }}" style="font-size:.72rem;color:var(--text-muted)">Todos los grupos →</a>
    </div>
    <div class="card-body" style="font-size:.84rem">
        @foreach($gwGrupos as $g)
            @php
                $e = $GW::estado($g->linea, $g->estado);
                $actual = $GW::textos($g, $g->estado);
                $sigs = $GW::siguientes($g);
                $alerta = $GW::alerta($g);
                $dias = (int) ($g->estado_desde ?? $g->created_at)->diffInDays(now());
                $propio = $g->asunto_type === $para->getMorphClass() && (int) $g->asunto_id === (int) $para->getKey();
            @endphp
            <div style="{{ ! $loop->first ? 'border-top:1px solid var(--border);padding-top:.75rem;margin-top:.75rem;' : '' }}">
                <div style="display:flex;gap:.65rem;align-items:center">
                    <img src="{{ $GW::icono($g->linea, $g->estado) }}" alt="{{ $e['label'] }}" width="52" height="52" style="border-radius:50%;flex-shrink:0">
                    <div style="flex:1;min-width:0">
                        <div style="display:flex;gap:.35rem;align-items:center;flex-wrap:wrap">
                            <b style="font-size:1rem;letter-spacing:.01em">{{ $g->folio }}</b>
                            <button type="button" class="btn btn-sm btn-outline" style="font-size:.68rem;padding:.1rem .45rem" data-gw-copiar="{{ $g->folio }}">Copiar</button>
                        </div>
                        <div style="font-size:.78rem;color:var(--text-muted)">{{ $e['label'] }}@if($e['paso']) · etapa {{ $e['paso'] }} de 5 @endif · hace {{ $dias === 0 ? 'hoy' : $dias . ' d' }}{{ $g->responsable ? ' · ' . $g->responsable->name : '' }}</div>
                        @if(! $propio && ($u = $GW::url($g)))<a href="{{ $u }}" style="font-size:.74rem">Ver el caso →</a>@endif
                    </div>
                </div>
                @if($alerta)
                    <div style="margin-top:.5rem;padding:.45rem .6rem;border-radius:8px;background:#fffbeb;color:#92400e;font-size:.78rem">⏰ {{ $alerta }}</div>
                @endif

                @if(in_array($g->estado, $GW::CON_REPORTE, true))
                <form method="POST" action="{{ route('grupos-whatsapp.reporte', $g) }}" style="margin-top:.5rem">@csrf
                    <button type="submit" class="btn btn-sm btn-outline" style="width:100%;justify-content:center" title="El manual pide un reporte cada dos semanas aunque no haya novedades">📣 Ya mandé el reporte en el grupo</button>
                </form>
                @endif

                <details style="margin-top:.5rem">
                    <summary style="cursor:pointer;font-size:.78rem;color:var(--primary);font-weight:600">Título y descripción de hoy</summary>
                    @include('partials._grupo_whatsapp_textos', ['t' => $actual, 'g' => $g, 'est' => $g->estado, 'conMensaje' => false])
                </details>

                @if($sigs)
                <div style="margin-top:.6rem;font-size:.72rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.04em">Cambiar el ícono a</div>
                <div style="display:flex;flex-wrap:wrap;gap:.3rem;margin-top:.3rem">
                    @foreach($sigs as $s)
                        @php $es = $GW::estado($g->linea, $s); @endphp
                        <button type="button" class="btn btn-sm btn-outline" data-gw-abrir="{{ $gwId }}-{{ $g->id }}-{{ $s }}" style="font-size:.74rem;border-left:4px solid {{ $es['color'] }}">{{ $es['label'] }}</button>
                    @endforeach
                </div>
                @foreach($sigs as $s)
                    @php $es = $GW::estado($g->linea, $s); $ts = $GW::textos($g, $s); @endphp
                    <div id="{{ $gwId }}-{{ $g->id }}-{{ $s }}" data-gw-panel="{{ $gwId }}-{{ $g->id }}" hidden style="margin-top:.6rem;padding:.65rem;border:1px solid var(--border);border-radius:10px;background:#f8fafc">
                        <div style="display:flex;gap:.55rem;align-items:center;margin-bottom:.4rem">
                            <img src="{{ $GW::icono($g->linea, $s) }}" alt="" width="40" height="40" style="border-radius:50%">
                            <div><b>{{ $es['label'] }}</b><div style="font-size:.74rem;color:var(--text-muted)">{{ $es['cuando'] }}</div></div>
                        </div>
                        <form method="POST" action="{{ route('grupos-whatsapp.estado', $g) }}">
                            @csrf
                            <input type="hidden" name="estado" value="{{ $s }}">
                            <div style="font-size:.74rem;font-weight:700;margin:.3rem 0 .2rem">1. Confirma antes</div>
                            @foreach($es['confirma'] ?? [] as $c)
                                <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.78rem;margin-bottom:.2rem"><input type="checkbox" required style="margin-top:.15rem"> {{ $c }}</label>
                            @endforeach
                            @if(! empty($es['aun_no']))<div style="font-size:.74rem;color:#b45309;margin:.2rem 0 .4rem">Todavía no lo cambies si… {{ $es['aun_no'] }}</div>@endif
                            <div style="font-size:.74rem;font-weight:700;margin:.4rem 0 .2rem">2. Cambia la foto del grupo</div>
                            <a href="{{ $GW::icono($g->linea, $s) }}" download="{{ $g->linea }}-{{ $s }}.png" class="btn btn-sm btn-outline" style="font-size:.74rem">⬇ Descargar ícono «{{ $es['label'] }}»</a>
                            <div style="font-size:.74rem;font-weight:700;margin:.5rem 0 .2rem">3–5. Título, descripción y mensaje (fíjalo en el chat)</div>
                            @include('partials._grupo_whatsapp_textos', ['t' => $ts, 'g' => $g, 'est' => $s, 'conMensaje' => true])
                            <input type="text" name="nota" class="form-input" maxlength="300" placeholder="Nota interna (opcional): motivo de la pausa, notaría…" style="font-size:.78rem;margin-top:.45rem">
                            <button type="submit" class="btn btn-primary btn-sm" style="width:100%;justify-content:center;margin-top:.45rem">✓ Ya lo cambié en el grupo</button>
                        </form>
                    </div>
                @endforeach
                @endif

                <details style="margin-top:.5rem">
                    <summary style="cursor:pointer;font-size:.74rem;color:var(--text-muted)">Inmueble, responsable e historial</summary>
                    <form method="POST" action="{{ route('grupos-whatsapp.update', $g) }}" style="display:flex;flex-direction:column;gap:.35rem;margin-top:.4rem">
                        @csrf @method('PATCH')
                        @if($g->linea === 'inmobiliaria')
                        <input type="text" name="inmueble" class="form-input" maxlength="120" value="{{ $g->inmueble }}" placeholder="Casa Insurgentes 234" style="font-size:.8rem">
                        @endif
                        <select name="responsable_id" class="form-select" style="font-size:.8rem">
                            @foreach($gwEquipo as $u)<option value="{{ $u->id }}" @selected($u->id === $g->responsable_id)>{{ $u->name }}</option>@endforeach
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline">Guardar</button>
                    </form>
                    <ul style="margin:.5rem 0 0;padding-left:1rem;font-size:.74rem;color:var(--text-muted)">
                        @foreach(array_reverse($g->historial ?? []) as $h)
                            <li>{{ \Carbon\Carbon::parse($h['at'])->locale('es')->isoFormat('D MMM YYYY') }} · {{ ($h['tipo'] ?? '') === 'reporte' ? '📣 Reporte' : (($h['tipo'] ?? '') === 'creado' ? 'Folio creado · ' : '') . $GW::estado($g->linea, $h['estado'])['label'] }}{{ ! empty($h['quien']) ? ' · ' . $h['quien'] : '' }}{{ ! empty($h['nota']) ? ' — ' . $h['nota'] : '' }}</li>
                        @endforeach
                    </ul>
                </details>
            </div>
        @endforeach

        @if($gwGrupos->isEmpty() || $gwPara !== 'cliente')
        <details @if($gwGrupos->isEmpty()) open @endif style="{{ $gwGrupos->isNotEmpty() ? 'margin-top:.75rem;border-top:1px solid var(--border);padding-top:.5rem' : '' }}">
            <summary style="cursor:pointer;font-weight:600;color:var(--primary);font-size:.82rem;margin-bottom:.4rem">{{ $gwGrupos->isEmpty() ? '+ Darle folio y abrir su grupo' : '+ Otro grupo para este caso' }}</summary>
            <div style="font-size:.76rem;color:var(--text-muted);margin-bottom:.45rem">El folio va en el grupo (nunca el nombre del cliente). Con él el cliente y nosotros sabemos de qué caso se habla, y lo encuentras en la búsqueda de Leads o en «Todos los grupos».</div>
            <form method="POST" action="{{ route('grupos-whatsapp.store') }}" style="display:flex;flex-direction:column;gap:.4rem">
                @csrf
                <input type="hidden" name="para" value="{{ $gwPara }}">
                <input type="hidden" name="id" value="{{ $para->getKey() }}">
                <select name="linea" class="form-select" style="font-size:.8rem" onchange="this.form.inmueble.closest('label').hidden = this.value !== 'inmobiliaria'">
                    <option value="legal" @selected($gwLinea === 'legal')>Legal · «HDV Legal 0XX» (herencias, trámites, juicios)</option>
                    <option value="inmobiliaria" @selected($gwLinea === 'inmobiliaria')>Inmobiliaria · «HDV Venta 0XX» (compraventa)</option>
                </select>
                <label @if($gwLinea !== 'inmobiliaria') hidden @endif style="font-size:.76rem">Inmueble en el título
                    <input type="text" name="inmueble" class="form-input" maxlength="120" value="{{ $GW::inmuebleDe($para) }}" placeholder="Casa Insurgentes 234" style="font-size:.8rem">
                </label>
                <select name="responsable_id" class="form-select" style="font-size:.8rem" title="Responsable del grupo">
                    <option value="">Responsable: {{ $gwLinea === 'legal' ? 'Ana Laura (legal)' : 'el asesor del caso' }}</option>
                    @foreach($gwEquipo as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Asignar folio</button>
            </form>
        </details>
        @endif
    </div>
</div>
@once
<script>
document.addEventListener('click', function (ev) {
    var c = ev.target.closest('[data-gw-copiar], [data-gw-copiar-de]');
    if (c) {
        var txt = c.dataset.gwCopiar || (document.getElementById(c.dataset.gwCopiarDe) || {}).value || '';
        navigator.clipboard.writeText(txt).then(function () { var o = c.textContent; c.textContent = '✓ Copiado'; setTimeout(function () { c.textContent = o; }, 1400); });
        return;
    }
    var a = ev.target.closest('[data-gw-abrir]');
    if (a) {
        var p = document.getElementById(a.dataset.gwAbrir);
        document.querySelectorAll('[data-gw-panel="' + p.dataset.gwPanel + '"]').forEach(function (x) { if (x !== p) x.hidden = true; });
        p.hidden = ! p.hidden;
        p.querySelectorAll('textarea[data-gw-texto]').forEach(gwCorchetes);
    }
});
function gwCorchetes(ta) {
    var falta = (ta.value.match(/\[[^\]]+\]/g) || []);
    var aviso = document.getElementById(ta.id + '-falta');
    if (aviso) { aviso.textContent = falta.length ? 'Llena antes de copiar: ' + falta.join(' ') : ''; }
    ta.style.borderColor = falta.length ? '#f59e0b' : '';
}
document.addEventListener('input', function (ev) { if (ev.target.matches('textarea[data-gw-texto]')) gwCorchetes(ev.target); });
</script>
@endonce
