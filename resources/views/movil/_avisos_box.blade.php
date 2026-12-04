{{-- Botón "🔔 Activar avisos" (2026-12-04). Lo enciende el script del layout según el teléfono; oculto si ya están activos. --}}
@if(\App\Support\AvisosPush::configurado())
<div id="avisos-box" hidden style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:12px 14px;margin-bottom:12px;">
    <div data-av="activar" hidden>
        <div style="font-weight:700;margin-bottom:8px;">Recibe un aviso cuando entre un lead o confirme una visita.</div>
        <button type="button" class="btn azul" data-av-btn style="margin:0;">🔔 Activar avisos</button>
    </div>
    <div data-av="instalar" hidden>
        <strong>Para recibir avisos</strong>, primero agrega la app a tu pantalla de inicio: botón <strong>Compartir</strong> → <strong>Agregar a pantalla de inicio</strong>, y ábrela desde el ícono.
    </div>
    <div data-av="bloqueados" hidden>
        <strong>Los avisos están bloqueados.</strong> Actívalos en <strong>Configuración → Notificaciones → Home del Valle</strong> (o en los ajustes del sitio en Chrome) y vuelve a abrir la app.
    </div>
    <div data-av="listo" hidden style="font-weight:700;color:#15803d;">✓ Avisos activados. <a href="{{ route('movil.avisos') }}">Elegir cuáles</a></div>
</div>
@endif
