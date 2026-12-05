<?php

namespace Tests\Unit;

use App\Models\FormSubmission;
use App\Support\WhatsAppEntrante;
use Tests\TestCase;

/** Leads que escriben por WhatsApp desde el blog (2026-12-05, docs/funcionalidades/blog-whatsapp-rastro.md). */
class BlogWhatsappRastroTest extends TestCase
{
    public function test_lee_la_referencia_y_el_estimado(): void
    {
        $r = WhatsAppEntrante::leer('Hola. Usé la calculadora: mi estimado fue de $108,000 a $219,000. Quiero el desglose (ref: L456)');
        $this->assertSame(456, $r['lead_id']);
        $this->assertSame([108000, 219000], $r['estimado']);
        $this->assertStringNotContainsString('ref:', $r['texto']);
    }

    public function test_calculadora_se_ve_como_sucesion_y_no_como_predio(): void
    {
        $l = new FormSubmission(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_CALCULADORA_SUCESION', 'payload' => []]);
        $this->assertStringStartsWith('Calcular su sucesión', \App\Support\LeadResumen::queQuiere($l));
    }

    public function test_isr_sin_cifras_y_liga_firmada(): void
    {
        $v = file_get_contents(resource_path('views/pdf/desglose-sucesion.blade.php'));
        $this->assertStringContainsString('solo lo calcula el notario', $v);
        $this->assertStringContainsString('URL::hasValidSignature', file_get_contents(app_path('Http/Controllers/GuiaController.php')));
        // Los botones sin formulario pasan por el rastro de clics
        foreach (['blog/_cta-cluster-inline.blade.php', 'blog/_cta-sticky-whatsapp.blade.php'] as $f) {
            $this->assertStringContainsString('BlogWhatsapp::clicUrl', file_get_contents(resource_path('views/' . $f)));
        }
    }
}
