<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\EmbudoCanales;
use Tests\TestCase;

/** Embudo por canal (2026-12-09): cada lead cae en su canal (la prioridad importa: redes y cartas ganan). */
class EmbudoCanalesTest extends TestCase
{
    private function lead(array $a): FormSubmission
    {
        return (new FormSubmission())->forceFill($a + ['payload' => []]);
    }

    public function test_canal_de_cada_lead(): void
    {
        $c = fn (array $a) => EmbudoCanales::canal($this->lead($a));
        $this->assertSame('redes', $c(['form_type' => 'contacto', 'utm_campaign' => 'redes-42', 'source_page' => '/blog/x']));
        $this->assertSame('cartas', $c(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'payload' => ['origen' => 'Carta de prospección (predio #2)']]));
        $this->assertSame('portales', $c(['form_type' => 'inmuebles24']));
        $this->assertSame('portales', $c(['form_type' => 'easybroker']));
        $this->assertSame('ficha_sitio', $c(['form_type' => 'interes_inmueble']));
        $this->assertSame('vende_desarrolladora', $c(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/vende-a-desarrolladora']));
        $this->assertSame('blog', $c(['form_type' => 'vendedor_predio', 'payload' => ['origen' => 'blog_calculadora_sucesion']]));
        $this->assertSame('blog', $c(['form_type' => 'vendedor', 'source_page' => '/blog/cuanto-vale']));
        $this->assertSame('analiza_predio', $c(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/analiza-tu-predio']));
        $this->assertSame('calculadora_valor', $c(['form_type' => 'vendedor', 'payload' => ['origen' => 'calculadora_valor']]));
        $this->assertSame('manual', $c(['form_type' => 'contacto', 'payload' => ['alta_desde' => 'whatsapp_app']]));
        $this->assertSame('sitio', $c(['form_type' => 'contacto', 'source_page' => '/contacto']));
        $this->assertSame(50.0, EmbudoCanales::pct(1, 2));
        $this->assertNull(EmbudoCanales::pct(1, 0));
    }
}
