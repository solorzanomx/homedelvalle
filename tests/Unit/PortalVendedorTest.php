<?php

namespace Tests\Unit;

use Tests\TestCase;

/** Portal del vendedor (2026-12-03, docs/funcionalidades/portal-clientes.md). */
class PortalVendedorTest extends TestCase
{
    public function test_la_valuacion_no_espera_documentos(): void
    {
        $camino = file_get_contents(app_path('Support/CaminoVendedor.php'));
        // Orden que gana la exclusiva: valuación → precio → documentos (en paralelo) → firma
        $this->assertMatchesRegularExpression("/'valuacion'.*'precio'.*'documentos'.*'acuerdo'/s", $camino);
        // La valuación solo se ve finalizada, nunca en borrador
        $this->assertStringContainsString("['final', 'delivered']", $camino);
        $ctl = file_get_contents(app_path('Http/Controllers/Portal/PortalValuacionController.php'));
        $this->assertStringContainsString('CaminoVendedor::valuacionVisible', $ctl);
        // La vista de su camino no depende de portal_etapa (marcaba "Documentación: Completada" sin aprobar)
        $this->assertStringNotContainsString('$etapa ===', file_get_contents(resource_path('views/portal/captacion/show.blade.php')));
        // Incidente 2026-12-11: la valuación finalizada desde la PROPIEDAD se liga sola y la venta en marcha cuenta como firmada
        $this->assertStringContainsString('self::sincronizar($c)', $camino);
        $this->assertStringContainsString("->whereIn('status', ['final', 'delivered'])", $camino);
        $this->assertMatchesRegularExpression('/\$firmado = .*\|\| \$mercado/', $camino);
        // El asesor sale de un campo real (antes advisor_whatsapp, que no existe)
        $this->assertStringNotContainsString('advisor_whatsapp', file_get_contents(resource_path('views/layouts/portal.blade.php')));
    }

    public function test_comprador_y_propietario_tienen_su_inicio(): void
    {
        $dash = file_get_contents(app_path('Http/Controllers/Portal/PortalDashboardController.php'));
        $this->assertStringContainsString("view('portal.comprador'", $dash);
        // El comprador ve lo que le cuadra con la MISMA regla que Enviar a interesados
        $this->assertStringContainsString('inmueblesPara', file_get_contents(app_path('Support/PortalComprador.php')));
        // Ligas a fichas públicas en el dominio del sitio, nunca en el del Portal
        $this->assertStringContainsString("config('app.url')", file_get_contents(app_path('Support/PortalComprador.php')));
        $this->assertStringContainsString('PasoArrendador::para', file_get_contents(resource_path('views/portal/dashboard.blade.php')));
        // "deposito" es el default de la columna: al cliente se le dice "Por definir"
        $this->assertStringContainsString("'deposito' ? 'Por definir'", file_get_contents(resource_path('views/portal/rentals/show.blade.php')));
        // El resumen semanal no depende de la cola
        $this->assertStringNotContainsString('Schedule::job(new \\App\\Jobs\\SendWeeklyPropertySummary', file_get_contents(base_path('routes/console.php')));
    }
}
