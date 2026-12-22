{{-- 📞 Modo llamada + «Panorama de tu caso» (PanoramaLegal, 2026-12-21, docs/funcionalidades/panorama-legal.md).
     Pensado para llamadas de Alejandro + Ana Laura con el cliente: los dos abren esta ficha y llenan a la vez.
     - Cada cambio guarda SOLO su campo (no pisa lo del otro) y cada 3 s se trae lo que marcó el otro (menos el campo
       que estás editando). Notas: cada quien las suyas. Herencia usa la MISMA Ruta de la herencia.
     - Cotización: interna; sale en el PDF solo cuando «Aceptó» (PanoramaLegal::honorarios).
     - ✨ Redactar con IA «Lo que nos contaste» y «Nuestra lectura» (PanoramaIA): propone, el equipo ajusta. --}}
@php
    $P = \App\Support\PanoramaLegal::class;
    $R = \App\Support\RutaHerencia::class;
    $pg = $P::guardado($lead);
    $pd = $P::datos($lead);
    $ptipo = $P::tipo($lead);
    $pcamino = $P::camino($pd);
    $pval = $P::validado($ptipo);
    $esAdmin = in_array(auth()->user()?->role, ['admin', 'super_admin'], true);
    $misNotas = $pg['notas_por'][auth()->id()] ?? '';
    $inm = \App\Support\InmuebleLead::get($lead);
    $grupos = [
        ['herencia', 'El caso', ['sucesiones' => $P::PREGUNTAS['sucesiones'], 'testamento' => $R::DATOS['testamento'], 'fallecio' => $R::DATOS['fallecio'], 'escritura_nombre' => $P::PREGUNTAS['escritura_nombre'], 'escritura' => $R::DATOS['escritura']]],
        ['herencia', 'La familia', ['herederos' => $R::DATOS['herederos'], 'conyuge' => $R::DATOS['conyuge'], 'regimen' => $P::PREGUNTAS['regimen'], 'heredero_fallecido' => $P::PREGUNTAS['heredero_fallecido'], 'discapacidad' => $R::DATOS['discapacidad']]],
        ['herencia', 'Notario o juicio', ['mayores' => $R::DATOS['mayores'], 'de_acuerdo' => $R::DATOS['de_acuerdo'], 'albacea' => $R::DATOS['albacea']]],
        ['herencia', 'Qué quieren', ['objetivo' => $P::PREGUNTAS['objetivo']]],
        ['juicio', 'El juicio', ['juicio_materia' => $P::PREGUNTAS['juicio_materia'], 'juicio_rol' => $P::PREGUNTAS['juicio_rol'], 'juicio_etapa' => $P::PREGUNTAS['juicio_etapa'], 'juicio_plazo' => 'fecha', 'juicio_abogado' => $P::PREGUNTAS['juicio_abogado']]],
        ['juicio', 'Su situación', ['juicio_viven' => $P::PREGUNTAS['juicio_viven'], 'juicio_titulo' => $P::PREGUNTAS['juicio_titulo'], 'juicio_expediente' => $P::PREGUNTAS['juicio_expediente']]],
        ['juicio', 'Qué quieren', ['juicio_objetivo' => $P::PREGUNTAS['juicio_objetivo']]],
    ];
    $familia = fn ($t) => $t === 'juicio' ? 'juicio' : 'herencia';
    $sel = 'width:100%;font-size:.78rem;padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;background:#fff;';
    $caminoTxt = ['notario' => 'Ante notario', 'juicio' => 'En juicio', 'por_confirmar' => 'Por confirmar'];
