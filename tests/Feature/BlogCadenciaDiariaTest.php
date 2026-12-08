<?php

namespace Tests\Feature;

use App\Models\BlogCampaign;
use App\Models\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * 2026-12-07: publicar 1 o 2 posts diarios. Antes la campaña solo aceptaba hasta 7/semana y cada aprobado se
 * programaba DESPUÉS del último, así que los días libres de en medio quedaban sin publicar.
 */
class BlogCadenciaDiariaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('posts');
        Schema::dropIfExists('blog_campaigns');
        Schema::create('blog_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('status')->default('draft');
            $t->unsignedTinyInteger('posts_per_week')->default(7);
            $t->unsignedTinyInteger('buffer')->default(3);
            $t->string('publish_hour', 5)->default('08:00');
            $t->timestamps();
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->default(1);
            $t->unsignedBigInteger('blog_campaign_id')->nullable();
            $t->string('title');
            $t->string('slug');
            $t->longText('body');
            $t->string('status')->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
        });
    }

    private function campania(int $porSemana): BlogCampaign
    {
        $c = new BlogCampaign();
        $c->forceFill(['name' => 'Prueba', 'status' => 'active', 'posts_per_week' => $porSemana, 'buffer' => 3, 'publish_hour' => '08:00'])->saveQuietly();

        return $c;
    }

    private function programado(string $fecha): void
    {
        $p = new Post();
        $p->forceFill(['title' => 'X', 'slug' => 'x-' . uniqid(), 'body' => '', 'status' => 'scheduled', 'published_at' => $fecha, 'user_id' => 1])->saveQuietly();
    }

    public function test_diario_llena_el_primer_dia_libre_desde_manana(): void
    {
        Carbon::setTestNow('2026-12-07 21:00');
        $this->programado('2026-12-08 08:00');
        $this->programado('2026-12-10 08:00');

        $this->assertSame('2026-12-09 08:00', $this->campania(7)->nextPublishDate()->format('Y-m-d H:i'));
    }

    public function test_dos_diarios_usan_la_manana_y_la_tarde(): void
    {
        Carbon::setTestNow('2026-12-07 21:00');
        $c = $this->campania(14);
        $this->assertSame('2026-12-08 08:00', $c->nextPublishDate()->format('Y-m-d H:i'));

        $this->programado('2026-12-08 08:00');
        $this->assertSame('2026-12-08 18:00', $c->nextPublishDate()->format('Y-m-d H:i'));

        $this->programado('2026-12-08 18:00');
        $this->assertSame('2026-12-09 08:00', $c->nextPublishDate()->format('Y-m-d H:i'));
    }

    public function test_tres_diarios_usan_manana_mediodia_y_tarde(): void
    {
        Carbon::setTestNow('2026-12-08 21:00');
        $c = $this->campania(21);
        $this->programado('2026-12-09 08:00');
        $this->assertSame('2026-12-09 13:00', $c->nextPublishDate()->format('Y-m-d H:i'));

        $this->programado('2026-12-09 13:00');
        $this->assertSame('2026-12-09 18:00', $c->nextPublishDate()->format('Y-m-d H:i'));

        $this->programado('2026-12-09 18:00');
        $this->assertSame('2026-12-10 08:00', $c->nextPublishDate()->format('Y-m-d H:i'));
    }

    public function test_menos_que_diario_conserva_el_intervalo(): void
    {
        Carbon::setTestNow('2026-12-07 21:00');
        $c = $this->campania(3);
        $p = new Post();
        $p->forceFill(['title' => 'X', 'slug' => 'x-' . uniqid(), 'body' => '', 'status' => 'scheduled', 'published_at' => '2026-12-10 08:00', 'user_id' => 1, 'blog_campaign_id' => $c->id])->saveQuietly();

        $this->assertSame('2026-12-13 08:00', $c->nextPublishDate()->format('Y-m-d H:i'));
    }
}
