<?php

namespace Tests\Unit;

use App\Livewire\Forms\ValorInmueble;
use Tests\TestCase;

/** Calculadora "¿Cuánto vale tu inmueble?": capta y no regala (2026-12-03, docs/funcionalidades/calculadora-valor.md). */
class CalculadoraValorTest extends TestCase
{
    public function test_disena_para_captar_y_no_regalar(): void
    {
        $vista = file_get_contents(resource_path('views/livewire/forms/valor-inmueble.blade.php'));
        // Gratis: solo la referencia de su colonia por m²; su rango solo tras el formulario; nunca el valor exacto
        $this->assertStringContainsString("@if(\$paso === 'referencia')", $vista);
        $this->assertStringContainsString("\$resultado['min']", $vista);
        $this->assertStringNotContainsString('total_value_mid', $vista);
        $this->assertStringContainsString('Opinión de Valor completa', $vista);
        $est = file_get_contents(app_path('Support/EstimadorValor.php'));
        $this->assertStringContainsString('MARGEN = 0.10', $est);                         // rango amplio ±10%
        $this->assertStringContainsString('PrecioMercado::homologar', $est);              // el mismo motor de la Opinión de Valor
        $this->assertArrayHasKey('solo_saber', ValorInmueble::INTENCIONES);
        $this->assertStringContainsString("'calculadora_valor' => self::calculadoraValor", file_get_contents(app_path('Support/LeadSituacion.php')));
        $this->assertStringContainsString("'/cuanto-vale-mi-inmueble'", file_get_contents(base_path('routes/web.php')));
    }
}
