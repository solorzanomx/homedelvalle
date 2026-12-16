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

    /** La entrega invita a leer el artículo «¿Por qué tu opinión de valor sale más baja…?» con liga personal (2026-12-16). */
    public function test_entrega_con_articulo_de_precio(): void
    {
        $post = new \App\Models\Post(['title' => 'Artículo', 'slug' => \App\Support\EntregaOpinionValor::ARTICULO]);
        $post->id = 7;
        $client = new \App\Models\Client(['name' => 'Ana Pérez']);
        $client->id = 3;
        $v = new \App\Models\PropertyValuation(['input_address' => 'Calle 1']);
        $v->id = 5;

        $sin = \App\Support\EntregaOpinionValor::mensaje($v, $client, null, false);
        $this->assertStringNotContainsString('lectura corta', $sin);
        $wa = \App\Support\EntregaOpinionValor::mensaje($v, $client, null, true, $post);
        $this->assertStringContainsString('lectura corta', $wa);
        $this->assertStringContainsString('/blog/' . \App\Support\EntregaOpinionValor::ARTICULO, $wa);
        $this->assertStringContainsString('c=3', $wa);                                  // liga personal: registra «Abrió el artículo»
        $this->assertStringContainsString('signature=', $wa);
        $correo = \App\Support\EntregaOpinionValor::mensaje($v, $client, null, false, $post);
        $this->assertStringNotContainsString('/blog/', $correo);                        // en el correo va como botón aparte

        // El artículo existe como borrador de material de apoyo, sin portales nombrados
        $m = file_get_contents(database_path('migrations/2026_12_16_120000_seed_posts_cuanto_vale_realmente.php'));
        $this->assertStringContainsString("'" . \App\Support\EntregaOpinionValor::ARTICULO . "'", $m);
        $this->assertStringContainsString("'status' => 'draft'", $m);
        foreach (['material/' . \App\Support\EntregaOpinionValor::ARTICULO . '.html', 'cuanto-vale-realmente-mi-casa-precio-mercado.html'] as $f) {
            $t = file_get_contents(database_path('seeders/blog-posts/' . $f));
            $this->assertDoesNotMatchRegularExpression('/inmuebles24|propiedades\.com|lamudi|vivanuncios|casas y terrenos/i', $t, $f);
            $this->assertStringNotContainsString('valuación formal', $t);
        }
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
