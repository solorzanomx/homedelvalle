<?php

namespace Tests\Unit;

use Tests\TestCase;

/** Presentación Inicial solo con datos reales (2026-12-15, docs/funcionalidades/presentacion-datos-reales.md). */
class PresentacionDatosRealesTest extends TestCase
{
    public function test_no_vuelven_las_cifras_inventadas(): void
    {
        $vistas = ['_layout', 'general', 'venta_residencial', 'venta_constructor', 'venta_comercial', 'renta_residencial', 'renta_comercial'];
        $prohibidas = ['35% menos oferta', '+8.5% anual', '95<span', 'Clientes que<br>nos recomiendan', '30+ desarrolladores', 'cap rate de 6–8%',
            'Cap rate típico', '40+ en nuestra red', '+11% anual', 'vacancia histórica', '+22% en 3 años', 'Vendimos en 42 días',
            'inquilino excelente en 18 días', 'Recibimos 4 ofertas', '$45,000 – $90,000', 'Máximo 20 activos', 'Valuación profesional', 'Área jurídica interna'];
        foreach ($vistas as $v) {
            $html = file_get_contents(resource_path("views/pdf/presentations/{$v}.blade.php"));
            foreach ($prohibidas as $p) {
                $this->assertStringNotContainsString($p, $html, "{$v} trae «{$p}» sin fuente");
            }
        }
        $layout = file_get_contents(resource_path('views/pdf/presentations/_layout.blade.php'));
        $this->assertStringContainsString('PresentacionDatos::renglonesZona(', $layout);   // la zona sale del Observatorio publicado
        $this->assertStringContainsString('PresentacionDatos::enPromocion()', $layout);   // inmuebles en promoción, del CRM
    }

    /** Presentación de la empresa para venta (2026-12-17). */
    public function test_presentacion_empresa_venta(): void
    {
        $m = file_get_contents(resource_path('views/pdf/presentations/_venta-metodo.blade.php'));
        $this->assertStringContainsString('Ana Laura Monsivais<', $m);
        $this->assertStringNotContainsString('Monsivais Flores', $m);   // solo primer apellido (2026-12-20)
        $this->assertStringContainsString('EJEMPLO ILUSTRATIVO', $m);                 // el reporte no es un cliente real
        $this->assertStringContainsString('Lo que sí prometemos', $m);               // se promete el trabajo, no la venta
        $l = file_get_contents(resource_path('views/pdf/presentations/_layout.blade.php'));
        $this->assertStringNotContainsString('45–60', $l);                            // un solo plazo
        $this->assertStringNotContainsString('para su propiedad', $l);                // tú
        $this->assertStringNotContainsString('en 3 días tendrás tu valuación', $l);
        $this->assertStringContainsString("'rcPresentacion' => true", $l);
        // La salida se muestra porque el Acuerdo ya tiene la cláusula (2026-12-27): si alguien quita una, que quite la otra
        $this->assertTrue(\App\Support\PresentacionDatos::SALIDA_POR_INCUMPLIMIENTO);
        $this->assertContains('revision_terminacion', \App\Services\ContratoExclusivaGeneratorService::NUMBERED_CLAUSES);
        $this->assertContains('red_asesores', \App\Services\ContratoExclusivaGeneratorService::NUMBERED_CLAUSES);
        $this->assertStringContainsString('{{dias_decision}}', \App\Services\ContratoExclusivaGeneratorService::DEFAULT_CLAUSES['revision_terminacion']);
        $this->assertStringContainsString('sin costo adicional para el propietario', \App\Services\ContratoExclusivaGeneratorService::DEFAULT_CLAUSES['red_asesores']);
        foreach (glob(resource_path('views/pdf/presentations/*.blade.php')) as $f) {
            $this->assertStringNotContainsString('valuación técnica', file_get_contents($f), basename($f));
        }
    }
}
