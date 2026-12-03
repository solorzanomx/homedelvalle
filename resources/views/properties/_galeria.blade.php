{{-- Galería de fotos (2026-12-03, docs/funcionalidades/galeria-fotos.md). Una sola para alta y edición.
     $property puede ser null (alta): se activa con window.HDVGaleria.activar(base) cuando se guarda lo básico.
     Vive dentro del formulario de la propiedad: ningún control lleva name (no se envían) y todos los botones son type="button". --}}
@php $galBase = isset($property) && $property?->exists ? url('properties/' . $property->id . '/photos') : ''; @endphp
<style>
#galeria { position: relative; }
#galeria.inactiva .gal-toolbar button:not(.gal-siempre), #galeria.inactiva .gal-grid { opacity: .45; pointer-events: none; }
#galeria.arrastrando::after { content: 'Suelta las fotos aquí'; position: absolute; inset: 0; background: rgba(37,99,235,.08); border: 2px dashed #2563eb; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 600; color: #1d4ed8; z-index: 5; }
.gal-toolbar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin-bottom: .75rem; }
.gal-toolbar .gal-contador { margin-left: auto; font-size: .75rem; color: var(--text-muted); font-weight: 600; }
.gal-faltan, .gal-deshacer, .gal-sel { font-size: .82rem; border-radius: 8px; padding: .5rem .75rem; margin-bottom: .6rem; display: flex; gap: .6rem; align-items: center; flex-wrap: wrap; }
.gal-faltan { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.gal-deshacer { background: #1e293b; color: #fff; }
.gal-deshacer button { margin-left: auto; background: none; border: 1px solid #94a3b8; color: #fff; border-radius: 6px; padding: .2rem .6rem; cursor: pointer; }
.gal-sel { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; }
.gal-sel button { background: #fff; border: 1px solid #bfdbfe; border-radius: 6px; padding: .2rem .55rem; cursor: pointer; font-size: .78rem; }
.gal-sel .gal-sel-borrar { color: #b91c1c; border-color: #fecaca; }
.gal-faltan[hidden], .gal-deshacer[hidden], .gal-sel[hidden], .gal-visor[hidden], .gal-celular[hidden] { display: none; }
.gal-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .6rem; }
.gal-tile { position: relative; aspect-ratio: 4/3; border-radius: 10px; overflow: hidden; background: #f1f5f9; cursor: grab; border: 2px solid transparent; }
.gal-tile img { width: 100%; height: 100%; object-fit: cover; display: block; user-select: none; }
.gal-tile:first-child:not(.subiendo) { border-color: var(--primary, #2563eb); }
.gal-tile.sel { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.25); }
.gal-tile.gal-ghost { opacity: .35; }
.gal-check { position: absolute; top: 6px; left: 6px; background: rgba(255,255,255,.92); border-radius: 6px; padding: 2px 4px; line-height: 0; cursor: pointer; opacity: 0; transition: opacity .15s; }
.gal-tile:hover .gal-check, .gal-tile.sel .gal-check, .gal-sel:not([hidden]) ~ .gal-grid .gal-check { opacity: 1; }
.gal-portada, .gal-num { position: absolute; top: 6px; right: 6px; font-size: .68rem; font-weight: 700; border-radius: 6px; padding: 2px 7px; }
.gal-portada { background: var(--primary, #2563eb); color: #fff; }
.gal-num { background: rgba(15,23,42,.6); color: #fff; }
.gal-chips { position: absolute; left: 6px; right: 6px; bottom: 6px; display: flex; flex-wrap: wrap; gap: 3px; }
.gal-chip { font-size: .64rem; background: rgba(255,255,255,.92); color: #334155; border-radius: 5px; padding: 1px 6px; font-weight: 600; }
.gal-chip-warn { background: #fef3c7; color: #92400e; }
.gal-chip-ia { color: #7c3aed; }
.gal-tile.subiendo { cursor: default; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: .5rem; padding: .6rem; border: 2px dashed #cbd5e1; }
.gal-tile.subiendo.error { border-color: #fca5a5; background: #fef2f2; }
.gal-prog { width: 80%; height: 6px; background: #e2e8f0; border-radius: 4px; overflow: hidden; }
.gal-prog div { height: 100%; width: 0; background: #2563eb; transition: width .2s; }
.gal-nombre { font-size: .7rem; color: var(--text-muted); text-align: center; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 100%; }
.gal-vacio { border: 2px dashed var(--border); border-radius: 12px; padding: 2rem 1rem; text-align: center; color: var(--text-muted); cursor: pointer; }
.gal-visor { position: fixed; inset: 0; background: rgba(2,6,23,.94); z-index: 1000; display: grid; grid-template-columns: 1fr 320px; }
.gal-visor.ocupado { cursor: progress; }
.gal-visor.ocupado .gv-panel { opacity: .6; pointer-events: none; }
.gv-escena { position: relative; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.gv-img { max-width: 92%; max-height: 88vh; transition: transform .1s; }
.gv-prev, .gv-next { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,.15); color: #fff; border: 0; width: 44px; height: 44px; border-radius: 50%; font-size: 1.3rem; cursor: pointer; }
.gv-prev { left: 14px; } .gv-next { right: 14px; }
.gv-panel { background: #fff; padding: 1rem; overflow-y: auto; display: flex; flex-direction: column; gap: .7rem; font-size: .85rem; }
.gv-panel .fila { display: flex; gap: .4rem; flex-wrap: wrap; }
.gal-celular { position: fixed; inset: 0; background: rgba(2,6,23,.6); z-index: 1000; display: flex; align-items: center; justify-content: center; }
.gal-celular > div { background: #fff; border-radius: 14px; padding: 1.25rem; width: min(420px, 92vw); text-align: center; }
@media (max-width: 800px) { .gal-visor { grid-template-columns: 1fr; grid-template-rows: 1fr auto; } .gv-panel { max-height: 45vh; } }
</style>

<div id="galeria" data-base="{{ $galBase }}" data-csrf="{{ csrf_token() }}" data-max="{{ \App\Models\PropertyPhoto::MAX }}"
     data-espacios='@json(\App\Models\PropertyPhoto::ESPACIOS)'>
    <div class="gal-toolbar">
        <button type="button" class="btn btn-primary btn-sm gal-subir">＋ Subir fotos</button>
        <button type="button" class="btn btn-outline btn-sm gal-btn-celular" title="QR o liga para subir directo desde el celular en la visita">📱 Desde el celular</button>
        <button type="button" class="btn btn-outline btn-sm gal-btn-sugerir" title="Portada y espacios principales primero; las que tienen avisos al final">✦ Ordenar como vende</button>
        <span class="gal-contador">0/{{ \App\Models\PropertyPhoto::MAX }}</span>
        <input type="file" class="gal-input" accept="image/*,.heic,.heif" multiple hidden>
    </div>
    @unless($galBase)
        <p class="form-hint gal-espera" style="margin:-.25rem 0 .6rem;">Las fotos se suben en cuanto se guarda lo básico de la propiedad.</p>
    @endunless
    <div class="gal-faltan" hidden></div>
    <div class="gal-deshacer" hidden><span></span><button type="button">Deshacer</button></div>
    <div class="gal-sel" hidden>
        <strong class="gal-sel-n"></strong>
        <button type="button" class="gal-sel-inicio">Al inicio</button>
        <button type="button" class="gal-sel-final">Al final</button>
        <button type="button" class="gal-sel-todas">Todas</button>
        <button type="button" class="gal-sel-borrar">Borrar</button>
        <button type="button" class="gal-sel-cancelar">Cancelar</button>
    </div>
    <div class="gal-grid"></div>
    <div class="gal-vacio" onclick="this.closest('#galeria').querySelector('.gal-input').click()">
        <div style="font-size:1.6rem;">📷</div>
        <div><strong>Arrastra aquí las fotos</strong> o haz clic para elegirlas</div>
        <div style="font-size:.75rem;margin-top:.25rem;">Del celular o de la cámara, incluso HEIC de iPhone: se comprimen y convierten solas. La primera es la portada; arrastra para ordenar.</div>
    </div>

    {{-- Visor --}}
    <div class="gal-visor" hidden>
        <div class="gv-escena">
            <img class="gv-img" alt="">
            <button type="button" class="gv-prev" title="Anterior (←)">‹</button>
            <button type="button" class="gv-next" title="Siguiente (→)">›</button>
        </div>
        <div class="gv-panel">
            <div style="display:flex;justify-content:space-between;align-items:center;"><strong class="gv-pos"></strong><button type="button" class="btn btn-sm btn-outline gv-cerrar">Cerrar ✕</button></div>
            <div class="gv-avisos"></div>
            <div><div class="form-label">Girar</div><div class="fila">
                <button type="button" class="btn btn-sm btn-outline gv-izq">⟲ 90°</button>
                <button type="button" class="btn btn-sm btn-outline gv-der">⟳ 90°</button>
            </div></div>
            <div><div class="form-label">Enderezar <span class="gv-grados">0°</span></div>
                <input type="range" class="gv-enderezar" min="-15" max="15" step="0.5" value="0" style="width:100%;">
                <button type="button" class="btn btn-sm btn-primary gv-aplicar" hidden>Aplicar enderezado</button>
            </div>
            <div><div class="form-label">Espacio</div><select class="form-select gv-espacio"></select></div>
            <div><div class="form-label">Texto alternativo (SEO)</div><input type="text" class="form-input gv-desc" maxlength="255" placeholder="Ej. Sala con ventanal y piso de madera"></div>
            <div class="fila">
                <button type="button" class="btn btn-sm btn-outline gv-portada">★ Hacer portada</button>
                <button type="button" class="btn btn-sm btn-outline gv-ia" title="Volver a leer el espacio con IA">✦ Leer con IA</button>
                <button type="button" class="btn btn-sm btn-outline gv-borrar" style="color:#b91c1c;border-color:#fecaca;">Borrar</button>
            </div>
            <p class="form-hint" style="margin-top:auto;">← → para moverte · Esc para cerrar. Los cambios se guardan solos.</p>
        </div>
    </div>

    {{-- Subir desde el celular --}}
    <div class="gal-celular" hidden>
        <div>
            <h3 style="margin:0 0 .25rem;font-size:1.05rem;">Subir fotos desde el celular</h3>
            <p class="form-hint" style="margin:0 0 .75rem;">Escanea el código en la visita: las fotos aparecen aquí solas. La liga dura <span class="gc-horas">48</span> h y solo sirve para esta propiedad.</p>
            <img alt="QR" style="width:220px;height:220px;">
            <input type="text" class="form-input gc-url" readonly style="margin:.6rem 0;font-size:.75rem;">
            <div style="display:flex;gap:.5rem;justify-content:center;flex-wrap:wrap;">
                <button type="button" class="btn btn-sm btn-outline gc-copiar">Copiar liga</button>
                <a class="btn btn-sm btn-outline gc-wa" target="_blank" rel="noopener" style="color:#16a34a;border-color:#86efac;">Mandármela por WhatsApp</a>
                <button type="button" class="btn btn-sm btn-primary gc-cerrar">Listo</button>
            </div>
        </div>
    </div>
</div>
@once
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
<script src="{{ asset('js/galeria-fotos.js') }}?v={{ @filemtime(public_path('js/galeria-fotos.js')) }}"></script>
@endonce