@endphp
<details id="panorama" style="margin-bottom:1rem;background:#fff;border:1px solid #c7d2fe;border-radius:12px;" @if($P::aplica($lead)) open @endif>
    <summary style="cursor:pointer;padding:.75rem 1rem;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
        <strong style="color:#3730a3;">📞 Modo llamada · Panorama de su caso</strong>
        <span style="font-size:.78rem;color:var(--text-muted);">Para llamadas de orientación legal: llénenlo mientras hablan (pueden estar los dos a la vez) y al cerrar: «te mando el panorama de tu caso».</span>
        @if(! empty($pg['enviado_at']))<span style="font-size:.74rem;color:#15803d;font-weight:600;">✓ enviado {{ \Carbon\Carbon::parse($pg['enviado_at'])->locale('es')->isoFormat('D MMM') }}</span>@endif
    </summary>
    <div id="pan-presentes" style="display:none;margin:0 1rem .6rem;padding:.4rem .65rem;border-radius:8px;background:#f0fdf4;border:1px solid #bbf7d0;font-size:.78rem;color:#166534;"></div>
    <form id="panorama-form" data-url="{{ route('admin.form-submissions.panorama', $lead) }}" data-redactar="{{ route('admin.form-submissions.panorama.redactar', $lead) }}" data-estado="{{ route('admin.form-submissions.panorama.estado', $lead) }}" onsubmit="return false" style="padding:0 1rem 1rem;display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:1rem;">
        {{-- Izquierda: lo que se pregunta --}}
        <div>
            <label style="display:block;font-size:.78rem;font-weight:600;margin-bottom:.5rem;">Tipo de caso
                <select name="tipo" style="{{ $sel }}font-weight:600;">
                    <option value="">{{ $R::aplica($lead) ? 'Automático (herencia: según lo que marquen)' : '— elige el tipo de caso —' }}</option>
                    @foreach($P::TIPOS as $k => $t)<option value="{{ $k }}" @selected(($pg['tipo'] ?? null) === $k)>{{ $t }}</option>@endforeach
                </select>
            </label>
            {{-- 🏠 Dónde está el inmueble (todos los casos): dirección exacta o cuenta catastral → SEDUVI --}}
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:.55rem .65rem;margin:.2rem 0 .3rem;">
                <div style="font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#4f46e5;margin-bottom:.3rem;">🏠 El inmueble <span style="font-weight:600;text-transform:none;letter-spacing:0;color:var(--text-muted);">· de preferencia la dirección exacta, para revisarlo en SEDUVI</span></div>
                <div style="display:grid;grid-template-columns:2fr 1.2fr 1.3fr;gap:.4rem;">
                    <label style="font-size:.76rem;">Calle y número<input type="text" name="inmueble[calle_numero]" value="{{ $inm['calle_numero'] ?? '' }}" placeholder="Ej. Av. Cuitláhuac 123" style="{{ $sel }}"></label>
                    <label style="font-size:.76rem;">Colonia<input type="text" name="inmueble[colonia]" value="{{ $inm['colonia'] ?? '' }}" style="{{ $sel }}"></label>
                    <label style="font-size:.76rem;">Alcaldía
                        <select name="inmueble[alcaldia]" style="{{ $sel }}"><option value="">— sin saber —</option>@foreach(\App\Support\InmuebleLead::ALCALDIAS as $a)<option value="{{ $a }}" @selected(($inm['alcaldia'] ?? '') === $a)>{{ $a }}</option>@endforeach</select>
                    </label>
                    <label style="font-size:.76rem;">Tipo
                        <select name="inmueble[tipo]" style="{{ $sel }}"><option value="">—</option>@foreach(\App\Support\InmuebleLead::TIPOS as $k => $t)<option value="{{ $k }}" @selected(($inm['tipo'] ?? '') === $k)>{{ $t }}</option>@endforeach</select>
                    </label>
                    <label style="font-size:.76rem;grid-column:span 2;">Cuenta catastral <span style="color:var(--text-muted);">(boleta del predial; fuera de BJ es la que sirve para SEDUVI)</span><input type="text" name="inmueble[cuenta]" value="{{ $inm['cuenta'] ?? '' }}" placeholder="000_000_00" style="{{ $sel }}"></label>
                </div>
                <div style="display:flex;gap:.5rem;align-items:center;margin-top:.4rem;flex-wrap:wrap;">
                    <button type="button" class="btn btn-sm btn-outline" id="pan-seduvi" data-url="{{ route('admin.form-submissions.panorama.seduvi', $lead) }}">🔎 Consultar SEDUVI</button>
                    <span id="pan-seduvi-res" style="font-size:.76rem;color:#166534;"></span>
                </div>
            </div>
            @foreach($grupos as [$para, $titulo, $preguntas])
                <div data-para="{{ $para }}" style="{{ $ptipo && $familia($ptipo) === $para ? '' : 'display:none;' }}">
                    <div style="font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#4f46e5;margin:.6rem 0 .3rem;">{{ $titulo }}</div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.4rem;">
                        @foreach($preguntas as $k => $def)
                            @if($def === 'fecha')
                                <label style="display:block;font-size:.76rem;">📅 {{ $P::FECHAS[$k] }}
                                    <input type="date" name="datos[{{ $k }}]" value="{{ $pd[$k] ?? '' }}" style="{{ $sel }}">
                                </label>
                            @else
                                <label style="display:block;font-size:.76rem;">{{ $def['dato'] }}
                                    <select name="datos[{{ $k }}]" style="{{ $sel }}">
                                        <option value="">— sin saber —</option>
                                        @foreach($def['opciones'] as $v => $t)<option value="{{ $v }}" @selected(isset($pd[$k]) && (string) $pd[$k] === (string) $v)>{{ $t }}</option>@endforeach
                                    </select>
                                </label>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
            <label style="display:block;font-size:.76rem;margin-top:.7rem;">📝 Mis notas de la llamada <span style="color:var(--text-muted);">(internas; cada quien las suyas)</span>
                <textarea name="notas_mias" rows="4" style="{{ $sel }}font-family:inherit;" placeholder="Fechas, quién es quién, qué le preocupa…">{{ $misNotas }}</textarea>
            </label>
            <div id="pan-otras-notas"></div>
        </div>

        {{-- Derecha: cómo va quedando el panorama --}}
        <div style="display:flex;flex-direction:column;gap:.6rem;">
            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:.6rem .75rem;font-size:.8rem;">
                <div style="font-size:.66rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#1d4ed8;">Así va su panorama</div>
                <div style="margin-top:.25rem;"><strong id="pan-tipo">{{ $ptipo ? $P::TIPOS[$ptipo] : 'Elige el tipo de caso' }}</strong><span id="pan-camino-wrap" style="{{ $ptipo && $ptipo !== 'juicio' && $ptipo !== 'regularizacion' ? '' : 'display:none;' }}"> · camino: <strong id="pan-camino">{{ $caminoTxt[$pcamino['clave']] }}</strong></span></div>
                <div id="pan-porque" style="color:var(--text-muted);font-size:.74rem;{{ $ptipo && $ptipo !== 'juicio' && $ptipo !== 'regularizacion' ? '' : 'display:none;' }}">{{ $pcamino['porque'] }}</div>
                <div id="pan-plazo" style="display:none;margin-top:.3rem;font-weight:700;color:#b91c1c;"></div>
            </div>
            <label style="display:block;font-size:.76rem;">«Lo que nos contaste» <span style="color:var(--text-muted);">(sale en el PDF; vacío = automático)</span> <button type="button" class="btn btn-sm btn-outline pan-ia" data-campo="resumen" style="font-size:.7rem;padding:.1rem .45rem;">✨ Redactar con IA</button>
                <textarea name="resumen" rows="4" style="{{ $sel }}font-family:inherit;" placeholder="{{ $P::resumenAuto($lead) }}">{{ $pg['resumen'] ?? '' }}</textarea>
            </label>
            <label style="display:block;font-size:.76rem;">⚖️ «Nuestra lectura de tu caso» <span style="color:var(--text-muted);">(la revisa Ana Laura; sale en el PDF)</span> <button type="button" class="btn btn-sm btn-outline pan-ia" data-campo="analisis" style="font-size:.7rem;padding:.1rem .45rem;">✨ Redactar con IA</button>
                <textarea name="analisis" rows="4" style="{{ $sel }}font-family:inherit;" placeholder="Qué vemos, qué opciones tiene y qué haríamos primero.">{{ $pg['analisis'] ?? '' }}</textarea>
            </label>
            <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;">
                <a href="{{ route('admin.form-submissions.panorama.pdf', $lead) }}" target="_blank" class="btn btn-sm btn-outline" id="pan-ver" style="{{ $ptipo ? '' : 'display:none;' }}">👁 Ver PDF</a>
                <span id="pan-guardado" style="font-size:.74rem;color:var(--text-muted);"></span>
            </div>
            <div style="border-top:1px solid #e5e7eb;padding-top:.55rem;">
                <div id="pan-validado" style="font-size:.76rem;margin-bottom:.35rem;"></div>
                <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                    @if(\App\Support\LeadResumen::tel10($lead->phone))
                        <a href="{{ route('admin.form-submissions.panorama.whatsapp', $lead) }}" target="_blank" class="btn btn-sm" id="pan-wa" style="color:#fff;">💬 Enviar por WhatsApp</a>
                    @endif
                    <button type="submit" form="pan-correo" class="btn btn-sm btn-outline" id="pan-mail">✉️ Enviar por correo</button>
                </div>
                @if($esAdmin)
                    <div id="pan-validar-wrap" style="margin-top:.4rem;"><button type="submit" form="pan-validar" class="btn btn-sm btn-outline" style="font-size:.72rem;" id="pan-validar-btn"></button></div>
                @endif
            </div>
            {{-- Interno: para medir cuánto cobrar por tipo de caso --}}
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:.55rem .7rem;font-size:.76rem;">
                <div style="font-weight:700;color:#92400e;margin-bottom:.3rem;">🔒 Cotización <span style="font-weight:500;">(interna; sale en el PDF solo cuando «Aceptó», como $10,000)</span></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem;">
                    <label>Le cotizamos ($)<input type="number" name="cotizado" min="0" step="100" value="{{ $pg['cotizado'] ?? '' }}" style="{{ $sel }}"></label>
                    <label>¿Qué dijo?
                        <select name="cotizacion_estado" style="{{ $sel }}"><option value="">—</option>@foreach($P::ESTADOS_COTIZACION as $k => $t)<option value="{{ $k }}" @selected(($pg['cotizacion_estado'] ?? null) === $k)>{{ $t }}</option>@endforeach</select>
                    </label>
                </div>
                <input type="text" name="cotizacion_nota" value="{{ $pg['cotizacion_nota'] ?? '' }}" placeholder="Qué incluye o por qué ese monto" style="{{ $sel }}margin-top:.35rem;">
            </div>
        </div>
    </form>
    <form id="pan-correo" method="POST" action="{{ route('admin.form-submissions.panorama.correo', $lead) }}">@csrf</form>
    @if($esAdmin)
        <form id="pan-validar" method="POST" data-base="{{ route('admin.panorama.validar', '__T__') }}" action="#">@csrf<input type="hidden" name="validado" value="1"></form>
    @endif
