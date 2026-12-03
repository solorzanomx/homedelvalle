<?php

namespace Tests\Unit;

use App\Models\Property;
use Tests\TestCase;

/** Propiedades "capturar una vez" (2026-12-03, docs/funcionalidades/propiedades-captura.md). */
class PropiedadesCapturaTest extends TestCase
{
    public function test_reglas_que_no_se_deben_romper(): void
    {
        // El borrador de la captación es un estado válido del formulario (antes al guardar se volvía "En captación")
        $this->assertArrayHasKey('inactive', Property::STATUSES);
        $ctl = file_get_contents(app_path('Http/Controllers/PropertyController.php'));
        $this->assertStringContainsString("Rule::in(array_keys(Property::STATUSES))", $ctl);
        // Una sola lista de reglas para alta y edición
        $this->assertSame(2, substr_count($ctl, '$this->reglas('));
        // Fotos del alta comprimidas en el navegador (una foto de celular rechazaba todo el formulario)
        // (desde la galería 2026-12-03 el alta usa la misma galería que Editar, que comprime en public/js/galeria-fotos.js)
        $this->assertStringContainsString("@include('properties._galeria'", file_get_contents(resource_path('views/properties/create.blade.php')));
        $this->assertStringContainsString('function comprimir', file_get_contents(public_path('js/galeria-fotos.js')));
        // Nada de ejemplos de Guadalajara
        foreach (['create', 'edit'] as $v) {
            $this->assertStringNotContainsString('Guadalajara', file_get_contents(resource_path("views/properties/{$v}.blade.php")));
        }
        // Mismas opciones que la Opinión de Valor y la valuación se prellena de la propiedad
        $this->assertSame(['excellent', 'good', 'fair', 'poor'], array_keys(Property::CONDITIONS));
        $this->assertArrayHasKey('succession', Property::LEGAL_STATUSES);
        $this->assertStringContainsString('desdePropiedad', file_get_contents(app_path('Http/Controllers/Admin/ValuationController.php')));
        // Los campos nuevos se pueden guardar
        foreach (['floor_number', 'has_elevator', 'exterior_area', 'condition', 'legal_status', 'assigned_user_id', 'monthly_rent_price', 'allows_pets'] as $c) {
            $this->assertContains($c, (new Property())->getFillable());
        }
    }
}
