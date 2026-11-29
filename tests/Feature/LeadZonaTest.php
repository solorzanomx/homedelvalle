<?php

namespace Tests\Feature;

use App\Support\BenitoJuarezColonias;
use App\Support\LeadZona;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Leads fuera de Benito Juárez (2026-11-29). docs/funcionalidades/leads-fuera-de-zona.md
 */
class LeadZonaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Catálogo de prueba (el real sale de MarketZone/MarketColonia)
        Cache::put('blog_colonias_bj_grouped', ['Del Valle' => ['Del Valle Centro', 'Del Valle Norte'], 'Narvarte' => ['Narvarte Poniente'], 'Portales' => ['Portales Norte']], 60);
        Cache::forget('lead_zona_colonias_bj');
    }

    public function test_detecta_la_zona(): void
    {
        $this->assertSame('fuera', LeadZona::dePayload(['colonia' => BenitoJuarezColonias::FUERA_DE_BJ]));
        $this->assertSame('bj', LeadZona::dePayload(['colonia' => 'Del Valle Centro']));
        $this->assertSame('bj', LeadZona::dePayload(['zonas' => ['Del Valle']]));           // parte del nombre de la colonia
        $this->assertSame('bj', LeadZona::dePayload(['ubicacion' => 'Narvarte Poniente, Benito Juárez']));
        $this->assertSame('bj', LeadZona::dePayload(['predio_colonia' => 'Lo que sea']));     // Analiza tu predio = SEDUVI BJ
        $this->assertSame('fuera', LeadZona::dePayload(['colonia' => 'Coyoacán']));
        $this->assertSame('fuera', LeadZona::dePayload(['colonia' => 'Centro']));             // palabra suelta no cuenta
        $this->assertNull(LeadZona::dePayload(['mensaje' => 'hola']));
        $this->assertNull(LeadZona::dePayload(null));
    }

    public function test_cableado(): void
    {
        $m = file_get_contents(app_path('Models/FormSubmission.php'));
        $this->assertStringContainsString('LeadZona::dePayload', $m);                      // en el setter, no en un evento
        $this->assertArrayHasKey('referido', \App\Support\LeadSeguimiento::MOTIVOS_PERDIDO);
        $this->assertStringContainsString('Referir a un colega', file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
        $this->assertStringContainsString('wire:model.live="zona"', file_get_contents(resource_path('views/livewire/admin/form-submissions-table.blade.php')));
    }
}
