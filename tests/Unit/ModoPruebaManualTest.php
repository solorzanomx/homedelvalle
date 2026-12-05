<?php

namespace Tests\Unit;

use App\Support\ModoPrueba;
use Tests\TestCase;

/** Modo prueba partido en dos (2026-12-04, docs/funcionalidades/modo-prueba-envios.md). */
class ModoPruebaManualTest extends TestCase
{
    private function estado(bool $activo, bool $manuales): void
    {
        $r = new \ReflectionClass(ModoPrueba::class);
        $r->getProperty('memo')->setValue(null, $activo);
        $r->getProperty('memoManuales')->setValue(null, $manuales);
    }

    protected function tearDown(): void
    {
        ModoPrueba::olvidar();
        parent::tearDown();
    }

    public function test_automaticos_detenidos_y_manuales_salen(): void
    {
        $this->estado(true, true);
        $this->assertFalse(ModoPrueba::permitido('cliente@gmail.com'));                              // automático: detenido
        $this->assertTrue(ModoPrueba::manual(fn () => ModoPrueba::permitido('cliente@gmail.com')));  // botón uno a uno: sale
        $this->assertFalse(ModoPrueba::permitido('cliente@gmail.com'));                              // y no se queda "abierto"
        $this->assertTrue(ModoPrueba::permitidoManual('cliente@gmail.com'));
    }

    public function test_si_se_detienen_los_manuales_no_sale_nada(): void
    {
        $this->estado(true, false);
        $this->assertFalse(ModoPrueba::manual(fn () => ModoPrueba::permitido('cliente@gmail.com')));
        $this->assertFalse(ModoPrueba::permitidoManual('cliente@gmail.com'));
    }

    public function test_solo_botones_usan_el_permiso_manual(): void
    {
        // Los automáticos (recordatorios, opinión automática, nutrición, envíos masivos) nunca envuelven en manual()
        foreach (['Console/Commands/SendVisitReminders.php', 'Console/Commands/PedirOpinionVisitas.php', 'Support/LeadNutricion.php', 'Services/InteresadosService.php'] as $f) {
            if (file_exists(app_path($f))) {
                $this->assertStringNotContainsString('ModoPrueba::manual', file_get_contents(app_path($f)), $f);
            }
        }
    }
}
