<?php

namespace Tests\Unit;

use App\Models\FormSubmission;
use App\Support\LeadSituacion;
use Tests\TestCase;

/** La respuesta sugerida primero lee la situación del lead (docs/funcionalidades/ai-respuesta-situacion.md). Datos ficticios. */
class LeadSituacionTest extends TestCase
{
    private function lead(array $attrs): FormSubmission
    {
        $l = new FormSubmission();
        $l->forceFill($attrs + ['full_name' => 'Lead del blog', 'email' => null, 'phone' => '5512345678', 'source_page' => null]);
        $l->setRelation('landingPost', null);

        return $l;
    }

    public function test_lada_estado_y_extranjero(): void
    {
        $this->assertStringContainsString('Quintana Roo', LeadSituacion::lada('984 000 0000'));
        $this->assertStringContainsString('Jalisco', LeadSituacion::lada('+52 33 1234 5678'));
        $this->assertStringContainsString('CDMX', LeadSituacion::lada('5512345678'));
        $this->assertSame('posible número del extranjero', LeadSituacion::lada('+1 305 555 0100'));
        $this->assertNull(LeadSituacion::lada(''));
    }

    public function test_nombre_generico_no_cuenta_como_nombre(): void
    {
        $this->assertNull(LeadSituacion::nombreReal($this->lead([])));
        $this->assertSame('Ana Prueba', LeadSituacion::nombreReal($this->lead(['full_name' => 'Ana Prueba'])));
    }

    public function test_calculadora_de_sucesion_no_vende(): void
    {
        $s = LeadSituacion::para($this->lead([
            'form_type' => 'vendedor_predio', 'phone' => '9840000000',
            'payload' => ['origen' => 'blog_calculadora_sucesion', 'con_testamento' => 'no', 'num_herederos' => 5, 'tiene_escrituras' => 'si'],
        ]));
        $todo = implode(' ', $s['situacion']) . ' ' . implode(' ', $s['evitar']) . ' ' . $s['busca'];
        $this->assertStringContainsString('INTESTADO', $todo);
        $this->assertStringContainsString('5 herederos', $todo);
        $this->assertStringContainsString('NO está decidiendo vender', $todo);
        $this->assertStringContainsString('opinión de valor', $todo);       // en "evitar"
        $this->assertStringContainsString('pesos', $todo);                  // nunca pesos
        $this->assertStringContainsString('Quintana Roo', $todo);
        $this->assertStringContainsString('Solo dejó su WhatsApp', $todo);
    }

    public function test_analiza_predio_solo_saber_no_presiona(): void
    {
        $s = LeadSituacion::para($this->lead([
            'form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'full_name' => 'Ana Prueba', 'email' => 'ana@example.com',
            'payload' => ['relacion' => 'Soy el dueño', 'intencion' => 'Por ahora solo quiero saber'],
        ]));
        $this->assertStringContainsString('sin intención de vender', $s['busca']);
        $this->assertNotEmpty($s['evitar']);
    }

    public function test_el_prompt_lleva_la_situacion_y_la_regla_de_no_vender(): void
    {
        $src = file_get_contents(app_path('Services/AILeadClassifierService.php'));
        $this->assertStringContainsString('LeadSituacion::texto', $src);
        $this->assertStringContainsString('EL PRIMER MENSAJE NO VENDE', $src);
        $this->assertStringNotContainsString('{$lead->full_name}', $src);   // nunca "Hola Lead del blog"
    }
}
