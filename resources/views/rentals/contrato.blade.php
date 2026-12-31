@extends('layouts.app-sidebar')
@section('title', $fuente->titulo())

{{-- Armar contrato (2026-12-27, docs/funcionalidades/contrato-arrendamiento-2027.md): el contrato en vivo al centro y
     en el panel todos los datos que necesita, por persona, que se guardan solos. Clic en un dato del contrato = su
     campo; foco en un campo = sus apariciones en el contrato. --}}
@section('content')
@php
    $contrato = $vista['contrato'];
    $version = $contrato?->currentVersion;
    $rutas = $fuente->rutas();
@endphp

<div class="ac-top">
    <div>
        <a href="{{ $fuente->volverUrl() }}" class="ac-volver">{{ $rutas['volver_txt'] }}</a>
        <h1 class="ac-h1">{{ $fuente->titulo() }}</h1>
        <div class="ac-sub">{{ $fuente->subtitulo() }} · {{ $vista['plantilla']?->name ?? 'Sin plantilla activa' }}</div>
    </div>
    <div class="ac-acciones">
        @if($vista['desfasado'])
        <form method="POST" action="{{ $rutas['rearmar'] }}" onsubmit="return confirm('Se vuelven a tomar las cláusulas de la plantilla y se pierden los cambios hechos a mano en este contrato (las versiones ya generadas se quedan). ¿Seguir?')">
            @csrf <button class="btn btn-outline btn-sm">↻ Rearmar desde la plantilla</button>
        </form>
        @endif
        @if($contrato && isset($rutas['plantilla']) && $fuente->sujeto()->guarantee_type && $fuente->sujeto()->guarantee_type !== 'deposito')
        @php $casoNombre = $fuente->sujeto()->guarantee_type_label; $yaHay = \App\Support\Contratos\PlantillaPorCaso::de($fuente->sujeto()->guarantee_type); @endphp
        <form method="POST" action="{{ $rutas['plantilla'] }}" onsubmit="return confirm('{{ $yaHay ? 'Se reemplaza la plantilla de «' . $casoNombre . '» con las cláusulas de este contrato.' : 'Las cláusulas de este contrato quedan como la plantilla de «' . $casoNombre . '».' }} Los próximos tratos con esa garantía arrancan de ella. ¿Seguir?')">
            @csrf <button class="btn btn-outline btn-sm" title="Los próximos tratos con «{{ $casoNombre }}» arrancan de este contrato">💾 {{ $yaHay ? 'Actualizar' : 'Guardar como' }} plantilla de «{{ $casoNombre }}»</button>
        </form>
        @endif
        @if($contrato)
        <a href="{{ route('contracts.revision-legal', $contrato) }}" class="btn btn-outline btn-sm">📝 Word para revisión legal</a>
        <a href="{{ route('contracts.edit-document', $contrato) }}" class="btn btn-outline btn-sm">✎ Editar texto de cláusulas</a>
        @if($version)<a href="{{ route('contracts.versions.pdf', [$contrato->id, $version->id]) }}" target="_blank" title="El PDF tal como se imprime: portada, hojas numeradas y rúbricas" class="btn btn-outline btn-sm">📄 PDF v{{ $version->version_number }} {{ $version->es_borrador ? '· borrador' : (str_contains((string) $version->generation_note, 'para firma') ? '· para firma' : '') }}</a>@endif
        @endif
        @if($contrato)
        {{-- Borrador con marca de agua para revisar; la versión para firma sale limpia (2026-12-29) --}}
        <form method="POST" action="{{ $rutas['generar'] }}">
            @csrf
            <button class="btn btn-outline btn-sm" id="ac-generar" title="Con la marca «BORRADOR» en cada hoja, para revisar y mandar a revisión">Generar borrador de revisión</button>
        </form>
        <form method="POST" action="{{ $rutas['generar'] }}" onsubmit="return confirm('Se genera la versión limpia, sin marca de agua, para imprimir y firmar. ¿Ya está revisada?')">
            @csrf <input type="hidden" name="para_firma" value="1">
            <button class="btn btn-primary btn-sm">🖊 Generar versión para firma</button>
        </form>
        @else
        {{-- Sin contrato todavía (2026-12-30): los botones se ven, apagados, para que se entienda qué sigue --}}
        <span class="btn btn-outline btn-sm" style="opacity:.45;cursor:not-allowed;" title="Primero genera el contrato">📝 Word para revisión legal</span>
        <span class="btn btn-outline btn-sm" style="opacity:.45;cursor:not-allowed;" title="Primero genera el contrato">✎ Editar texto de cláusulas</span>
        <form method="POST" action="{{ $rutas['generar'] }}">
            @csrf
            <button class="btn btn-primary btn-sm" id="ac-generar" title="Crea el borrador de revisión con la marca «BORRADOR»; no se manda a nadie">Generar contrato (borrador)</button>
        </form>
        @endif
    </div>
