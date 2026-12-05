{{-- "Mis seguimientos" (2026-12-03, docs/funcionalidades/seguimiento-movil.md). Layout propio para celular: letra
     grande, alto contraste, botones del ancho de la pantalla con palabras. Sin Tailwind (CSS aquí) ni menú lateral. --}}
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0E304B">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Home del Valle">
<link rel="manifest" href="{{ route('movil.manifest') }}" crossorigin="use-credentials">
<link rel="apple-touch-icon" sizes="180x180" href="/img/app/icono-180.png">
<link rel="icon" type="image/png" sizes="192x192" href="/img/app/icono-192.png">
<title>Home del Valle</title>
<style>
/* v2 (2026-12-03): letra normal (16 px): el celular de quien la usa ya agranda el texto desde su configuración */
* { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; font-size: 16px; line-height: 1.4; color: #0f172a; background: #f1f5f9; }
.top { background: #0E304B; color: #fff; padding: calc(10px + env(safe-area-inset-top)) 14px 0; position: sticky; top: 0; z-index: 5; }
.top .fila { display: flex; align-items: center; gap: 10px; min-height: 36px; }
.top a.atras { color: #fff; text-decoration: none; font-weight: 700; font-size: 15px; }
.top h1 { font-size: 17px; margin: 0; flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.top .mas { background: #16a34a; color: #fff; text-decoration: none; font-weight: 700; font-size: 14px; padding: 6px 12px; border-radius: 999px; }
.menu { display: flex; margin: 8px -14px 0; border-top: 1px solid rgba(255,255,255,.12); }
.menu a { flex: 1; text-align: center; color: rgba(255,255,255,.7); text-decoration: none; font-size: 13.5px; font-weight: 700; padding: 10px 2px; border-bottom: 3px solid transparent; }
.menu a.on { color: #fff; border-bottom-color: #60a5fa; }
main { padding: 14px 12px calc(28px + env(safe-area-inset-bottom)); max-width: 640px; margin: 0 auto; }
.ok { background: #dcfce7; color: #14532d; border-radius: 12px; padding: 11px 14px; font-weight: 600; margin-bottom: 12px; }
.err { background: #fee2e2; color: #7f1d1d; border-radius: 12px; padding: 11px 14px; font-weight: 600; margin-bottom: 12px; }
.tarjeta { display: block; background: #fff; border-radius: 12px; padding: 12px 14px; margin-bottom: 10px; text-decoration: none; color: inherit; border: 1px solid #e2e8f0; }
.tarjeta.urgente { border-color: #f59e0b; border-width: 2px; }
.tarjeta .nom { font-size: 17px; font-weight: 700; }
.tarjeta .lin { color: #334155; margin-top: 1px; }
.tarjeta .cuando { color: #64748b; font-size: 14px; margin-top: 3px; }
.tarjeta .acc { margin-top: 6px; font-weight: 700; color: #1d4ed8; }
.tarjeta .det { color: #0f172a; font-size: 15px; margin-top: 3px; }
.tarjeta .ori { color: #7c3aed; font-size: 14px; margin-top: 2px; }
.tarjeta .mini { float: right; width: 64px; height: 52px; border-radius: 8px; object-fit: cover; margin-left: 10px; background: #e2e8f0; }
.tarjeta::after { content: ''; display: block; clear: both; }
.tarjeta.con-foto { display: flex; gap: 12px; align-items: center; }
.tarjeta.con-foto img, .tarjeta.con-foto .sinfoto { width: 76px; height: 60px; border-radius: 8px; object-fit: cover; flex-shrink: 0; background: #e2e8f0; }
.btn { display: block; width: 100%; border: 0; border-radius: 12px; padding: 13px 14px; font-size: 16px; font-weight: 700; text-align: center; text-decoration: none; margin-bottom: 10px; cursor: pointer; font-family: inherit; }
.dos { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.dos .btn { margin-bottom: 0; }
.verde { background: #16a34a; color: #fff; }
.azul { background: #1d4ed8; color: #fff; }
.blanco { background: #fff; color: #0f172a; border: 1px solid #cbd5e1; }
.gris { background: #e2e8f0; color: #0f172a; }
.rojo { background: #fff; color: #b91c1c; border: 1px solid #fecaca; }
.caja { background: #fff; border-radius: 12px; padding: 13px 14px; margin-bottom: 12px; }
.dato { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; border-bottom: 1px solid #f1f5f9; }
.dato:last-child { border-bottom: 0; }
.dato span:first-child { color: #64748b; }
.dato span:last-child { text-align: right; font-weight: 600; }
.titulo { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin: 16px 2px 7px; }
.que { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; border-radius: 12px; padding: 12px 14px; font-size: 17px; font-weight: 700; margin-bottom: 12px; }
.pregunta { background: #fef3c7; border: 2px solid #f59e0b; border-radius: 14px; padding: 13px; margin-bottom: 14px; }
.pregunta h2 { margin: 0 0 10px; font-size: 19px; }
.chips { display: flex; gap: 7px; overflow-x: auto; margin-bottom: 10px; padding-bottom: 2px; }
.chips a { white-space: nowrap; text-decoration: none; font-size: 14px; font-weight: 600; padding: 7px 12px; border-radius: 999px; background: #fff; color: #334155; border: 1px solid #cbd5e1; }
.chips a.on { background: #0E304B; color: #fff; border-color: #0E304B; }
textarea, input[type=search], input[type=text], input[type=tel], select { width: 100%; font-size: 16px; padding: 11px 12px; border-radius: 10px; border: 1px solid #cbd5e1; font-family: inherit; background: #fff; }
label.l { display: block; font-weight: 600; margin: 12px 0 5px; }
.rejilla { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.opcion { position: relative; }
.opcion input { position: absolute; opacity: 0; }
.opcion span { display: block; background: #fff; border: 1px solid #cbd5e1; border-radius: 10px; padding: 11px 8px; text-align: center; font-weight: 700; }
.opcion input:checked + span { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
.prop img { width: 100%; height: 130px; object-fit: cover; border-radius: 8px; display: block; margin-bottom: 6px; }
.fotos { display: flex; gap: 8px; overflow-x: auto; margin: -2px -12px 12px; padding: 0 12px; scroll-snap-type: x mandatory; }
.fotos img { width: 86%; height: 220px; object-fit: cover; border-radius: 12px; scroll-snap-align: center; flex-shrink: 0; }
.vacio { background: #fff; border-radius: 12px; padding: 22px 14px; text-align: center; color: #64748b; }
.pie { text-align: center; margin-top: 20px; font-size: 14px; }
.pie a { color: #475569; }
</style>
</head>
<body data-recargar="{{ request()->routeIs('movil.hoy', 'movil.citas', 'movil.leads', 'movil.clientes', 'movil.inmuebles') ? '1' : '0' }}">
<div class="top">
    <div class="fila">
        @hasSection('atras')<a class="atras" href="@yield('atras')">←</a>@endif
        <h1>@yield('titulo', 'Mis seguimientos')</h1>
        <a class="mas" href="{{ route('movil.lead.nuevo') }}">+ Lead</a>
    </div>
    <nav class="menu">
        <a href="{{ route('movil.hoy') }}" class="{{ request()->routeIs('movil.hoy') ? 'on' : '' }}">Hoy</a>
        <a href="{{ route('movil.citas') }}" class="{{ request()->routeIs('movil.citas', 'movil.visita', 'movil.visita.*') ? 'on' : '' }}">Citas</a>
        <a href="{{ route('movil.leads') }}" class="{{ request()->routeIs('movil.leads', 'movil.lead', 'movil.lead.*') ? 'on' : '' }}">Leads</a>
        <a href="{{ route('movil.clientes') }}" class="{{ request()->routeIs('movil.clientes', 'movil.cliente', 'movil.cliente.*') ? 'on' : '' }}">Clientes</a>
        <a href="{{ route('movil.inmuebles') }}" class="{{ request()->routeIs('movil.inmuebles', 'movil.inmueble') ? 'on' : '' }}">Inmuebles</a>
    </nav>
</div>
<main>
    @if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if(session('error'))<div class="ok" style="background:#fef2f2;color:#991b1b;border-color:#fecaca;">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="err">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
    @yield('contenido')
    @if(! empty($deshacer) && now()->timestamp - $deshacer['at'] < 1800)
        <form method="POST" action="{{ route('movil.deshacer') }}">@csrf
            <button class="btn rojo" type="submit">↩️ Me equivoqué: deshacer «{{ $deshacer['texto'] }}»</button>
        </form>
    @endif
    <div class="pie"><a href="{{ route('movil.avisos') }}">🔔 Avisos</a> · <a href="{{ route('admin.dashboard') }}">Abrir la versión completa</a></div>
</main>
<script>
// Avisos en el teléfono (2026-12-04): registra el service worker y maneja el botón "🔔 Activar avisos" (#avisos-box).
(function () {
    var VAPID = @json(config('services.webpush.public_key'));
    var CSRF = @json(csrf_token());
    var box = document.getElementById('avisos-box');
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    var instalada = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    function ver(id) { if (!box) return; box.hidden = false; box.querySelectorAll('[data-av]').forEach(function (e) { e.hidden = e.getAttribute('data-av') !== id; }); }
    function clave(b64) { var p = '='.repeat((4 - b64.length % 4) % 4), r = atob((b64 + p).replace(/-/g, '+').replace(/_/g, '/')), o = new Uint8Array(r.length); for (var i = 0; i < r.length; i++) o[i] = r.charCodeAt(i); return o; }
    function guardar(sub) { return fetch(@json(route('movil.push.suscribir')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: JSON.stringify(sub.toJSON()) }); }
    if (navigator.clearAppBadge) { navigator.clearAppBadge().catch(function () {}); }
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        // En iPhone: fuera de la pantalla de inicio no hay avisos; dentro, hace falta iOS 16.4 o más nuevo
        if (ios) ver(instalada ? 'version' : 'instalar');
        return;
    }
    // Limpieza (2026-12-04): el registro viejo con scope '/m/' tenía su propia suscripción → avisos dobles. Se da de baja.
    if (navigator.serviceWorker.getRegistrations) {
        navigator.serviceWorker.getRegistrations().then(function (regs) {
            regs.forEach(function (r) {
                if (!/\/m\/$/.test(r.scope)) return;
                r.pushManager.getSubscription().then(function (sub) {
                    if (sub) {
                        fetch(@json(route('movil.push.desuscribir')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' }, body: JSON.stringify({ endpoint: sub.endpoint }) });
                        sub.unsubscribe();
                    }
                }).finally(function () { r.unregister(); });
            });
        }).catch(function () {});
    }
    // Archivo fijo en public/ (el servidor atiende *.js directo; una ruta de Laravel daba 404). Scope '/m' SIN diagonal:
    // con '/m/' la pantalla Hoy (/m) quedaba fuera y nunca se activaban los avisos ahí (2026-12-04)
    var registro = navigator.serviceWorker.register('/hdv-sw.js', { scope: '/m' });
    registro.catch(function (e) { if (box) { ver('error'); var d = box.querySelector('[data-av-det]'); if (d) d.textContent = String(e && e.message || e); } });
    if (!box || !VAPID) return;
    var listo = setTimeout(function () { if (box.hidden) ver('error'); }, 8000);
    navigator.serviceWorker.ready.then(function (reg) {
        clearTimeout(listo);
        return reg.pushManager.getSubscription().then(function (sub) {
            if (Notification.permission === 'denied') return ver('bloqueados');
            if (sub) { guardar(sub); box.hidden = true; return; }   // ya activados: se asegura que el CRM tenga este teléfono
            ver('activar');
            var btn = box.querySelector('[data-av-btn]');
            btn.onclick = function () {
                btn.disabled = true; btn.textContent = 'Activando…';
                Notification.requestPermission().then(function (p) {
                    if (p !== 'granted') { ver(p === 'denied' ? 'bloqueados' : 'activar'); btn.disabled = false; btn.textContent = '🔔 Activar avisos'; return; }
                    return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: clave(VAPID) }).then(guardar).then(function () { ver('listo'); });
                }).catch(function () { btn.disabled = false; btn.textContent = '🔔 Activar avisos'; });
            };
        });
    });
})();
</script>
<div id="ptr" style="position:fixed;top:0;left:0;right:0;text-align:center;font-size:14px;font-weight:700;color:#1e3a8a;background:#eff6ff;padding:8px;transform:translateY(-100%);transition:transform .15s;z-index:50;">↓ Suelta para actualizar</div>
<script>
// Actualizar (2026-12-04): la app instalada en iPhone no trae "jalar para recargar" ni se refresca al volver a abrirla.
(function () {
    // 1) Jalar hacia abajo desde arriba → recargar (no si empieza en un campo de texto)
    var y0 = null, listo = false, ptr = document.getElementById('ptr');
    document.addEventListener('touchstart', function (e) {
        y0 = (window.scrollY <= 0 && !/INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) ? e.touches[0].clientY : null; listo = false;
    }, { passive: true });
    document.addEventListener('touchmove', function (e) {
        if (y0 === null) return;
        var d = e.touches[0].clientY - y0;
        listo = d > 90 && window.scrollY <= 0;
        ptr.style.transform = d > 30 ? 'translateY(0)' : 'translateY(-100%)';
        ptr.textContent = listo ? '↻ Suelta para actualizar' : '↓ Jala para actualizar';
    }, { passive: true });
    document.addEventListener('touchend', function () {
        if (listo) { ptr.textContent = 'Actualizando…'; location.reload(); return; }
        ptr.style.transform = 'translateY(-100%)'; y0 = null;
    });
    // 2) Al volver a la app después de 1 minuto o más, se actualiza sola (solo en listas, para no perder lo que escribías)
    var oculta = 0;
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { oculta = Date.now(); return; }
        if (oculta && Date.now() - oculta > 60000 && document.body.dataset.recargar === '1') location.reload();
    });
})();
</script>