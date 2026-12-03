{{-- Subir fotos desde el celular en la visita (2026-12-03, docs/funcionalidades/galeria-fotos.md). Liga firmada de
     48 h, solo para esta propiedad, sin iniciar sesión. Nunca muestra la dirección exacta ni datos del dueño.
     Sin atributo capture en el input (regla del repo): el celular ofrece cámara o galería. --}}
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Subir fotos · Home del Valle</title>
<style>
* { box-sizing: border-box; }
body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Inter', Arial, sans-serif; background: #f1f5f9; color: #0f172a; }
header { background: #0f2a4a; color: #fff; padding: 16px 18px; }
header small { opacity: .7; font-size: 12px; letter-spacing: 1px; text-transform: uppercase; }
header h1 { margin: 4px 0 0; font-size: 18px; }
main { padding: 16px; max-width: 640px; margin: 0 auto; }
.boton { display: block; width: 100%; padding: 18px; border-radius: 14px; border: 0; background: #2563eb; color: #fff; font-size: 17px; font-weight: 700; }
.nota { font-size: 13px; color: #475569; margin: 10px 2px 16px; line-height: 1.4; }
.grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 14px; }
.t { position: relative; aspect-ratio: 1; border-radius: 10px; overflow: hidden; background: #e2e8f0; }
.t img { width: 100%; height: 100%; object-fit: cover; }
.t .estado { position: absolute; inset: auto 0 0 0; font-size: 11px; padding: 3px 5px; background: rgba(15,23,42,.65); color: #fff; }
.t.ok .estado { background: rgba(22,163,74,.85); }
.t.mal .estado { background: rgba(220,38,38,.9); }
.cuenta { font-size: 14px; font-weight: 600; margin-top: 14px; }
</style>
</head>
<body>
<header>
    <small>Home del Valle · Fotos de la propiedad</small>
    <h1>{{ \Illuminate\Support\Str::limit($property->title, 60) }}</h1>
</header>
<main>
    <button class="boton" id="elegir">📷 Tomar o elegir fotos</button>
    <input type="file" id="archivos" accept="image/*,.heic,.heif" multiple hidden>
    <p class="nota">Puedes elegir varias a la vez. Se comprimen y suben solas; aparecen en la galería de la propiedad en el CRM. Tómalas horizontales y con luz: la primera de la galería será la portada (se puede cambiar después).</p>
    <div class="cuenta" id="cuenta">{{ $total }} fotos en la propiedad</div>
    <div class="grid" id="grid"></div>
</main>
<script>
(function () {
    var URL_SUBIR = @json($subirUrl), CSRF = document.querySelector('meta[name="csrf-token"]').content;
    var total = {{ $total }}, cola = [], activas = 0, heic = null;
    var grid = document.getElementById('grid'), input = document.getElementById('archivos');
    document.getElementById('elegir').onclick = function () { input.click(); };
    input.onchange = function () { Array.prototype.forEach.call(input.files, agregar); input.value = ''; };

    function esHeic(f) { return /heic|heif/i.test(f.type) || /\.(heic|heif)$/i.test(f.name); }
    function cargarHeic() {
        return heic || (heic = new Promise(function (ok, no) { var s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js'; s.onload = ok; s.onerror = no; document.head.appendChild(s); }));
    }
    function comprimir(file) {
        return new Promise(function (resolve) {
            if (!/^image\/(jpeg|png|webp)$/i.test(file.type) || file.size < 1.5 * 1024 * 1024) return resolve(file);
            var u = URL.createObjectURL(file), img = new Image();
            img.onload = function () {
                var k = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(u);
                c.toBlob(function (b) { resolve(b ? new File([b], 'foto.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.86);
            };
            img.onerror = function () { URL.revokeObjectURL(u); resolve(file); };
            img.src = u;
        });
    }
    function preparar(f) {
        return (esHeic(f) ? cargarHeic().then(function () { return window.heic2any({ blob: f, toType: 'image/jpeg', quality: 0.9 }); })
            .then(function (b) { return new File([Array.isArray(b) ? b[0] : b], 'foto.jpg', { type: 'image/jpeg' }); }) : Promise.resolve(f)).then(comprimir);
    }
    function agregar(f) {
        var t = document.createElement('div'); t.className = 't';
        t.innerHTML = '<div class="estado">En espera…</div>';
        if (!esHeic(f)) { var im = document.createElement('img'); im.src = URL.createObjectURL(f); t.prepend(im); }
        grid.prepend(t); cola.push({ f: f, t: t }); siguiente();
    }
    function siguiente() {
        while (activas < 2 && cola.length) {
            activas++;
            (function (it) {
                var e = it.t.querySelector('.estado'); e.textContent = 'Preparando…';
                preparar(it.f).then(function (f) {
                    return new Promise(function (ok, no) {
                        var fd = new FormData(); fd.append('photos[]', f);
                        var x = new XMLHttpRequest(); x.open('POST', URL_SUBIR);
                        x.setRequestHeader('X-CSRF-TOKEN', CSRF); x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                        x.upload.onprogress = function (ev) { if (ev.lengthComputable) e.textContent = 'Subiendo ' + Math.round(ev.loaded / ev.total * 100) + '%'; };
                        x.onload = function () { var j = {}; try { j = JSON.parse(x.responseText); } catch (er) {} (x.status < 300 && j.success) ? ok(j) : no(j.error || (j.errors && Object.values(j.errors)[0][0]) || (x.status === 403 ? 'La liga venció: pide una nueva' : 'No se subió')); };
                        x.onerror = function () { no('Sin conexión'); };
                        x.send(fd);
                    });
                }).then(function (j) {
                    it.t.classList.add('ok'); e.textContent = '✓ Subida';
                    total = j.total; document.getElementById('cuenta').textContent = total + ' fotos en la propiedad';
                }).catch(function (m) {
                    it.t.classList.add('mal'); e.textContent = (m || 'Error') + ' · tocar para reintentar';
                    it.t.onclick = function () { it.t.onclick = null; it.t.classList.remove('mal'); cola.push(it); siguiente(); };
                }).finally(function () { activas--; siguiente(); });
            })(cola.shift());
        }
    }
    window.addEventListener('beforeunload', function (ev) { if (cola.length || activas) { ev.preventDefault(); ev.returnValue = ''; } });
})();
</script>
</body>
</html>
