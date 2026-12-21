{{-- ✉️ Correo con el cliente: leer completo, escribir y contestar (2026-12-20, docs/funcionalidades/correo-desde-la-ficha.md) --}}
@php
    $CC = \App\Support\CorreoCliente::class;
    $correos = $CC::historial($client);
    $bloqueoCorreo = $CC::bloqueo($client);
    // Borrador guardado (2026-12-20: al reanudar envíos se recargó la página y se perdió lo escrito)
    $borr = rescue(fn () => \App\Models\CorreoBorrador::where('client_id', $client->id)->first(), null, false);
    $bv = fn ($k, $def = '') => old($k, $borr?->{$k} ?? $def);
    $abrirCorreo = $errors->hasAny(['asunto', 'mensaje']) || old('mensaje') || ($borr && trim((string) $borr->mensaje . $borr->asunto) !== '');
    $adjuntables = $CC::adjuntables($client);
    $sinLeer = $correos->where('direction', 'inbound')->filter(fn ($m) => ! $m->replied_at && $m->created_at->gt(now()->subDays(14)))->count();
@endphp
<div class="card" id="correo" style="margin-bottom:1rem">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap">
        <h3 class="card-title" style="margin:0">✉️ Correo @if($sinLeer)<span class="badge" style="background:#fee2e2;color:#b91c1c;font-size:.7rem">{{ $sinLeer }} sin contestar</span>@endif</h3>
        <span style="font-size:.74rem;color:var(--text-muted)">{{ \App\Support\LeadResumen::correoReal($client->email) ?: 'sin correo' }}</span>
    </div>
    <div class="card-body" style="font-size:.84rem">
        @if($bloqueoCorreo)
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.5rem .7rem;color:#991b1b;margin-bottom:.6rem">{{ $bloqueoCorreo }}</div>
        @endif

        <details id="correo-form" @if($abrirCorreo) open @endif style="margin-bottom:.6rem">
            <summary style="cursor:pointer;font-weight:600;color:var(--primary,#2563eb)">✏️ Escribir un correo</summary>
            <form method="POST" action="{{ route('clients.correo.store', $client) }}" style="display:flex;flex-direction:column;gap:.45rem;margin-top:.5rem">
                @csrf
                <input type="hidden" name="responde_a" id="correo-responde-a" value="{{ $bv('responde_a') }}">
                @isset($volverA)<input type="hidden" name="volver" value="{{ $volverA }}">@endisset
                <div id="correo-respondiendo" style="display:{{ $bv('responde_a') ? 'block' : 'none' }};font-size:.76rem;color:#1d4ed8;background:#eff6ff;border-radius:6px;padding:.3rem .5rem">↩ Contestando su correo (se cita abajo del tuyo). <a href="#" onclick="document.getElementById('correo-responde-a').value='';this.parentElement.style.display='none';return false;">Quitar</a></div>
                {{-- ✨ Redactar con IA: lee todo el caso (CorreoIA) y llena el borrador; nunca envía --}}
                <div style="background:#f5f3ff;border:1px solid #ddd6fe;border-radius:8px;padding:.5rem .6rem;display:flex;flex-direction:column;gap:.35rem">
                    <textarea id="correo-indicaciones" rows="2" class="form-input" maxlength="1500" style="font-size:.8rem" placeholder="Opcional: qué quieres decirle. Ej. arrancamos en febrero cuando termine con Coldwell; mientras preparamos el expediente">{{ $bv('indicaciones') }}</textarea>
                    <div style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center">
                        <button type="button" class="btn btn-sm" style="background:#7c3aed;color:#fff" onclick="correoIA()">✨ Redactar con IA</button>
                        <button type="button" class="btn btn-sm btn-outline" id="correo-ia-otra" style="display:none" onclick="correoIA('Escribe otra versión distinta')">Otra versión</button>
                        <button type="button" class="btn btn-sm btn-outline" id="correo-ia-corto" style="display:none" onclick="correoIA('Hazlo más corto, sin perder lo que contesta')">Más corto</button>
                        <span id="correo-ia-estado" style="font-size:.74rem;color:#6d28d9"></span>
                    </div>
                    <div style="font-size:.7rem;color:#6d28d9">Lee su correo, tus notas, la captación, la opinión de valor y lo que ya le mandaste. Revísalo antes de enviar.</div>
                </div>
                <input name="asunto" id="correo-asunto" class="form-input" maxlength="200" required placeholder="Asunto" value="{{ $bv('asunto') }}" style="font-size:.84rem">
                <textarea name="mensaje" id="correo-mensaje" class="form-input" rows="7" required maxlength="20000" style="font-size:.84rem;line-height:1.5" placeholder="{{ \App\Support\EstiloMensajes::saludo($client->name) }}&#10;&#10;…">{{ $bv('mensaje') }}</textarea>
                @if($adjuntables)
                    <div style="display:flex;flex-direction:column;gap:.2rem;font-size:.8rem">
                        <span style="font-weight:600;color:var(--text-muted);font-size:.74rem">📎 Adjuntar</span>
                        @foreach($adjuntables as $k => $a)
                            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                                <label style="display:flex;gap:.35rem;align-items:center;cursor:pointer"><input type="checkbox" name="adjuntos[]" value="{{ $k }}" class="correo-adjunto" @checked(in_array($k, (array) old('adjuntos', $borr?->adjuntos ?? []), true))> {{ $a['label'] }}</label>
                                {{-- Ver lo que se va a mandar: el mismo PDF vigente que se adjunta --}}
                                <a href="{{ $k === 'presentacion' ? route('admin.captaciones.presentation.pdf', $a['modelo']) : route('admin.valuations.pdf', $a['modelo']) }}" target="_blank" rel="noopener" style="font-size:.74rem;font-weight:600">👁 Ver{{ $k === 'presentacion' ? ' (tarda unos segundos si se actualizó)' : '' }}</a>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                    <button type="submit" class="btn btn-primary btn-sm" @disabled($bloqueoCorreo)>Enviar correo</button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="correoGuardar(true)">💾 Guardar borrador</button>
                    <button type="button" class="btn btn-sm btn-outline" style="color:#b91c1c" onclick="correoDescartar()">Descartar</button>
                    <span id="correo-guardado" style="font-size:.72rem;color:#15803d">{{ $borr ? '✓ Borrador guardado ' . $borr->updated_at->locale('es')->diffForHumans() : '' }}</span>
                    <span style="font-size:.72rem;color:var(--text-muted)">Sale con tu nombre y tu teléfono como firma. Su respuesta llega aquí y te aviso en la campanita y en el celular.</span>
                </div>
            </form>
        </details>

        @forelse($correos as $m)
            @php
                $entra = $m->direction === 'inbound';
                $estado = match (true) {
                    $entra => $m->replied_at ? ['↩ Contestado', '#15803d'] : ['Nuevo · sin contestar', '#b91c1c'],
                    $m->status === 'detenido' => ['Detenido (modo prueba)', '#b45309'],
                    $m->status === 'failed' => ['No salió', '#b91c1c'],
                    (bool) $m->clicked_at => ['Abrió y dio clic', '#15803d'],
                    (bool) $m->opened_at => ['Abierto', '#15803d'],
                    default => ['Enviado', '#64748b'],
                };
            @endphp
            <details style="border-top:1px solid var(--border,#e5e7eb);padding:.45rem 0" @if($loop->first && $entra && ! $m->replied_at) open @endif>
                <summary style="cursor:pointer;list-style:none;display:flex;gap:.5rem;align-items:baseline">
                    <span title="{{ $entra ? 'Recibido' : 'Enviado' }}" style="color:{{ $entra ? '#2563eb' : '#64748b' }};font-weight:700">{{ $entra ? '↙' : '↗' }}</span>
                    <span style="flex:1;min-width:0">
                        <strong>{{ \App\Support\CorreoTexto::asunto($m->subject) }}</strong>
                        <span style="color:var(--text-muted);font-size:.74rem"> · {{ $entra ? 'de ' . \Illuminate\Support\Str::before($client->name, ' ') : ($m->user ? 'por ' . \Illuminate\Support\Str::before($m->user->name, ' ') : 'automático') }} · {{ $m->created_at->locale('es')->isoFormat('D MMM, H:mm') }}</span>
                    </span>
                    <span style="font-size:.72rem;color:{{ $estado[1] }};white-space:nowrap">{{ $estado[0] }}</span>
                </summary>
                <div style="white-space:pre-line;line-height:1.55;margin:.45rem 0 .3rem 1.3rem;color:var(--text,#1f2937);background:#f8fafc;border-radius:8px;padding:.55rem .7rem">{{ \App\Support\CorreoTexto::paraLeer($m->body) ?: '(sin texto)' }}</div>
                @if($entra)
                    <div style="margin-left:1.3rem;display:flex;gap:.35rem;flex-wrap:wrap">
                        @unless($bloqueoCorreo)<button type="button" class="btn btn-sm btn-outline" onclick="correoResponder({{ $m->id }}, {{ json_encode($CC::asuntoRespuesta($m)) }})">↩ Responder</button>@endunless
                        @unless($m->replied_at)
                            <form method="POST" action="{{ route('clients.correo.contestado', [$client, $m]) }}" style="margin:0">@csrf<button type="submit" class="btn btn-sm btn-outline" title="Ya le contestaste por otro correo, WhatsApp o en persona">✓ Ya lo contesté</button></form>
                        @endunless
                    </div>
                @endif
            </details>
        @empty
            <div style="color:var(--text-muted)">Aún no hay correos con este cliente.</div>
        @endforelse
    </div>
