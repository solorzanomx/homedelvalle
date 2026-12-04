// Service worker de la app "Home del Valle" (/m), 2026-12-04. Archivo FIJO en public/: el servidor (aaPanel/nginx)
// atiende directo todo *.js, así que una ruta de Laravel para esto daba 404. Se registra con scope '/m/'.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('push', (e) => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (_) { d = { titulo: 'Home del Valle', cuerpo: e.data ? e.data.text() : '' }; }
    const tareas = [self.registration.showNotification(d.titulo || 'Home del Valle', {
        body: d.cuerpo || '', icon: '/img/email/logo-azul.png', badge: '/img/email/logo-azul.png',
        tag: d.tipo || 'hdv', renotify: true, data: { url: d.url || '/m' },
    })];
    // Número en el ícono (como WhatsApp), si el teléfono lo soporta
    if (typeof d.badge === 'number' && self.navigator && self.navigator.setAppBadge) {
        tareas.push(d.badge > 0 ? self.navigator.setAppBadge(d.badge) : self.navigator.clearAppBadge());
    }
    e.waitUntil(Promise.all(tareas));
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = (e.notification.data && e.notification.data.url) || '/m';
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((ws) => {
        for (const w of ws) { if ('focus' in w) { w.navigate(url); return w.focus(); } }
        return self.clients.openWindow(url);
    }));
});