</details>
<script>
(function () {
    var f = document.getElementById('panorama-form'); if (!f) return;
    var caja = document.getElementById('panorama'), csrf = {!! json_encode(csrf_token()) !!};
    var caminoTxt = {!! json_encode($caminoTxt) !!}, tipos = {!! json_encode($P::TIPOS) !!}, esAdmin = {!! json_encode($esAdmin) !!};
    var pendientes = {}, timers = {}, $ = function (id) { return document.getElementById(id); };
    var estado = {!! json_encode($P::estado($lead, auth()->user())) !!};

    function valorDe(name, e) {
        if (name === 'tipo') return e.tipo_guardado || '';
        var m = name.match(/^datos\[(.+)\]$/); if (m) return e.datos[m[1]] != null ? String(e.datos[m[1]]) : '';
        m = name.match(/^inmueble\[(.+)\]$/); if (m) return e.inmueble && e.inmueble[m[1]] != null ? String(e.inmueble[m[1]]) : '';
        return e[name] != null ? String(e[name]) : null;   // notas_mias no viene: es solo tuya
    }
    function pintar(e, desdeServidor) {
        estado = e;
        // campos que cambió el otro (nunca el que estás editando ni uno que aún no se guarda)
        if (desdeServidor) Array.prototype.forEach.call(f.elements, function (el) {
            if (!el.name || el === document.activeElement || pendientes[el.name]) return;
            var v = valorDe(el.name, e); if (v === null || el.value === v) return;
            el.value = v; el.style.transition = 'background 1.5s'; el.style.background = '#fef9c3';
            setTimeout(function () { el.style.background = '#fff'; }, 1500);
        });
        var fam = e.tipo === 'juicio' ? 'juicio' : (e.tipo ? 'herencia' : null);
        f.querySelectorAll('[data-para]').forEach(function (g) { g.style.display = g.dataset.para === fam ? '' : 'none'; });
        $('pan-tipo').textContent = e.tipo_texto;
        var conCamino = e.tipo && e.tipo !== 'juicio' && e.tipo !== 'regularizacion';
        $('pan-camino-wrap').style.display = conCamino ? '' : 'none'; $('pan-porque').style.display = conCamino ? '' : 'none';
        $('pan-camino').textContent = caminoTxt[e.camino.clave]; $('pan-porque').textContent = e.camino.porque;
        var pl = $('pan-plazo');
        if (e.tipo === 'juicio' && e.dias_plazo !== null) { pl.style.display = ''; pl.textContent = e.dias_plazo < 0 ? '⚠ La fecha del juicio ya pasó: confírmenla' : (e.dias_plazo <= 15 ? '⏰ Su próxima fecha es en ' + e.dias_plazo + ' días' : 'Próxima fecha en ' + e.dias_plazo + ' días'); pl.style.color = e.dias_plazo <= 15 ? '#b91c1c' : '#475569'; }
        else pl.style.display = 'none';
        f.querySelector('[name=resumen]').placeholder = e.resumen_auto || '';
        $('pan-ver').style.display = e.tipo ? '' : 'none';
        // envío y validación
        var ok = !!(e.tipo && e.validado), wa = $('pan-wa'), mail = $('pan-mail');
        $('pan-validado').innerHTML = !e.tipo ? '' : (ok ? '<span style="color:#15803d">✓ Textos de «' + tipos[e.tipo] + '» validados por Ana Laura</span>'
            : '<span style="color:#b45309">⚠ Los textos de «' + tipos[e.tipo] + '» son <strong>borrador</strong>: Ana Laura los revisa una vez (Ver PDF) antes de poder enviarlo.</span>');
        if (wa) { wa.style.background = ok ? '#16a34a' : '#cbd5e1'; wa.style.pointerEvents = ok ? '' : 'none'; }
        mail.disabled = !ok;
        var fv = $('pan-validar');
        if (fv) { $('pan-validar-wrap').style.display = e.tipo ? '' : 'none'; if (e.tipo) { fv.action = fv.dataset.base.replace('__T__', e.tipo); fv.validado.value = e.validado ? 0 : 1;
            $('pan-validar-btn').textContent = e.validado ? '↩ Regresar a revisión los textos de este tipo' : '✓ Validar los textos de «' + tipos[e.tipo] + '» (Ana Laura)'; } }
        // quién más está y qué cambió
        var p = $('pan-presentes');
        if (e.presentes.length || e.ultimo) {
            p.style.display = '';
            p.textContent = (e.presentes.length ? '👀 ' + e.presentes.join(' y ') + (e.presentes.length > 1 ? ' también están' : ' también está') + ' en esta ficha' : '')
                + (e.ultimo ? (e.presentes.length ? ' · ' : '') + e.ultimo.quien + ' cambió «' + e.ultimo.campo + '» hace ' + e.ultimo.hace : '');
        } else p.style.display = 'none';
        var sr = $('pan-seduvi-res');
        if (e.seduvi) { sr.style.color = '#166534'; sr.innerHTML = ''; sr.appendChild(document.createTextNode('✓ ' + e.seduvi + ' '));
            if (e.seduvi_liga) { var a = document.createElement('a'); a.href = e.seduvi_liga; a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'ver ficha'; sr.appendChild(a); } }
        else if (!sr.dataset.msg) sr.textContent = '';
        $('pan-otras-notas').innerHTML = e.notas.map(function (n) {
            var d = document.createElement('div'); d.textContent = n.texto;
            return '<div style="margin-top:.5rem;font-size:.76rem;"><strong>📝 Notas de ' + n.quien.replace(/</g, '') + '</strong><div style="white-space:pre-line;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:.35rem .5rem;margin-top:.2rem;">' + d.innerHTML + '</div></div>';
        }).join('');
    }
    function guardar(el) {
        var fd = new FormData(); fd.append(el.name, el.value);
        $('pan-guardado').textContent = 'Guardando…';
        return fetch(f.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (e) { delete pendientes[el.name]; $('pan-guardado').textContent = '✓ Guardado'; pintar(e, false); })
            .catch(function () { $('pan-guardado').textContent = '⚠ No se guardó: revisa tu conexión'; });
    }
    function programar(el, ms) { pendientes[el.name] = true; clearTimeout(timers[el.name]); timers[el.name] = setTimeout(function () { guardar(el); }, ms); }
    f.addEventListener('change', function (ev) { if (ev.target.name) programar(ev.target, 200); });
    f.addEventListener('input', function (ev) { var t = ev.target; if (t.name && (t.tagName === 'TEXTAREA' || t.type === 'text' || t.type === 'number')) programar(t, 1200); });
    // Cada 3 s, si la caja está abierta y la pestaña visible: lo que marcó el otro
    setInterval(function () {
        if (!caja.open || document.hidden) return;
        fetch(f.dataset.estado, { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.ok ? r.json() : null; }).then(function (e) { if (e) pintar(e, true); }).catch(function () {});
    }, 3000);
    // 🔎 SEDUVI: primero guarda lo pendiente del inmueble
    $('pan-seduvi').addEventListener('click', function () {
        var b = this, sr = $('pan-seduvi-res');
        var ps = Object.keys(pendientes).map(function (n) { clearTimeout(timers[n]); return guardar(f.elements[n]); });
        b.disabled = true; sr.style.color = 'var(--text-muted)'; sr.textContent = 'Consultando SEDUVI…'; sr.dataset.msg = '1';
        Promise.all(ps).then(function () {
            return fetch(b.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
        }).then(function (r) { return r.json(); }).then(function (j) {
            b.disabled = false; delete sr.dataset.msg;
            if (j.ok) pintar(j, false); else { sr.style.color = '#b45309'; sr.textContent = '⚠ ' + j.msg; sr.dataset.msg = '1'; }
        }).catch(function () { b.disabled = false; sr.style.color = '#b45309'; sr.textContent = '⚠ No se pudo consultar. Intenta de nuevo.'; });
    });
    // ✨ Redactar con IA: primero guarda lo pendiente (para que lea lo último), pone el texto en el cuadro y lo guarda
    f.querySelectorAll('.pan-ia').forEach(function (b) {
        b.addEventListener('click', function (ev) {
            ev.preventDefault();
            var ta = f.querySelector('[name=' + b.dataset.campo + ']'), antes = b.textContent;
            if (ta.value.trim() && !window.confirm('Ya hay texto en este cuadro. ¿Lo reemplazo con la versión de la IA?')) return;
            var ps = Object.keys(pendientes).map(function (n) { clearTimeout(timers[n]); return guardar(f.elements[n]); });
            b.disabled = true; b.textContent = '✨ Redactando…';
            Promise.all(ps).then(function () {
                var fd = new FormData(); fd.append('campo', b.dataset.campo);
                return fetch(f.dataset.redactar, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd });
            }).then(function (r) { return r.json(); }).then(function (j) {
                b.disabled = false; b.textContent = antes;
                if (!j.ok) { $('pan-guardado').textContent = '⚠ ' + (j.msg || 'No se pudo redactar'); return; }
                ta.value = j.texto; ta.style.background = '#fef9c3'; setTimeout(function () { ta.style.background = '#fff'; }, 1500);
                pendientes[ta.name] = true; guardar(ta);   // que la consulta de cada 3 s no lo regrese antes de guardarse
            }).catch(function () { b.disabled = false; b.textContent = antes; $('pan-guardado').textContent = '⚠ No se pudo redactar. Intenta de nuevo.'; });
        });
    });
    // Ver PDF: primero guarda lo pendiente
    $('pan-ver').addEventListener('click', function (ev) {
        ev.preventDefault();
        var w = window.open('about:blank', '_blank'), url = this.href + '?v=' + Date.now();
        var ps = Object.keys(pendientes).map(function (n) { clearTimeout(timers[n]); return guardar(f.elements[n]); });
        Promise.all(ps).then(function () { w.location = url; });
    });
    pintar(estado, false);
})();
</script>
