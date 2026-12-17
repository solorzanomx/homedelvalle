<?php

namespace Tests\Feature;

use App\Support\GuiasLeads;
use Tests\TestCase;

/**
 * Herencias (2026-12-13, docs/funcionalidades/herencias-seguimiento.md): guía por situación (solo validadas),
 * intención en la calculadora, primer mensaje por caso y nutrición por WhatsApp solo con permiso o si contestó.
 */
class HerenciasSeguimientoTest extends TestCase
{
    public function test_guia_por_situacion_y_reglas(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('site_settings');
        \Illuminate\Support\Facades\Schema::create('site_settings', fn (\Illuminate\Database\Schema\Blueprint $t) => [$t->id(), $t->json('guias_validadas')->nullable(), $t->timestamps()]);
        \Illuminate\Support\Facades\DB::table('site_settings')->insert(['guias_validadas' => null]);
        // Sin validar, todas caen en la ya publicada («sin testamento»)
        $this->assertSame('herencia-sin-testamento', GuiasLeads::paraLeadPayload(['intencion_inmueble' => 'vender'])['slug']);
        $this->assertSame('herencia-sin-testamento', GuiasLeads::paraLeadPayload(['con_testamento' => 'si'])['slug']);
        $this->assertTrue(GuiasLeads::validada('herencia-sin-testamento'));
        // Ya validada, la guía de «vender» es la que le toca a quien quiere vender
        \Illuminate\Support\Facades\DB::table('site_settings')->update(['guias_validadas' => json_encode(['vender-casa-heredada'])]);
        $this->assertSame('vender-casa-heredada', GuiasLeads::paraLeadPayload(['intencion_inmueble' => 'vender'])['slug']);
        foreach (array_keys(GuiasLeads::GUIAS) as $slug) {
            $this->assertTrue(view()->exists(GuiasLeads::GUIAS[$slug]['vista']), $slug);
        }

        $calc = file_get_contents(app_path('Livewire/Blog/SuccessionCalculator.php'));
        $this->assertStringContainsString('#[Locked]', $calc);   // el lead no se puede cambiar desde el navegador
        $this->assertStringContainsString("'intencion_inmueble' => \$v", $calc);

        $sit = file_get_contents(app_path('Support/LeadSituacion.php'));
        $this->assertStringContainsString("\$int === 'vender'", $sit);
        $this->assertStringContainsString('Pedir documentos o todos sus datos en el primer mensaje.', $sit);

        // Nutrición: por WhatsApp solo con permiso o si ya contestó
        $nut = file_get_contents(app_path('Support/LeadNutricion.php'));
        // Misma regla (WhatsApp solo con permiso o si contestó) + quien rechazó un inmueble va solo por correo (2026-12-16)
        $this->assertStringContainsString('$waPermitido = ! $soloCorreo && ($prefiereWa || $lead->permiso_nutricion_at || $lead->responded_at);', $nut);
        $this->assertStringNotContainsString('GuiaIntestado::url', $nut);
    }
}
