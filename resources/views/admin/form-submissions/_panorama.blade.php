{{-- 📞 Modo llamada + «Panorama de tu caso» (PanoramaLegal, 2026-12-21, docs/funcionalidades/panorama-legal.md).
     Se llena mientras hablas (guarda solo), y al cerrar la llamada: Ver PDF → enviar por WhatsApp o correo.
     Lo de la familia y los papeles es la MISMA Ruta de la herencia. Cotización: solo interna, nunca en el PDF. --}}
@php
    $P = \App\Support\PanoramaLegal::class;
    $pg = $P::guardado($lead);
    $pd = $P::datos($lead);
    $ptipo = $P::tipo($lead);
    $pcamino = $P::camino($pd);
    $pval = $P::validado($ptipo);
    $esAdmin = in_array(auth()->user()?->role, ['admin', 'super_admin'], true);
    $grupos = [
        'El caso' => ['sucesiones' => $P::PREGUNTAS['sucesiones'], 'testamento' => \App\Support\RutaHerencia::DATOS['testamento'], 'fallecio' => \App\Support\RutaHerencia::DATOS['fallecio'], 'escritura_nombre' => $P::PREGUNTAS['escritura_nombre'], 'escritura' => \App\Support\RutaHerencia::DATOS['escritura']],
        'La familia' => ['herederos' => \App\Support\RutaHerencia::DATOS['herederos'], 'conyuge' => \App\Support\RutaHerencia::DATOS['conyuge'], 'regimen' => $P::PREGUNTAS['regimen'], 'heredero_fallecido' => $P::PREGUNTAS['heredero_fallecido'], 'discapacidad' => \App\Support\RutaHerencia::DATOS['discapacidad']],
        'Notario o juicio' => ['mayores' => \App\Support\RutaHerencia::DATOS['mayores'], 'de_acuerdo' => \App\Support\RutaHerencia::DATOS['de_acuerdo'], 'albacea' => \App\Support\RutaHerencia::DATOS['albacea']],
        'Qué quieren' => ['objetivo' => $P::PREGUNTAS['objetivo']],
    ];
    $sel = 'width:100%;font-size:.78rem;padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;background:#fff;';
    $caminoTxt = ['notario' => 'Ante notario', 'juicio' => 'En juicio', 'por_confirmar' => 'Por confirmar'];