</div>

@if(! $contrato)
<div style="display:flex;align-items:center;gap:.75rem;background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:.6rem .9rem;margin:0 0 .75rem;font-size:.85rem;">
    <span style="flex:1;">👉 Este contrato todavía no se ha generado. Pulsa <strong>Generar contrato (borrador)</strong>: crea el borrador de revisión (con la marca «BORRADOR», no se manda a nadie) y se activan <strong>Editar texto de cláusulas</strong>, el <strong>Word para revisión legal</strong> y el PDF. Lo que falte lo puedes seguir llenando después.</span>
</div>
@endif

@if($contrato && ! \App\Support\Contratos\DeslindeHdv::validada() && $contrato->clauses->contains(fn($c) => str_contains((string) $c->body, \App\Support\Contratos\DeslindeHdv::MARCA)))
<div style="display:flex;align-items:center;gap:.75rem;background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:.6rem .9rem;margin:0 0 .75rem;font-size:.85rem;">
    <span style="flex:1;">⚖️ <strong>«Intermediación y deslinde de Home del Valle»</strong> es borrador para la revisión de la abogada (va en la hoja «Qué revisar» del Word). Hasta validarla, solo se genera el borrador de revisión.</span>
    @if(auth()->user()?->role === 'admin')
    <form method="POST" action="{{ route('contratos.deslinde.validar') }}" onsubmit="return confirm('¿La abogada ya revisó y aprobó el texto de la cláusula de deslinde? Vale para todos los contratos.')">@csrf<button class="btn btn-outline btn-sm">✓ La abogada ya la validó</button></form>
    @endif
</div>
@endif

@if($contrato && ! \App\Support\Contratos\PromesaInfonavit::validada() && $contrato->clauses->contains(fn($c) => str_contains((string) $c->body, \App\Support\Contratos\PromesaInfonavit::MARCA)))
<div style="display:flex;align-items:center;gap:.75rem;background:#FFFBEB;border:1px solid #FDE68A;border-radius:8px;padding:.6rem .9rem;margin:0 0 .75rem;font-size:.85rem;">
    <span style="flex:1;">⚖️ Las cláusulas de <strong>compra con crédito Infonavit</strong> (avalúo, trámite del crédito, documentos del vendedor) son borrador para la revisión de la abogada (van en la hoja «Qué revisar» del Word). Hasta validarlas, solo se genera el borrador de revisión.</span>
    @if(auth()->user()?->role === 'admin')
    <form method="POST" action="{{ route('contratos.infonavit.validar') }}" onsubmit="return confirm('¿La abogada ya revisó y aprobó las cláusulas de compra con crédito Infonavit? Vale para todas las promesas.')">@csrf<button class="btn btn-outline btn-sm">✓ La abogada ya las validó</button></form>
    @endif
</div>
@endif

<div class="ac-avance">
    <div class="ac-barra"><div class="ac-barra-in" id="ac-barra" style="width:{{ $avance['pct'] }}%"></div></div>
    <div class="ac-avance-t"><strong id="ac-listos">{{ $avance['listos'] }}</strong> de <strong id="ac-total">{{ $avance['total'] }}</strong> datos obligatorios
        <span id="ac-estado">{{ $avance['pct'] >= 100 ? '· ¡Listo para generar!' : '' }}</span></div>
    <button type="button" class="ac-sig" id="ac-siguiente">Siguiente dato que falta →</button>
    <label class="ac-switch"><input type="checkbox" id="ac-simple"> Ver en palabras simples</label>