</div>
<script>
(function () {
    var KEY = 'hdvCorreoBorrador:{{ $client->id }}', form = document.querySelector('#correo-form form'), t;
    var enviado = {{ session('correo_enviado') ? 'true' : 'false' }};
    var servidor = {{ $borr ? $borr->updated_at->timestamp * 1000 : 0 }};
    function datos() {
        return { asunto: form.asunto.value, mensaje: form.mensaje.value, responde_a: form.responde_a.value,
            indicaciones: document.getElementById('correo-indicaciones').value,
            adjuntos: [].slice.call(document.querySelectorAll('.correo-adjunto:checked')).map(function (c) { return c.value; }) };
    }
    if (enviado) { localStorage.removeItem(KEY); }
    // Si en este navegador hay algo más nuevo que lo guardado en el servidor (p. ej. se recargó antes de guardar), se recupera
    try {
        var local = JSON.parse(localStorage.getItem(KEY) || 'null');
        if (local && local.t > servidor && (local.d.mensaje || local.d.asunto) && !{{ old('mensaje') ? 'true' : 'false' }}) {
            form.asunto.value = local.d.asunto || ''; form.mensaje.value = local.d.mensaje || ''; form.responde_a.value = local.d.responde_a || '';
            document.getElementById('correo-indicaciones').value = local.d.indicaciones || '';
            document.querySelectorAll('.correo-adjunto').forEach(function (c) { c.checked = (local.d.adjuntos || []).indexOf(c.value) >= 0; });
            if (local.d.responde_a) document.getElementById('correo-respondiendo').style.display = 'block';
            document.getElementById('correo-form').open = true;
            document.getElementById('correo-guardado').textContent = '✓ Recuperé lo que estabas escribiendo';
        }
    } catch (e) {}
    window.correoGuardar = function (manual) {
        var d = datos(), fd = new FormData();
        localStorage.setItem(KEY, JSON.stringify({ t: Date.now(), d: d }));
        ['asunto', 'mensaje', 'responde_a', 'indicaciones'].forEach(function (k) { fd.append(k, d[k] || ''); });
        d.adjuntos.forEach(function (a) { fd.append('adjuntos[]', a); });
        return fetch({!! json_encode(route('clients.correo.borrador', $client)) !!}, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }, body: fd })
            .then(function (r) { return r.json(); })
            .then(function (j) { document.getElementById('correo-guardado').textContent = j.vacio ? '' : '✓ Borrador guardado' + (manual ? '' : ' (solo)'); })
            .catch(function () { document.getElementById('correo-guardado').textContent = 'Guardado en este navegador (sin conexión al servidor)'; });
    };
    window.correoDescartar = function () {
        if (!confirm('¿Descartar el borrador? Se borra lo que llevas escrito.')) return;
        localStorage.removeItem(KEY);
        fetch({!! json_encode(route('clients.correo.borrador.descartar', $client)) !!}, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } });
        form.asunto.value = ''; form.mensaje.value = ''; form.responde_a.value = ''; document.getElementById('correo-indicaciones').value = '';
        document.querySelectorAll('.correo-adjunto').forEach(function (c) { c.checked = false; });
        document.getElementById('correo-respondiendo').style.display = 'none';
        document.getElementById('correo-guardado').textContent = 'Borrador descartado';
    };
    function alEscribir() {
        localStorage.setItem(KEY, JSON.stringify({ t: Date.now(), d: datos() }));   // al momento, en este navegador
        document.getElementById('correo-guardado').textContent = 'Guardando…';
        clearTimeout(t); t = setTimeout(function () { correoGuardar(false); }, 3000);   // y en el servidor a los 3 s
    }
    form.addEventListener('submit', function () { clearTimeout(t); localStorage.removeItem(KEY); });
    form.addEventListener('input', alEscribir);
    form.addEventListener('change', alEscribir);
    document.getElementById('correo-indicaciones').addEventListener('input', alEscribir);
    // Cualquier otro formulario de la página (p. ej. «Reanudar envíos») recarga: primero se guarda
    document.addEventListener('submit', function (e) { if (e.target !== form && (form.mensaje.value || form.asunto.value)) { correoGuardar(false); } }, true);
})();
function correoIA(ajuste) {
    var est = document.getElementById('correo-ia-estado'), cuerpo = document.getElementById('correo-mensaje');
    est.textContent = 'Leyendo el caso y redactando… (unos segundos)';
    var fd = new FormData();
    fd.append('responde_a', document.getElementById('correo-responde-a').value || '');
    fd.append('indicaciones', document.getElementById('correo-indicaciones').value || '');
    document.querySelectorAll('.correo-adjunto:checked').forEach(function (c) { fd.append('adjuntos[]', c.value); });
    if (ajuste) { fd.append('ajuste', ajuste); fd.append('borrador', cuerpo.value || ''); }
    fetch({!! json_encode(route('clients.correo.ia', $client)) !!}, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }, body: fd })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) {
            if (!x.ok || !x.j.cuerpo) { est.textContent = (x.j && (x.j.error || x.j.message)) || 'No se pudo redactar.'; return; }
            if (x.j.asunto) document.getElementById('correo-asunto').value = x.j.asunto;
            cuerpo.value = x.j.cuerpo; cuerpo.focus();
            if (window.correoGuardar) correoGuardar(false);
            est.textContent = '✓ Listo: revísalo y ajústalo antes de enviar.';
            document.getElementById('correo-ia-otra').style.display = ''; document.getElementById('correo-ia-corto').style.display = '';
        })
        .catch(function () { est.textContent = 'No se pudo redactar. Intenta de nuevo.'; });
}
function correoResponder(id, asunto) {
    var f = document.getElementById('correo-form'); f.open = true;
    document.getElementById('correo-responde-a').value = id;
    document.getElementById('correo-respondiendo').style.display = 'block';
    document.getElementById('correo-asunto').value = asunto;
    var t = document.getElementById('correo-mensaje'); t.focus();
    if (window.correoGuardar) correoGuardar(false);
    f.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>
