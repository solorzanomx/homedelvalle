<?php

namespace Tests\Feature;

use App\Models\BlogCampaign;
use App\Services\BlogAIService;
use App\Services\BlogCampaignProducer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 2026-12-08: Alejandro escoge los temas (herencias con intención de dinero o plazo) en vez de dejarlos todos a la IA.
 * Los temas a mano entran primero y "Generar más temas" no los borra (antes reemplazaba todo pendiente).
 */
class BlogTemasManualesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('blog_campaigns');
        Schema::create('blog_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('objetivo')->nullable();
            $t->text('mezcla')->nullable();
            $t->text('lecciones')->nullable();
            $t->longText('topics')->nullable();
            $t->string('status')->default('draft');
            $t->unsignedTinyInteger('posts_per_week')->default(7);
            $t->unsignedTinyInteger('buffer')->default(3);
            $t->string('publish_hour', 5)->default('08:00');
            $t->timestamps();
        });
    }

    public function test_parsea_una_linea_por_tema_con_busqueda_y_enfoque(): void
    {
        $temas = BlogCampaign::parseTemasManuales("¿Cuánto tarda un juicio intestamentario en la CDMX? | cuánto tarda un juicio intestamentario | herederos; calculadora\n\ncorto\nSolo título sin más datos aquí");

        $this->assertCount(2, $temas);
        $this->assertSame('¿Cuánto tarda un juicio intestamentario en la CDMX?', $temas[0]['title']);
        $this->assertSame(['cuánto tarda un juicio intestamentario'], $temas[0]['keywords']);
        $this->assertSame('herederos; calculadora', $temas[0]['enfoque']);
        $this->assertTrue($temas[0]['manual']);
        $this->assertSame('pending', $temas[1]['status']);
        $this->assertSame([], $temas[1]['keywords']);
    }

    public function test_generar_mas_temas_conserva_los_manuales_pendientes(): void
    {
        $c = new BlogCampaign();
        $c->forceFill(['name' => 'P', 'topics' => [
            ['title' => 'Manual pendiente', 'status' => 'pending', 'manual' => true],
            ['title' => 'IA pendiente', 'status' => 'pending'],
            ['title' => 'Ya generado', 'status' => 'generated'],
        ]])->saveQuietly();

        $ai = $this->createMock(BlogAIService::class);
        $ai->method('discoverTopics')->willReturn([['title' => 'Nuevo de la IA']]);
        $this->app->instance(BlogAIService::class, $ai);

        app(BlogCampaignProducer::class)->generateMap($c, 5);

        $titulos = collect($c->fresh()->topics)->pluck('title')->all();
        $this->assertContains('Manual pendiente', $titulos);
        $this->assertContains('Ya generado', $titulos);
        $this->assertContains('Nuevo de la IA', $titulos);
        $this->assertNotContains('IA pendiente', $titulos);
    }
}
