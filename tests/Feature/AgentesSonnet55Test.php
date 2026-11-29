<?php

namespace Tests\Feature;

use App\Services\AI\Providers\AnthropicProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Agentes en Sonnet 5.5 (2026-11-29). docs/funcionalidades/agentes-ia-sonnet-5-5.md
 * Con la API simulada (Http::fake, no gasta): lo que se manda a Sonnet 5.5 y cómo se maneja un corte.
 */
class AgentesSonnet55Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key']);
    }

    private function respuesta(array $content, string $stop = 'end_turn'): array
    {
        return ['content' => $content, 'stop_reason' => $stop, 'usage' => ['input_tokens' => 10, 'output_tokens' => 20]];
    }

    public function test_payload_para_sonnet_5_5(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->respuesta([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'x'],
            ['type' => 'text', 'text' => 'Hola'],
        ]))]);

        $txt = (new AnthropicProvider())->complete('Escribe algo', null, ['model' => 'claude-sonnet-5-5', 'max_tokens' => 24000, 'temperature' => 0.7, 'effort' => 'medium']);
        $this->assertSame('Hola', $txt);   // lee por tipo de bloque, no content[0]

        Http::assertSent(function ($r) {
            $b = $r->data();
            return $b['model'] === 'claude-sonnet-5-5'
                && ! array_key_exists('temperature', $b)            // 5.x la rechaza
                && ($b['output_config']['effort'] ?? null) === 'medium'
                && ! isset($b['thinking'])                            // adaptive por default; "disabled" daría 400
                && ! isset($b['tool_choice']);
        });
    }

    public function test_sin_effort_usa_low_en_sonnet_5_x(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->respuesta([['type' => 'text', 'text' => 'ok']]))]);
        (new AnthropicProvider())->complete('x', null, ['model' => 'claude-sonnet-5-5']);
        Http::assertSent(fn ($r) => ($r->data()['output_config']['effort'] ?? null) === 'low');
    }

    public function test_corte_por_max_tokens_da_error_claro(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->respuesta([['type' => 'thinking', 'thinking' => '', 'signature' => 'x']], 'max_tokens'))]);
        $this->expectExceptionMessage('se cortó');
        (new AnthropicProvider())->complete('x', null, ['model' => 'claude-sonnet-5-5', 'max_tokens' => 100, '_service' => 'valuation.narrative']);
    }

    public function test_migracion_y_panel(): void
    {
        $m = file_get_contents(database_path('migrations/2026_11_29_220000_migrar_agentes_a_sonnet_5_5.php'));
        $this->assertStringContainsString("where('model', 'claude-sonnet-4-6')", $m);   // solo los que siguen en 4.6
        $this->assertStringContainsString("env('ANTHROPIC_MODEL', 'claude-sonnet-5-5')", file_get_contents(config_path('ai.php')));
        $this->assertArrayHasKey('effort', \App\Models\AiAgentConfig::make(['effort' => 'low'])->getAttributes());
        $this->assertStringContainsString('name="effort"', file_get_contents(resource_path('views/admin/settings/ai.blade.php')));
    }

    public function test_leer_documentos_va_en_haiku_5_5_barato(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response($this->respuesta([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'x'], ['type' => 'text', 'text' => '{"ok":true}'],
        ]))]);
        $txt = (new AnthropicProvider())->completeVision(base64_encode('x'), 'image/jpeg', 'Lee la INE');
        $this->assertSame('{"ok":true}', $txt);
        Http::assertSent(fn ($r) => $r->data()['model'] === 'claude-haiku-5-5'
            && ! array_key_exists('temperature', $r->data())
            && ($r->data()['output_config']['effort'] ?? null) === 'low'
            && ! isset($r->data()['fallbacks']));                    // Haiku 5.5 no tiene respaldo del servidor
    }

    public function test_menor_costo_cableado(): void
    {
        $this->assertSame('claude-haiku-5-5', \App\Services\DocumentQualityService::MODEL);
        $fb = file_get_contents(app_path('Actions/FacebookPost/GenerateFacebookPostAction.php'));
        $this->assertStringNotContainsString("post('https://api.anthropic.com", $fb);   // ya no llama directo
        $this->assertStringContainsString("'model' => 'claude-sonnet-5-5'", $fb);
        $this->assertStringNotContainsString("json('content.0.text'", $fb);   // leía el primer bloque
        $m = file_get_contents(database_path('migrations/2026_11_29_230000_agentes_ia_menor_costo.php'));
        $this->assertStringContainsString("'model' => 'claude-haiku-5-5'", $m);
    }
}