</div>

<div class="ac-grid">
    <main class="ac-doc" id="ac-doc">
        @include('rentals._contrato_vista', ['vista' => $vista])
    </main>

    <aside class="ac-panel">
        <div class="ac-tabs">
            <button type="button" class="ac-tab activa" data-tab="datos">Datos</button>
            <button type="button" class="ac-tab" data-tab="revisar">Qué revisar @if($revision)<span class="ac-n">{{ count($revision['preguntas']) }}</span>@endif</button>
        </div>

        <div class="ac-pane" data-pane="datos">
            <label class="ac-solo"><input type="checkbox" id="ac-solo"> Solo lo que falta</label>
            @foreach($grupos as $g)
            <details class="ac-g" data-grupo="{{ $g['clave'] }}" @if($g['listos'] < $g['total']) open @endif>
                <summary>
                    <span class="ac-g-ic">{{ $g['icono'] }}</span>
                    <span class="ac-g-t">{{ $g['titulo'] }}<small>{{ $g['nombre'] }}</small></span>
                    <span class="ac-g-n {{ $g['listos'] >= $g['total'] ? 'ok' : '' }}" data-cuenta="{{ $g['clave'] }}">{{ $g['listos'] }}/{{ $g['total'] }}</span>
                </summary>
                @if(empty($g['campos']))
                    <p class="ac-vacio">Todavía no hay {{ mb_strtolower($g['titulo']) }} en este trato.</p>
                @endif
                @foreach($g['campos'] as $c)
                <div class="ac-f {{ $c['lleno'] ? 'lleno' : '' }} {{ $c['requerido'] ? 'req' : '' }}" data-campo="{{ $c['id'] }}">
                    <label for="f-{{ $c['id'] }}">{{ $c['etiqueta'] }}@if($c['requerido'])<b>*</b>@endif <span class="ac-st"></span></label>
                    @if($c['tipo'] === 'info')
                        <div class="ac-info {{ $c['lleno'] ? '' : 'falta' }}">{{ $c['valor'] ?? ($c['ayuda'] ?? 'Falta') }}</div>
                    @elseif($c['tipo'] === 'select')
                        <select id="f-{{ $c['id'] }}" class="form-select ac-in" data-id="{{ $c['id'] }}">
                            <option value="">—</option>
                            @foreach($c['opciones'] as $k => $v)<option value="{{ $k }}" @selected((string) $c['valor'] === (string) $k)>{{ $v }}</option>@endforeach
                        </select>
                    @else
                        <input id="f-{{ $c['id'] }}" class="form-input ac-in" data-id="{{ $c['id'] }}" value="{{ $c['valor'] }}"
                               type="{{ match($c['tipo']) { 'fecha' => 'date', 'email' => 'email', 'tel' => 'tel', 'entero', 'dinero' => 'number', default => 'text' } }}"
                               @if($c['tipo'] === 'dinero') step="0.01" min="0" @endif
                               @if(in_array($c['tipo'], ['curp', 'rfc'], true)) style="text-transform:uppercase" maxlength="18" @endif
                               @if($c['tipo'] === 'clabe') inputmode="numeric" maxlength="18" @endif
                               @if($c['tipo'] === 'cp') inputmode="numeric" maxlength="5" @endif
                               placeholder="{{ $c['ayuda'] ?? '' }}">
                    @endif
                    @if(! $c['lleno'] && isset($sugerencias[$c['id']]))
                        <button type="button" class="ac-sug" data-para="{{ $c['id'] }}" data-valor="{{ $sugerencias[$c['id']]['valor'] }}">✨ De {{ $sugerencias[$c['id']]['de'] }}: <strong>{{ $sugerencias[$c['id']]['valor'] }}</strong> · Usar</button>
                    @endif
                    <div class="ac-err"></div>
                </div>
                @endforeach
                @if($g['ficha'])<a href="{{ $g['ficha'] }}" class="ac-ficha" target="_blank">Abrir {{ in_array($g['clave'], ['rental', 'operation'], true) ? 'el trato' : 'la ficha' }} ↗</a>@endif
            </details>
            @endforeach
        </div>

        <div class="ac-pane" data-pane="revisar" hidden>
            @if($revision)
                @if($revision['faltan'])
                <div class="ac-bloque"><div class="ac-bloque-t">Le faltan al contrato</div>
                    <ul>@foreach($revision['faltan'] as $f)<li>{{ $f }}</li>@endforeach</ul></div>
                @endif
                <div class="ac-bloque"><div class="ac-bloque-t">Preguntas para la asesoría legal</div>
                    <ol>@foreach($revision['preguntas'] as $p)<li><strong>{{ $p['tema'] }}:</strong> {{ $p['texto'] }}</li>@endforeach</ol>
                    <a href="{{ route('contracts.revision-legal', $contrato) }}" class="btn btn-outline btn-sm">📝 Bajar el Word con estas preguntas</a>
                </div>
            @else
                <p class="ac-vacio">Cuando generes el contrato aparecen aquí las preguntas para la Lic. Grelia y lo que falta revisar.</p>
            @endif
        </div>
    </aside>
