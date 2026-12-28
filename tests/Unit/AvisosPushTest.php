<?php

namespace Tests\Unit;

use App\Support\AvisosPush;
use Tests\TestCase;

/** Avisos en el teléfono de la app /m (2026-12-04, docs/funcionalidades/seguimiento-movil.md). */
class AvisosPushTest extends TestCase
{
    public function test_reglas(): void
    {
        $this->assertSame(['lead_nuevo', 'resumen', 'visitas', 'opiniones', 'ofertas', 'redes', 'llamadas', 'correos', 'seguridad'], array_keys(AvisosPush::TIPOS));
        $u = new \App\Models\User(['push_avisos' => ['resumen' => false]]);
        $this->assertFalse(AvisosPush::quiere($u, 'resumen'));
        $this->assertTrue(AvisosPush::quiere($u, 'lead_nuevo'));   // todo prendido por default
        // El botón solo pide permiso al tocarlo (iPhone lo exige) y el SW abre la liga del aviso
        $layout = file_get_contents(resource_path('views/movil/_layout.blade.php'));
        $this->assertStringContainsString('Notification.requestPermission()', $layout);
        $this->assertStringContainsString('btn.onclick', $layout);
        // El service worker es archivo fijo (el servidor atiende *.js directo; como ruta de Laravel daba 404)
        $sw = file_get_contents(public_path('hdv-sw.js'));
        $this->assertStringContainsString("register('/hdv-sw.js', { scope: '/m' })", $layout);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
        // Las claves nunca van en el repo
        $this->assertStringContainsString("env('WEBPUSH_PRIVATE_KEY')", file_get_contents(config_path('services.php')));
    }
}
