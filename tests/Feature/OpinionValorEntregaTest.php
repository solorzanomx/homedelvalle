<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Ligar la Opinión de Valor a su cliente/inmueble y entregarla (docs/funcionalidades/opinion-valor-entrega.md). */
class OpinionValorEntregaTest extends TestCase
{
    public function test_rutas_y_candados(): void
    {
        foreach (['admin.valuations.ligar', 'admin.valuations.correo', 'admin.valuations.whatsapp', 'opinion-valor.descargar'] as $r) {
            $this->assertTrue(Route::has($r), $r);
        }
        $c = file_get_contents(app_path('Http/Controllers/Admin/ValuationEntregaController.php'));
        $this->assertStringContainsString('hasValidRelativeSignature()', $c);          // la liga pública solo con firma
        $this->assertStringContainsString('ModoPrueba::manual(fn () => $emailService->send(', $c);   // correo por el candado
        $this->assertStringNotContainsString('Mail::', $c);

        $s = file_get_contents(app_path('Support/EntregaOpinionValor.php'));
        $this->assertStringContainsString('SecureFiles::put($ruta, $bytes)', $s);      // el PDF se guarda de verdad (antes no)
        $this->assertStringContainsString("'status' => 'inactive'", $s);             // inmueble nuevo nace en borrador
        $this->assertStringContainsString('ya tiene otro dueño', $s);                 // nunca le quita el inmueble a otro dueño
        $this->assertStringContainsString("'user_id' =>", $s);                        // interactions.user_id es NOT NULL
        $this->assertStringContainsString('EntregaOpinionValor::guardarPdf', file_get_contents(app_path('Http/Controllers/Admin/ValuationController.php')));
    }

    public function test_liga_sin_firma_da_403(): void
    {
        \Illuminate\Support\Facades\Schema::dropIfExists('property_valuations');
        \Illuminate\Support\Facades\Schema::create('property_valuations', fn (\Illuminate\Database\Schema\Blueprint $t) => [$t->id(), $t->timestamps()]);
        \Illuminate\Support\Facades\DB::table('property_valuations')->insert(['id' => 1]);
        $this->get('/opinion-de-valor/1')->assertStatus(403);
    }

    public function test_presentacion_toma_el_valor_de_la_opinion_de_valor(): void
    {
        $g = file_get_contents(app_path('Services/PresentationGeneratorService.php'));
        $this->assertStringContainsString('public function valuacionDe(', $g);
        $this->assertStringContainsString('if ($vv = $this->valorVenta($captacion))', $g);   // el editor prellena con la valuación
        $this->assertStringContainsString('EstimadorValor::estimar(', $g);                  // sin valuación: el mismo motor
        $this->assertStringContainsString('--hdv-navy: #0d1d35', file_get_contents(resource_path('views/pdf/presentations/_layout.blade.php')));
    }
}