@endphp
<details id="panorama" class="ui-card" style="margin-bottom:1rem;background:#fff;border:1px solid #c7d2fe;border-radius:12px;" @if(! empty($pg)) open @endif>
    <summary style="cursor:pointer;padding:.75rem 1rem;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
        <strong style="color:#3730a3;">📞 Modo llamada · Panorama de su caso</strong>
        <span style="font-size:.78rem;color:var(--text-muted);">Llénalo mientras hablan y al cerrar: «te mando el panorama de tu caso».</span>
        @if(! empty($pg['enviado_at']))<span style="font-size:.74rem;color:#15803d;font-weight:600;">✓ enviado {{ \Carbon\Carbon::parse($pg['enviado_at'])->locale('es')->isoFormat('D MMM') }}</span>@endif
    </summary>
    <form id="panorama-form" data-url="{{ route('admin.form-submissions.panorama', $lead) }}" onsubmit="return false" style="padding:0 1rem 1rem;display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:1rem;">
        {{-- Izquierda: lo que se pregunta --}}
        <div>
            <label style="display:block;font-size:.78rem;font-weight:600;margin-bottom:.5rem;">Tipo de caso
                <select name="tipo" style="{{ $sel }}font-weight:600;">
                    <option value="">Automático ({{ $P::TIPOS[$ptipo] }})</option>
                    @foreach($P::TIPOS as $k => $t)<option value="{{ $k }}" @selected(($pg['tipo'] ?? null) === $k)>{{ $t }}</option>@endforeach
                </select>
            </label>
            @foreach($grupos as $titulo => $preguntas)
                <div style="font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#4f46e5;margin:.6rem 0 .3rem;">{{ $titulo }}</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.4rem;">
                    @foreach($preguntas as $k => $def)
                        <label style="display:block;font-size:.76rem;">{{ $def['dato'] }}
                            <select name="datos[{{ $k }}]" style="{{ $sel }}">
                                <option value="">— sin saber —</option>
                                @foreach($def['opciones'] as $v => $t)<option value="{{ $v }}" @selected(isset($pd[$k]) && (string) $pd[$k] === (string) $v)>{{ $t }}</option>@endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
            @endforeach
            <label style="display:block;font-size:.76rem;margin-top:.6rem;">📝 Notas de la llamada <span style="color:var(--text-muted);">(internas: no salen en el PDF)</span>
                <textarea name="notas" rows="4" style="{{ $sel }}font-family:inherit;" placeholder="Fechas de fallecimiento, quién es quién, qué le preocupa…">{{ $pg['notas'] ?? '' }}</textarea>
            </label>
        </div>

        {{-- Derecha: cómo va quedando el panorama --}}
        <div style="display:flex;flex-direction:column;gap:.6rem;">
            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:.6rem .75rem;font-size:.8rem;">
                <div style="font-size:.66rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#1d4ed8;">Así va su panorama</div>
                <div style="margin-top:.25rem;"><strong id="pan-tipo">{{ $P::TIPOS[$ptipo] }}</strong> · camino: <strong id="pan-camino">{{ $caminoTxt[$pcamino['clave']] }}</strong></div>
                <div id="pan-porque" style="color:var(--text-muted);font-size:.74rem;">{{ $pcamino['porque'] }}</div>
            </div>
            <label style="display:block;font-size:.76rem;">«Lo que nos contaste» <span style="color:var(--text-muted);">(sale en el PDF; vacío = automático)</span>
                <textarea name="resumen" rows="5" style="{{ $sel }}font-family:inherit;" placeholder="{{ $P::resumenAuto($lead) }}">{{ $pg['resumen'] ?? '' }}</textarea>
            </label>
            <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;">
                <a href="{{ route('admin.form-submissions.panorama.pdf', $lead) }}" target="_blank" class="btn btn-sm btn-outline" id="pan-ver">👁 Ver PDF</a>
                <span id="pan-guardado" style="font-size:.74rem;color:var(--text-muted);"></span>
            </div>
            <div id="pan-envio" style="border-top:1px solid #e5e7eb;padding-top:.55rem;">
                @if($pval)
                    <div style="font-size:.74rem;color:#15803d;margin-bottom:.35rem;">✓ Textos validados por Ana Laura</div>
                @else
                    <div style="font-size:.76rem;color:#b45309;margin-bottom:.35rem;">⚠ Los textos de «{{ $P::TIPOS[$ptipo] }}» son <strong>borrador</strong>: Ana Laura los revisa una vez (Ver PDF) antes de poder enviarlo.</div>
                @endif
                <div style="display:flex;gap:.4rem;flex-wrap:wrap;">
                    @if(\App\Support\LeadResumen::tel10($lead->phone))
                        <a href="{{ route('admin.form-submissions.panorama.whatsapp', $lead) }}" target="_blank" class="btn btn-sm" style="background:{{ $pval ? '#16a34a' : '#cbd5e1' }};color:#fff;{{ $pval ? '' : 'pointer-events:none;' }}">💬 Enviar por WhatsApp</a>
                    @endif
                    <button type="submit" form="pan-correo" class="btn btn-sm btn-outline" @disabled(! $pval)>✉️ Enviar por correo</button>
                </div>
                @if($esAdmin)
                    <button type="submit" form="pan-validar" class="btn btn-sm btn-outline" style="margin-top:.4rem;font-size:.72rem;">{{ $pval ? '↩ Regresar a revisión los textos de este tipo' : '✓ Validar los textos de «' . $P::TIPOS[$ptipo] . '» (Ana Laura)' }}</button>
                @endif
            </div>
            {{-- Interno: para medir cuánto cobrar por tipo de caso --}}
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:.55rem .7rem;font-size:.76rem;">
                <div style="font-weight:700;color:#92400e;margin-bottom:.3rem;">🔒 Cotización (interno, nunca sale al cliente)</div>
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
        <form id="pan-validar" method="POST" action="{{ route('admin.panorama.validar', $ptipo) }}">@csrf<input type="hidden" name="validado" value="{{ $pval ? 0 : 1 }}"></form>
    @endif
</details>
<script>
(function () {
    var f = document.getElementById('panorama-form'); if (!f) return;
    var t, estado = document.getElementById('pan-guardado'), camino = {!! json_encode($caminoTxt) !!}, tipos = {!! json_encode($P::TIPOS) !!};
    function guardar() {
        estado.textContent = 'Guardando…';
        return fetch(f.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': {!! json_encode(csrf_token()) !!}, 'Accept': 'application/json' }, body: new FormData(f) })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (j) {
                estado.textContent = '✓ Guardado';
                document.getElementById('pan-tipo').textContent = tipos[j.tipo] || j.tipo;
                document.getElementById('pan-camino').textContent = camino[j.camino.clave];
                document.getElementById('pan-porque').textContent = j.camino.porque;
                f.querySelector('[name=resumen]').placeholder = j.resumen_auto;
            })
            .catch(function () { estado.textContent = '⚠ No se guardó: revisa tu conexión'; });
    }
    f.addEventListener('change', function () { clearTimeout(t); t = setTimeout(guardar, 300); });
    f.addEventListener('input', function (e) { if (e.target.tagName === 'TEXTAREA' || e.target.type === 'text' || e.target.type === 'number') { clearTimeout(t); t = setTimeout(guardar, 1500); } });
    // Ver PDF: guarda antes de abrir para que salga lo último
    document.getElementById('pan-ver').addEventListener('click', function (e) {
        e.preventDefault(); clearTimeout(t);
        var w = window.open('about:blank', '_blank'), url = this.href + '?v=' + Date.now();
        guardar().then(function () { w.location = url; }, function () { w.location = url; });
    });
})();
</script>
