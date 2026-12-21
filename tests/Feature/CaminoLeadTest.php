<?php

namespace Tests\Feature;

use App\Support\CaminoLead;
use App\Support\ProtocoloLeads;
use App\Support\RutaHerencia;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** «🧭 Camino de este lead» (2026-12-17): un paso a paso por caso, una sola fuente con el manual. */
class CaminoLeadTest extends TestCase
{
    public function test_cada_caso_tiene_camino_y_el_manual_lo_trae(): void
    {
        foreach (array_keys(ProtocoloLeads::CASOS) as $caso) {
            $this->assertArrayHasKey($caso, CaminoLead::CASO_A_CAMINO, "Caso sin camino: {$caso}");
            $camino = CaminoLead::CASO_A_CAMINO[$caso];
            $this->assertTrue($camino === 'herencia' || isset(CaminoLead::CAMINOS[$camino]), "Camino inexistente: {$camino}");
        }
        foreach (CaminoLead::CAMINOS as $nombre => $pasos) {
            foreach ($pasos as $p) {
                $this->assertNotEmpty($p['titulo'] . $p['hacer'] . $p['herramienta'], $nombre);
            }
        }
        $this->assertStringContainsString('Paso a paso', ProtocoloLeads::manualMarkdown());   // el manual dice lo mismo que la tarjeta
        $this->assertTrue(Route::has('admin.form-submissions.camino'));
        $this->assertStringContainsString("_camino'", file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
        $this->assertStringContainsString("_camino'", file_get_contents(resource_path('views/movil/lead.blade.php')));
    }

    public function test_honorarios_de_herencia(): void
    {
        $this->assertSame(15000, RutaHerencia::HONORARIOS);   // Alejandro 2026-12-20: $15,000 en casos legales
        // 2026-12-21: cotización abierta por caso (se está midiendo): ningún paso ni mensaje da la cifra
        $this->assertStringNotContainsString('$15,000', RutaHerencia::PASOS_REGULARIZACION[5]['objetivo']);
    }
}
