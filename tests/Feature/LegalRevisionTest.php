<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Revisión de Legal (2026-12-15, docs/funcionalidades/legal-revision.md). */
class LegalRevisionTest extends TestCase
{
    public function test_ip_real_detras_de_cloudflare_y_no_se_puede_falsificar(): void
    {
        Route::get('/_prueba-ip', fn () => request()->ip());

        // Desde un rango de Cloudflare: la IP del visitante (X-Forwarded-For)
        $this->get('/_prueba-ip', ['REMOTE_ADDR' => '162.158.91.11', 'HTTP_X_FORWARDED_FOR' => '201.141.20.7'])
            ->assertSee('201.141.20.7');
        $this->get('/_prueba-ip', ['REMOTE_ADDR' => '2606:4700::1', 'HTTP_X_FORWARDED_FOR' => '201.141.20.8'])
            ->assertSee('201.141.20.8');
        // Directo al servidor con la cabecera inventada: se ignora
        $this->get('/_prueba-ip', ['REMOTE_ADDR' => '45.33.10.10', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4'])
            ->assertSee('45.33.10.10')->assertDontSee('1.2.3.4');
    }

    public function test_opinion_de_valor_nunca_se_describe_como_valuacion_formal(): void
    {
        $this->assertStringNotContainsStringIgnoringCase('valuación formal', config('document_registry.opinion_valor.descripcion') ?? json_encode(config('document_registry')));
    }
}
