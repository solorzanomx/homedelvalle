/*
 * Galería de fotos de propiedades (2026-12-03, docs/funcionalidades/galeria-fotos.md).
 * Una sola galería para alta y edición: cuadrícula, subida en segundo plano (comprime y convierte HEIC en el
 * navegador, progreso y reintento por foto), arrastrar para ordenar (la primera es la portada), selección múltiple
 * con Deshacer, visor con girar/enderezar, IA (espacio + texto alternativo), "Ordenar como vende" y subir desde el celular.
 */
(function () {
    'use strict';
    var root = document.getElementById('galeria');
    if (!root) return;

    var S = {
        base: root.dataset.base || '',          // /properties/{id}/photos
        csrf: root.dataset.csrf,
        max: parseInt(root.dataset.max || '40', 10),
        fotos: [],                              // [{id,url,description,espacio,espacio_label,avisos,analizada}]
        sel: {},                                // id → true
        borrando: null,                         // {ids, timer, antes}
        subiendo: 0,
        colaIA: [], iaActivas: 0,
        visor: -1,
        poll: null,
    };
    var $ = function (s, el) { return (el || root).querySelector(s); };
    var grid = $('.gal-grid');
    var ESPACIOS = JSON.parse(root.dataset.espacios || '{}');

    function req(method, url, body) {
        var o = { method: method, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': S.csrf, 'Accept': 'application/json' } };
        if (body !== undefined) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(body); }
        return fetch(url, o).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); });
    }
    function aviso(msg, tipo) { if (window.toast) window.toast(msg, tipo || 'success'); }
    function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }

    // ── Pintar ─────────────────────────────────────────────────────────────────────────────────────────────────
    function pintar() {
        grid.querySelectorAll('.gal-tile:not(.subiendo)').forEach(function (t) { t.remove(); });
        var primeraSubiendo = grid.querySelector('.gal-tile.subiendo');
        S.fotos.forEach(function (f, i) {
            var t = document.createElement('div');
            t.className = 'gal-tile' + (S.sel[f.id] ? ' sel' : '');
            t.dataset.id = f.id;
            t.innerHTML =
                '<img src="' + f.url + '" alt="' + esc(f.description || '') + '" loading="lazy" draggable="false">' +
                '<label class="gal-check" title="Seleccionar"><input type="checkbox"' + (S.sel[f.id] ? ' checked' : '') + '></label>' +
                (i === 0 ? '<span class="gal-portada">★ Portada</span>' : '<span class="gal-num">' + (i + 1) + '</span>') +
                '<div class="gal-chips">' +
                    (f.espacio_label ? '<span class="gal-chip">' + esc(f.espacio_label) + '</span>' : (f.analizada ? '' : '<span class="gal-chip gal-chip-ia">IA…</span>')) +
                    (f.avisos || []).map(function (a) { return '<span class="gal-chip gal-chip-warn">' + esc(a) + '</span>'; }).join('') +
                '</div>';
            t.querySelector('input').addEventListener('change', function (e) { e.stopPropagation(); alternar(f.id, e.target.checked); });
            t.querySelector('.gal-check').addEventListener('click', function (e) { e.stopPropagation(); });
            t.addEventListener('click', function () { abrirVisor(S.fotos.indexOf(f)); });
            grid.insertBefore(t, primeraSubiendo);
        });
        $('.gal-contador').textContent = S.fotos.length + '/' + S.max;
        $('.gal-vacio').style.display = S.fotos.length || grid.querySelector('.subiendo') ? 'none' : '';
        barraSeleccion();
    }

    function pintarFaltan(faltan) {
        var el = $('.gal-faltan');
        if (faltan && faltan.length) { el.innerHTML = '📸 Faltan fotos de: <strong>' + faltan.map(esc).join(', ') + '</strong>'; el.hidden = false; }
        else el.hidden = true;
    }

    function cargar() {
        if (!S.base) return;
        return req('GET', S.base + '/lista').then(function (j) {
            S.fotos = j.fotos; S.max = j.max; pintar(); pintarFaltan(j.faltan);
            S.fotos.forEach(function (f) { if (!f.analizada) encolarIA(f.id); });
        });
    }

    // ── Subir (comprimir, HEIC, progreso, reintento) ──────────────────────────────────────────────────────────
    var heicListo = null;
    function cargarHeic() {
        if (heicListo) return heicListo;
        heicListo = new Promise(function (ok, no) {
            var s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js';
            s.onload = ok; s.onerror = no; document.head.appendChild(s);
        });
        return heicListo;
    }
    function esHeic(f) { return /heic|heif/i.test(f.type) || /\.(heic|heif)$/i.test(f.name); }
    function preparar(file) {
        var p = esHeic(file)
            ? cargarHeic().then(function () { return window.heic2any({ blob: file, toType: 'image/jpeg', quality: 0.9 }); })
                .then(function (b) { b = Array.isArray(b) ? b[0] : b; return new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }); })
            : Promise.resolve(file);
        return p.then(comprimir);
    }
    function comprimir(file) {
        return new Promise(function (resolve) {
            if (!/^image\/(jpeg|png|webp)$/i.test(file.type) || file.size < 1.5 * 1024 * 1024) return resolve(file);
            var url = URL.createObjectURL(file), img = new Image();
            img.onload = function () {
                var k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
                var c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(url);
                c.toBlob(function (b) { resolve(b ? new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.86);
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    }

    var cola = [], activas = 0;
    function subir(files) {
        if (!S.base) { aviso('Primero guarda lo básico de la propiedad.', 'error'); return; }
        var lugar = S.max - S.fotos.length - grid.querySelectorAll('.subiendo').length;
        Array.prototype.slice.call(files).filter(function (f) { return /^image\//.test(f.type) || esHeic(f); }).slice(0, Math.max(0, lugar)).forEach(function (f) {
            var t = document.createElement('div');
            t.className = 'gal-tile subiendo';
            t.innerHTML = '<div class="gal-prog"><div></div></div><div class="gal-nombre">' + esc(f.name) + '</div>';
            grid.appendChild(t);
            cola.push({ file: f, tile: t });
        });
        if (files.length > lugar) aviso('Máximo ' + S.max + ' fotos por propiedad.', 'error');
        $('.gal-vacio').style.display = 'none';
        siguiente();
    }
    function siguiente() {
        while (activas < 3 && cola.length) {
            activas++;
            (function (item) {
                item.tile.classList.remove('error');
                item.tile.querySelector('.gal-nombre').textContent = 'Preparando…';
                preparar(item.file).then(function (f) { return enviar(f, item.tile); }).then(function (j) {
                    item.tile.remove();
                    j.photos.forEach(function (p) { S.fotos.push(p); encolarIA(p.id); });
                    pintar();
                }).catch(function (e) {
                    item.tile.classList.add('error');
                    item.tile.innerHTML = '<div class="gal-nombre">' + esc((e && (e.message || e.error)) || 'No se subió') + '</div><button type="button" class="btn btn-sm btn-outline">Reintentar</button>';
                    item.tile.querySelector('button').onclick = function () { cola.push(item); siguiente(); };
                }).finally(function () { activas--; siguiente(); });
            })(cola.shift());
        }
    }
    function enviar(file, tile) {
        return new Promise(function (ok, no) {
            var fd = new FormData(); fd.append('photos[]', file);
            var x = new XMLHttpRequest();
            x.open('POST', S.base);
            x.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); x.setRequestHeader('X-CSRF-TOKEN', S.csrf); x.setRequestHeader('Accept', 'application/json');
            x.upload.onprogress = function (e) { if (e.lengthComputable) tile.querySelector('.gal-prog div').style.width = Math.round(e.loaded / e.total * 100) + '%'; };
            tile.querySelector('.gal-nombre').textContent = 'Subiendo…';
            x.onload = function () {
                var j = {}; try { j = JSON.parse(x.responseText); } catch (e) {}
                if (x.status >= 200 && x.status < 300 && j.success) ok(j);
                else no({ message: (j.errors && Object.values(j.errors)[0][0]) || j.error || j.message || 'Error ' + x.status });
            };
            x.onerror = function () { no({ message: 'Sin conexión' }); };
            x.send(fd);
        });
    }

    // ── IA (espacio + texto alternativo), de 2 en 2 ───────────────────────────────────────────────────────────
    function encolarIA(id) { if (S.colaIA.indexOf(id) < 0) { S.colaIA.push(id); correrIA(); } }
    function correrIA() {
        while (S.iaActivas < 2 && S.colaIA.length) {
            S.iaActivas++;
            (function (id) {
                req('POST', S.base + '/' + id + '/analizar').then(function (j) {
                    var i = S.fotos.findIndex(function (f) { return f.id === id; });
                    if (i >= 0) { S.fotos[i] = j.photo; pintar(); }
                    pintarFaltan(j.faltan);
                    if (S.visor >= 0 && S.fotos[S.visor] && S.fotos[S.visor].id === id) pintarVisor();
                }).catch(function () {}).finally(function () { S.iaActivas--; correrIA(); });
            })(S.colaIA.shift());
        }
    }

    // ── Ordenar ───────────────────────────────────────────────────────────────────────────────────────────────
    function guardarOrden(ids) {
        var porId = {}; S.fotos.forEach(function (f) { porId[f.id] = f; });
        S.fotos = ids.map(function (id) { return porId[id]; }).filter(Boolean);
        pintar();
        return req('POST', S.base + '/reorder', { order: ids }).catch(function () { aviso('No se guardó el orden', 'error'); });
    }
    if (window.Sortable) {
        new window.Sortable(grid, {
            animation: 160, filter: '.subiendo,.gal-check', preventOnFilter: false, ghostClass: 'gal-ghost',
            onEnd: function () { guardarOrden(Array.prototype.map.call(grid.querySelectorAll('.gal-tile:not(.subiendo)'), function (t) { return +t.dataset.id; })); },
        });
    }
    function sugerir() {
        var antes = S.fotos.map(function (f) { return f.id; });
        req('GET', S.base + '/sugerir').then(function (j) {
            guardarOrden(j.order);
            pintarFaltan(j.faltan);
            barraDeshacer('Fotos ordenadas como vende: portada, espacios principales y al final las que tienen avisos.', function () { guardarOrden(antes); });
        });
    }

    // ── Selección múltiple y borrar con Deshacer ──────────────────────────────────────────────────────────────
    function alternar(id, on) { if (on) S.sel[id] = true; else delete S.sel[id]; pintar(); }
    function seleccionados() { return S.fotos.filter(function (f) { return S.sel[f.id]; }).map(function (f) { return f.id; }); }
    function barraSeleccion() {
        var n = seleccionados().length, b = $('.gal-sel');
        b.hidden = !n; b.querySelector('.gal-sel-n').textContent = n + (n === 1 ? ' foto seleccionada' : ' fotos seleccionadas');
    }
    function mover(alInicio) {
        var ids = seleccionados(), resto = S.fotos.map(function (f) { return f.id; }).filter(function (id) { return ids.indexOf(id) < 0; });
        S.sel = {}; guardarOrden(alInicio ? ids.concat(resto) : resto.concat(ids));
    }
    function borrar(ids) {
        confirmarBorrado();
        var antes = S.fotos.slice();
        S.fotos = S.fotos.filter(function (f) { return ids.indexOf(f.id) < 0; });
        ids.forEach(function (id) { delete S.sel[id]; });
        pintar();
        S.borrando = { ids: ids, timer: setTimeout(confirmarBorrado, 7000) };
        barraDeshacer(ids.length + (ids.length === 1 ? ' foto borrada.' : ' fotos borradas.'), function () {
            clearTimeout(S.borrando.timer); S.borrando = null; S.fotos = antes; pintar();
        });
    }
    function confirmarBorrado(keepalive) {
        if (!S.borrando) return;
        var ids = S.borrando.ids; clearTimeout(S.borrando.timer); S.borrando = null;
        fetch(S.base + '/borrar', { method: 'POST', keepalive: !!keepalive, headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': S.csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ ids: ids }) })
            .then(function () { if (!keepalive) req('GET', S.base + '/lista').then(function (j) { pintarFaltan(j.faltan); }); });
    }
    window.addEventListener('beforeunload', function (e) {
        if (S.borrando) confirmarBorrado(true);
        if (cola.length || activas) { e.preventDefault(); e.returnValue = ''; }
    });
    var deshacerTimer;
    function barraDeshacer(texto, fn) {
        var b = $('.gal-deshacer');
        b.querySelector('span').textContent = texto; b.hidden = false;
        b.querySelector('button').onclick = function () { b.hidden = true; fn(); };
        clearTimeout(deshacerTimer); deshacerTimer = setTimeout(function () { b.hidden = true; }, 7000);
    }

    // ── Visor: flechas, girar, enderezar, espacio, texto alternativo ─────────────────────────────────────────
    var V = $('.gal-visor');
    function abrirVisor(i) { S.visor = i; V.hidden = false; document.body.style.overflow = 'hidden'; pintarVisor(); }
    function cerrarVisor() { S.visor = -1; V.hidden = true; document.body.style.overflow = ''; }
    function pintarVisor() {
        var f = S.fotos[S.visor]; if (!f) return cerrarVisor();
        var img = V.querySelector('.gv-img');
        img.src = f.url; img.style.transform = '';
        V.querySelector('.gv-enderezar').value = 0; V.querySelector('.gv-grados').textContent = '0°';
        V.querySelector('.gv-aplicar').hidden = true;
        V.querySelector('.gv-pos').textContent = (S.visor + 1) + ' / ' + S.fotos.length + (S.visor === 0 ? ' · Portada' : '');
        V.querySelector('.gv-portada').hidden = S.visor === 0;
        V.querySelector('.gv-desc').value = f.description || '';
        var sel = V.querySelector('.gv-espacio'); sel.value = f.espacio || '';
        V.querySelector('.gv-avisos').innerHTML = (f.avisos || []).map(function (a) { return '<span class="gal-chip gal-chip-warn">' + esc(a) + '</span>'; }).join(' ');
    }
    function mover1(d) { if (S.fotos.length) { S.visor = (S.visor + d + S.fotos.length) % S.fotos.length; pintarVisor(); } }
    function girar(g) {
        var f = S.fotos[S.visor]; V.classList.add('ocupado');
        req('POST', S.base + '/' + f.id + '/girar', { grados: g }).then(function (j) {
            S.fotos[S.visor] = j.photo; pintar(); pintarVisor();
        }).catch(function () { aviso('No se pudo girar', 'error'); }).finally(function () { V.classList.remove('ocupado'); });
    }
    function guardarCampo(datos) {
        var f = S.fotos[S.visor];
        req('PATCH', S.base + '/' + f.id, datos).then(function (j) { S.fotos[S.fotos.indexOf(f)] = j.photo; pintar(); });
    }
    V.querySelector('.gv-cerrar').onclick = cerrarVisor;
    V.querySelector('.gv-prev').onclick = function () { mover1(-1); };
    V.querySelector('.gv-next').onclick = function () { mover1(1); };
    V.querySelector('.gv-izq').onclick = function () { girar(-90); };
    V.querySelector('.gv-der').onclick = function () { girar(90); };
    V.querySelector('.gv-enderezar').oninput = function () {
        var g = +this.value, k = 1 + Math.abs(g) / 30;
        V.querySelector('.gv-img').style.transform = 'rotate(' + g + 'deg) scale(' + k + ')';
        V.querySelector('.gv-grados').textContent = g + '°';
        V.querySelector('.gv-aplicar').hidden = g === 0;
    };
    V.querySelector('.gv-aplicar').onclick = function () { girar(+V.querySelector('.gv-enderezar').value); };
    V.querySelector('.gv-desc').onchange = function () { guardarCampo({ description: this.value }); };
    // La galería vive dentro del formulario de la propiedad: Enter no debe enviarlo
    V.querySelector('.gv-desc').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } };
    V.querySelector('.gv-espacio').onchange = function () { guardarCampo({ espacio: this.value || null }); };
    V.querySelector('.gv-portada').onclick = function () {
        var id = S.fotos[S.visor].id; guardarOrden([id].concat(S.fotos.map(function (f) { return f.id; }).filter(function (x) { return x !== id; })));
        S.visor = 0; pintarVisor();
    };
    V.querySelector('.gv-borrar').onclick = function () { var id = S.fotos[S.visor].id; cerrarVisor(); borrar([id]); };
    V.querySelector('.gv-ia').onclick = function () {
        var f = S.fotos[S.visor]; V.classList.add('ocupado');
        req('POST', S.base + '/' + f.id + '/analizar', { otra_vez: true }).then(function (j) { S.fotos[S.visor] = j.photo; pintar(); pintarVisor(); pintarFaltan(j.faltan); })
            .finally(function () { V.classList.remove('ocupado'); });
    };
    document.addEventListener('keydown', function (e) {
        if (V.hidden || /input|select|textarea/i.test(e.target.tagName)) return;
        if (e.key === 'Escape') cerrarVisor();
        if (e.key === 'ArrowLeft') mover1(-1);
        if (e.key === 'ArrowRight') mover1(1);
    });
    V.querySelector('.gv-espacio').innerHTML = '<option value="">— Espacio —</option>' + Object.keys(ESPACIOS).map(function (k) { return '<option value="' + k + '">' + esc(ESPACIOS[k]) + '</option>'; }).join('');

    // ── Celular: QR + liga firmada; mientras está abierto, aparecen las fotos nuevas ─────────────────────────
    var C = $('.gal-celular');
    function abrirCelular() {
        if (!S.base) return;
        C.hidden = false;
        req('GET', S.base + '/liga-celular').then(function (j) {
            C.querySelector('img').src = j.qr;
            C.querySelector('.gc-url').value = j.url;
            C.querySelector('.gc-wa').href = 'https://wa.me/?text=' + encodeURIComponent('Subir fotos de la propiedad: ' + j.url);
            C.querySelector('.gc-horas').textContent = j.horas;
        });
        var n = S.fotos.length;
        S.poll = setInterval(function () {
            req('GET', S.base + '/lista').then(function (j) {
                if (j.fotos.length !== n) { n = j.fotos.length; S.fotos = j.fotos; pintar(); pintarFaltan(j.faltan); j.fotos.forEach(function (f) { if (!f.analizada) encolarIA(f.id); }); }
            });
        }, 5000);
    }
    function cerrarCelular() { C.hidden = true; clearInterval(S.poll); }
    C.querySelector('.gc-cerrar').onclick = cerrarCelular;
    C.querySelector('.gc-copiar').onclick = function () { navigator.clipboard.writeText(C.querySelector('.gc-url').value); aviso('Liga copiada'); };

    // ── Botones y arrastrar archivos ──────────────────────────────────────────────────────────────────────────
    var input = $('.gal-input');
    $('.gal-subir').onclick = function () { input.click(); };
    input.onchange = function () { subir(input.files); input.value = ''; };
    $('.gal-btn-celular').onclick = abrirCelular;
    $('.gal-btn-sugerir').onclick = sugerir;
    $('.gal-sel-inicio').onclick = function () { mover(true); };
    $('.gal-sel-final').onclick = function () { mover(false); };
    $('.gal-sel-borrar').onclick = function () { borrar(seleccionados()); };
    $('.gal-sel-todas').onclick = function () { S.fotos.forEach(function (f) { S.sel[f.id] = true; }); pintar(); };
    $('.gal-sel-cancelar').onclick = function () { S.sel = {}; pintar(); };
    ['dragenter', 'dragover'].forEach(function (ev) { root.addEventListener(ev, function (e) { if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') >= 0) { e.preventDefault(); root.classList.add('arrastrando'); } }); });
    ['dragleave', 'drop'].forEach(function (ev) { root.addEventListener(ev, function (e) { if (ev === 'dragleave' && root.contains(e.relatedTarget)) return; root.classList.remove('arrastrando'); }); });
    root.addEventListener('drop', function (e) { if (e.dataTransfer && e.dataTransfer.files.length) { e.preventDefault(); subir(e.dataTransfer.files); } });

    function habilitar(on) { root.classList.toggle('inactiva', !on); }

    // API para el alta: la galería se activa en cuanto se guarda lo básico
    window.HDVGaleria = {
        activar: function (base) { S.base = base; habilitar(true); var e = root.querySelector('.gal-espera'); if (e) e.remove(); cargar(); },
        pendientes: function () { return cola.length + activas; },
    };
    habilitar(!!S.base);
    cargar();
})();
