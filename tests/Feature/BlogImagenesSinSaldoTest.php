<?php

namespace Tests\Feature;

use App\Actions\Blog\GenerateBlogImagesAction;
use App\Models\Post;
use App\Services\BlogCampaignProducer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * 2026-12-06: la cuenta de la API de imágenes se quedó sin saldo; los borradores de campaña salían sin imágenes,
 * sin aviso, y con los {{IMGn}} borrados (ya no había dónde ponerlas al reintentar).
 */
class BlogImagenesSinSaldoTest extends TestCase
{
    private function crearPost(string $body): Post
    {
        if (! Schema::hasTable('posts')) {
            Schema::create('posts', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->default(1);
                $t->string('title');
                $t->string('slug');
                $t->longText('body');
                $t->string('featured_image')->nullable();
                $t->json('image_prompts')->nullable();
                $t->string('status')->default('draft');
                $t->timestamps();
            });
        }
        $p = new Post();
        $p->forceFill([
            'title' => 'Prueba', 'slug' => 'prueba-' . uniqid(), 'body' => $body,
            'image_prompts' => ['featured' => 'a', 'interior_1' => 'b', 'interior_2' => 'c', 'interior_3' => 'd'],
        ])->saveQuietly();

        return $p;
    }

    public function test_sin_saldo_conserva_marcadores_y_avisa_el_motivo(): void
    {
        Storage::fake('public');
        config(['services.openai.api_key' => 'sk-test']);
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'You have no credits remaining. Add credits to continue using the API at https://platform.openai.com/settings/organization/billing/.']], 429)]);

        $post = $this->crearPost('<p>a</p>{{IMG1}}<h2>x</h2>{{IMG2}}<h2>y</h2>{{IMG3}}');
        $errores = app(GenerateBlogImagesAction::class)->execute($post);

        $this->assertCount(4, $errores);
        $this->assertStringContainsString('{{IMG1}}', $post->fresh()->body);
        $this->assertStringContainsString('{{IMG3}}', $post->fresh()->body);
        $this->assertStringContainsString('saldo de OpenAI', BlogCampaignProducer::motivoImagenes($errores));

        // Al aprobar/continuar sin imágenes, nunca queda un {{IMGn}} literal.
        app(GenerateBlogImagesAction::class)->injectIntoBody($post->fresh());
        $this->assertStringNotContainsString('{{IMG', $post->fresh()->body);
    }

    public function test_borrador_que_perdio_marcadores_recibe_sus_imagenes_antes_del_subtitulo(): void
    {
        Storage::fake('public');
        $post = $this->crearPost('<p>intro</p><h2>uno</h2><p>.</p><h2>dos</h2><p>.</p><h2>tres</h2>');
        $post->forceFill(['image_prompts' => array_merge($post->image_prompts, ['path_interior_1' => 'blog/1/interior_1-abc.png'])])->saveQuietly();

        app(GenerateBlogImagesAction::class)->injectIntoBody($post->fresh());
        $body = $post->fresh()->body;

        $this->assertSame(1, substr_count($body, 'interior_1-abc.png'));
        $this->assertLessThan(strpos($body, '<h2>dos</h2>'), strpos($body, 'interior_1-abc.png'));
        $this->assertGreaterThan(strpos($body, '<h2>uno</h2>'), strpos($body, 'interior_1-abc.png'));

        // Otra vez no la duplica.
        app(GenerateBlogImagesAction::class)->injectIntoBody($post->fresh());
        $this->assertSame(1, substr_count($post->fresh()->body, 'interior_1-abc.png'));
    }

    public function test_subir_imagen_a_mano_la_recorta_y_la_pone_en_su_lugar(): void
    {
        Storage::fake('public');
        $post = $this->crearPost('<p>a</p>{{IMG1}}<h2>x</h2>{{IMG2}}<h2>y</h2>{{IMG3}}');
        $tmp = tempnam(sys_get_temp_dir(), 'img') . '.png';
        $gd = imagecreatetruecolor(1376, 768);
        imagepng($gd, $tmp);

        $accion = app(GenerateBlogImagesAction::class);
        $accion->subir($post, 'interior_2', $tmp, 'Sala de un departamento en Narvarte');
        $accion->subir($post, 'featured', $tmp);

        $p = $post->fresh();
        $this->assertStringContainsString('alt="Sala de un departamento en Narvarte"', $p->body);
        $this->assertStringNotContainsString('{{IMG2}}', $p->body);
        $this->assertStringContainsString('{{IMG1}}', $p->body);   // las que faltan esperan su imagen
        $this->assertNotNull($p->featured_image);
        [$w, $h] = getimagesizefromstring(Storage::disk('public')->get($p->image_prompts['path_interior_2']));
        $this->assertSame([1440, 810], [$w, $h]);

        // Reemplazar la misma no la duplica
        $accion->subir($post->fresh(), 'interior_2', $tmp);
        $this->assertSame(1, substr_count($post->fresh()->body, '<figure'));
    }
}