</div>
@endsection

@section('styles')
.ac-top { display:flex; justify-content:space-between; align-items:flex-end; gap:1rem; flex-wrap:wrap; margin-bottom:.9rem; }
.ac-volver { font-size:.8rem; color:#64748b; text-decoration:none; }
.ac-h1 { font-size:1.25rem; font-weight:800; margin:.2rem 0 0; color:#0f172a; }
.ac-sub { font-size:.82rem; color:#64748b; }
.ac-acciones { display:flex; gap:.5rem; flex-wrap:wrap; align-items:center; }
.ac-acciones form { margin:0; }
.ac-avance { display:flex; align-items:center; gap:1rem; flex-wrap:wrap; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:.6rem 1rem; margin-bottom:1rem; position:sticky; top:0; z-index:5; }
.ac-barra { flex:1 1 220px; height:8px; background:#eef2f7; border-radius:99px; overflow:hidden; }
.ac-barra-in { height:100%; background:#2563eb; border-radius:99px; transition:width .35s; }
.ac-avance-t { font-size:.85rem; color:#334155; }
.ac-avance-t #ac-estado { color:#15803d; font-weight:700; }
.ac-sig { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:8px; padding:.35rem .7rem; font-size:.8rem; font-weight:600; cursor:pointer; }
.ac-switch { font-size:.8rem; color:#475569; display:flex; align-items:center; gap:.35rem; cursor:pointer; }
.ac-grid { display:grid; grid-template-columns:minmax(0,1fr) 380px; gap:1.25rem; align-items:start; }
@media (max-width: 1100px) { .ac-grid { grid-template-columns:1fr; } .ac-panel { position:static; max-height:none; } }
.ac-doc { background:#f1f5f9; border-radius:12px; padding:1.25rem; }
.cv-hoja { background:#fff; max-width:780px; margin:0 auto; padding:2.5rem 3rem; box-shadow:0 1px 3px rgba(15,23,42,.08), 0 8px 24px rgba(15,23,42,.06); border-radius:4px; font-family:Georgia, 'Times New Roman', serif; color:#1e293b; font-size:.92rem; line-height:1.7; }
.cv-titulo { text-align:center; font-weight:700; letter-spacing:.06em; text-transform:uppercase; font-size:1.05rem; margin-bottom:1rem; font-family:Inter, Arial, sans-serif; }
.cv-pre p, .cv-cl-b p { margin:0 0 .6rem; text-align:justify; }
.cv-rotulo { text-align:center; font-weight:700; letter-spacing:.3em; text-transform:uppercase; font-size:.82rem; margin:1.6rem 0 .8rem; font-family:Inter, Arial, sans-serif; color:#0f172a; }
.cv-cl { padding:.35rem .5rem; margin:0 -.5rem .4rem; border-radius:6px; transition:background .3s; scroll-margin-top:90px; }
.cv-cl.cv-foco { background:#eff6ff; }
.cv-cl-t { font-weight:700; font-family:Inter, Arial, sans-serif; font-size:.85rem; margin-bottom:.15rem; }
.cv-simple { display:none; font-family:Inter, Arial, sans-serif; font-size:.8rem; color:#166534; background:#f0fdf4; border-left:3px solid #86efac; padding:.35rem .6rem; border-radius:0 6px 6px 0; margin:.2rem 0 .4rem; }
.cv-simple span { font-weight:700; margin-right:.3rem; }
.ac-doc.simple .cv-simple { display:block; }
.cv-tok { background:#e0ecff; color:#1e3a8a; padding:0 .15rem; border-radius:3px; cursor:pointer; transition:box-shadow .2s, background .2s; }
.cv-tok:not([data-campos]) { cursor:default; }
.cv-falta { background:#fef3c7; color:#92400e; font-family:Inter, Arial, sans-serif; font-size:.78rem; font-weight:600; border:1px dashed #f59e0b; }
.cv-mano { background:#f1f5f9; color:#475569; font-family:Inter, Arial, sans-serif; font-size:.78rem; }
.cv-tok.cv-activo { box-shadow:0 0 0 2px #2563eb; background:#dbeafe; }
.cv-aviso { background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:8px; padding:.6rem .8rem; font-family:Inter, Arial, sans-serif; font-size:.82rem; margin-bottom:1rem; }
.ac-panel { position:sticky; top:64px; max-height:calc(100vh - 80px); overflow:auto; background:#fff; border:1px solid #e2e8f0; border-radius:12px; }
.ac-tabs { display:flex; border-bottom:1px solid #e2e8f0; position:sticky; top:0; background:#fff; z-index:2; }
.ac-tab { flex:1; background:none; border:0; padding:.7rem; font-weight:600; font-size:.85rem; color:#64748b; cursor:pointer; border-bottom:2px solid transparent; }
.ac-tab.activa { color:#1d4ed8; border-bottom-color:#2563eb; }
.ac-n { background:#eef2ff; color:#3730a3; border-radius:99px; padding:0 .45rem; font-size:.72rem; margin-left:.25rem; }
.ac-pane { padding:.75rem; }
.ac-solo { display:flex; gap:.4rem; align-items:center; font-size:.8rem; color:#475569; margin-bottom:.6rem; cursor:pointer; }
.ac-g { border:1px solid #e2e8f0; border-radius:10px; margin-bottom:.6rem; }
.ac-g summary { list-style:none; display:flex; align-items:center; gap:.55rem; padding:.6rem .75rem; cursor:pointer; }
.ac-g summary::-webkit-details-marker { display:none; }
.ac-g-ic { font-size:1.1rem; }
.ac-g-t { flex:1; font-weight:700; font-size:.88rem; color:#0f172a; display:flex; flex-direction:column; }
.ac-g-t small { font-weight:500; color:#64748b; font-size:.75rem; }
.ac-g-n { font-size:.75rem; font-weight:700; background:#fef3c7; color:#92400e; border-radius:99px; padding:.1rem .5rem; }
.ac-g-n.ok { background:#dcfce7; color:#166534; }
.ac-f { padding:.35rem .75rem .45rem; border-top:1px solid #f1f5f9; transition:background .3s; }
.ac-f label { display:flex; align-items:center; gap:.3rem; font-size:.76rem; font-weight:600; color:#334155; margin-bottom:.2rem; }
.ac-f label b { color:#dc2626; }
.ac-f .ac-in { width:100%; font-size:.85rem; padding:.4rem .55rem; }
.ac-f.req:not(.lleno) .ac-in { border-color:#f59e0b; background:#fffbeb; }
.ac-f.foco { background:#eff6ff; }
.ac-st { margin-left:auto; font-size:.72rem; font-weight:600; }
.ac-st.ok { color:#15803d; } .ac-st.mal { color:#dc2626; } .ac-st.guardando { color:#64748b; }
.ac-err { color:#dc2626; font-size:.74rem; }
.ac-info { font-size:.85rem; color:#0f172a; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:.4rem .55rem; }
.ac-info.falta { background:#fffbeb; border-color:#f59e0b; color:#92400e; }
.ac-sug { display:block; width:100%; text-align:left; margin-top:.3rem; background:#f5f3ff; border:1px dashed #c4b5fd; color:#5b21b6; border-radius:6px; padding:.3rem .5rem; font-size:.74rem; cursor:pointer; }
.ac-ficha { display:block; font-size:.76rem; padding:.45rem .75rem .6rem; color:#2563eb; text-decoration:none; }
.ac-vacio { font-size:.82rem; color:#64748b; padding:.5rem .75rem; }
.ac-panel.solo-faltan .ac-f.lleno, .ac-panel.solo-faltan .ac-f:not(.req) { display:none; }
.ac-bloque { margin-bottom:1rem; font-size:.82rem; color:#334155; }
.ac-bloque-t { font-weight:700; color:#0f172a; margin-bottom:.4rem; }
.ac-bloque li { margin-bottom:.45rem; line-height:1.45; }
@endsection

@section('scripts')
<script>
(function () {
    const urlDato = @json($rutas['dato']);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const doc = document.getElementById('ac-doc');
    const panel = document.querySelector('.ac-panel');
    const esc = (s) => (window.CSS && CSS.escape) ? CSS.escape(s) : s.replace(/\./g, '\\.');

    // #dato=aval.clave_elector (liga desde la verificación de INE): abre su grupo, lleva al campo y lo enfoca
    const irA = decodeURIComponent((location.hash.match(/^#dato=(.+)$/) || [])[1] || '');
    if (irA) {
        const inp = document.getElementById('f-' + irA);
        if (inp) {
            const det = inp.closest('details'); if (det) det.open = true;
            setTimeout(() => { inp.scrollIntoView({ block: 'center' }); inp.focus(); inp.closest('.ac-f')?.style.setProperty('outline', '2px solid #f59e0b'); }, 150);
        }
    }

    // ── Pestañas y vistas ──
    document.querySelectorAll('.ac-tab').forEach(t => t.addEventListener('click', () => {
        document.querySelectorAll('.ac-tab').forEach(x => x.classList.toggle('activa', x === t));
        document.querySelectorAll('.ac-pane').forEach(p => p.hidden = p.dataset.pane !== t.dataset.tab);
    }));
    document.getElementById('ac-simple').addEventListener('change', e => doc.classList.toggle('simple', e.target.checked));
    document.getElementById('ac-solo').addEventListener('change', e => panel.classList.toggle('solo-faltan', e.target.checked));

    // ── Del campo al contrato: marca sus apariciones y lleva la vista a la primera ──
    function resaltar(id, mover) {
        doc.querySelectorAll('.cv-tok.cv-activo').forEach(m => m.classList.remove('cv-activo'));
        doc.querySelectorAll('.cv-cl.cv-foco').forEach(m => m.classList.remove('cv-foco'));
        const marcas = [...doc.querySelectorAll('.cv-tok[data-campos]')].filter(m => m.dataset.campos.split(' ').includes(id));
        marcas.forEach(m => { m.classList.add('cv-activo'); m.closest('.cv-cl')?.classList.add('cv-foco'); });
        if (mover && marcas[0]) {
            const r = marcas[0].getBoundingClientRect();
            if (r.top < 90 || r.bottom > window.innerHeight) marcas[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    // ── Del contrato al campo ──
    function irAlCampo(id) {
        const f = panel.querySelector('.ac-f[data-campo="' + id + '"]');
        if (!f) return;
        document.querySelector('.ac-tab[data-tab="datos"]').click();
        f.closest('details').open = true;
        f.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => f.querySelector('.ac-in')?.focus({ preventScroll: true }), 250);
    }
    doc.addEventListener('click', e => {
        const m = e.target.closest('.cv-tok[data-campos]');
        if (!m) return;
        const ids = m.dataset.campos.split(' ');
        const falta = ids.find(id => panel.querySelector('.ac-f.req:not(.lleno)[data-campo="' + id + '"]'));
        irAlCampo(falta || ids.find(id => panel.querySelector('.ac-f[data-campo="' + id + '"]')) || ids[0]);
    });

    // ── Siguiente dato que falta ──
    function siguiente(despuesDe) {
        const pendientes = [...panel.querySelectorAll('.ac-f.req:not(.lleno)')];
        if (!pendientes.length) { document.getElementById('ac-generar')?.focus(); return; }
        let i = 0;
        if (despuesDe) { const todos = [...panel.querySelectorAll('.ac-f')]; const pos = todos.indexOf(despuesDe); i = Math.max(0, pendientes.findIndex(p => todos.indexOf(p) > pos)); }
        irAlCampo(pendientes[i].dataset.campo);
    }
    document.getElementById('ac-siguiente').addEventListener('click', () => siguiente(null));

    // ── Guardar campo por campo ──
    async function guardar(input) {
        const f = input.closest('.ac-f');
        const st = f.querySelector('.ac-st');
        const err = f.querySelector('.ac-err');
        if (input.value === (input.dataset.guardado ?? input.defaultValue ?? '')) return true;
        st.className = 'ac-st guardando'; st.textContent = 'Guardando…'; err.textContent = '';
        try {
            const r = await fetch(urlDato, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ campo: input.dataset.id, valor: input.value }) });
            const d = await r.json().catch(() => ({}));
            if (!r.ok || !d.ok) { st.className = 'ac-st mal'; st.textContent = 'No se guardó'; err.textContent = d.error || d.message || 'Revisa el dato.'; return false; }
            input.dataset.guardado = input.value;
            st.className = 'ac-st ok'; st.textContent = '✓ Guardado';
            setTimeout(() => { if (st.textContent === '✓ Guardado') st.textContent = ''; }, 2500);
            aplicar(d);
            // Datos que cambian qué se pregunta (estado civil, régimen del aval): recarga el panel
            if (/\.(estado_civil|regimen_matrimonial|marital_status|marital_regime)$|^aval\.name$/.test(input.dataset.id)) setTimeout(() => location.reload(), 600);
            return true;
        } catch (e) { st.className = 'ac-st mal'; st.textContent = 'Sin conexión'; return false; }
    }

    function aplicar(d) {
        document.getElementById('ac-barra').style.width = d.avance.pct + '%';
        document.getElementById('ac-listos').textContent = d.avance.listos;
        document.getElementById('ac-total').textContent = d.avance.total;
        document.getElementById('ac-estado').textContent = d.avance.pct >= 100 ? '· ¡Listo para generar!' : '';
        d.grupos.forEach(g => {
            const n = panel.querySelector('[data-cuenta="' + g.clave + '"]');
            if (n) { n.textContent = g.listos + '/' + g.total; n.classList.toggle('ok', g.listos >= g.total); }
            Object.entries(g.campos).forEach(([id, lleno]) => panel.querySelector('.ac-f[data-campo="' + id + '"]')?.classList.toggle('lleno', !!lleno));
        });
        const y = window.scrollY;
        doc.innerHTML = d.html;
        window.scrollTo(0, y);
        const activo = document.activeElement?.dataset?.id;
        if (activo) resaltar(activo, false);
    }

    panel.querySelectorAll('.ac-in').forEach(input => {
        input.addEventListener('focus', () => { panel.querySelectorAll('.ac-f.foco').forEach(x => x.classList.remove('foco')); input.closest('.ac-f').classList.add('foco'); resaltar(input.dataset.id, true); });
        if (input.tagName === 'SELECT') input.addEventListener('change', () => guardar(input));
        else input.addEventListener('blur', () => guardar(input));
        input.addEventListener('keydown', async e => {
            if (e.key !== 'Enter' || input.tagName === 'SELECT') return;
            e.preventDefault();
            if (await guardar(input)) siguiente(input.closest('.ac-f'));
        });
    });

    // ── Sugerencias de lo que la IA leyó en los documentos ──
    panel.querySelectorAll('.ac-sug').forEach(b => b.addEventListener('click', async () => {
        const input = panel.querySelector('.ac-in[data-id="' + b.dataset.para + '"]');
        if (!input) return;
        input.value = b.dataset.valor;
        if (await guardar(input)) b.remove();
    }));
})();
</script>
@endsection
