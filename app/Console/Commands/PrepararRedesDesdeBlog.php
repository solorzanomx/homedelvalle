<?php

namespace App\Console\Commands;

use App\Actions\FacebookPost\GenerateFacebookPostAction;
use App\Actions\FacebookPost\RenderFacebookPostAction;
use App\Models\FacebookPost;
use App\Models\Post;
use App\Models\User;
use App\Support\RedesFotos;
use App\Support\RedesPublicador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Del blog a las redes (2026-12-08, fase 3): cada artículo programado o publicado recibe su post de redes listo —
 * foto del artículo, texto de Claude, imagen generada— en "Por aprobar", sugerido para el día siguiente a las 19:00.
 * Alejandro solo revisa y aprueba (misma lógica que el blog). Dos por corrida; si algo falla queda en borrador con el
 * motivo y no se vuelve a intentar solo.
 */
class PrepararRedesDesdeBlog extends Command
{
    protected $signature = 'social:preparar-desde-blog {--limite=2}';

    protected $description = 'Prepara el post de redes de cada artículo nuevo del blog (Por aprobar)';

    public function handle(GenerateFacebookPostAction $copy, RenderFacebookPostAction $render): int
    {
        // Con el piloto prendido, él decide qué artículo sale y cuándo (no se llena "Por aprobar" en paralelo)
        if (! config('services.meta.auto_desde_blog', true) || \App\Support\RedesPiloto::activo()) {
            return self::SUCCESS;
        }
        $hechos = FacebookPost::where('source_type', 'blog_post')->whereNotNull('source_id')->pluck('source_id');
        $blogs = Post::whereIn('status', ['scheduled', 'published'])
            ->whereBetween('published_at', [now()->subDays(2), now()->addDays(10)])
            ->whereNotIn('id', $hechos)->orderBy('published_at')->limit((int) $this->option('limite'))->get();

        $autor = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->value('id');
        foreach ($blogs as $blog) {
            $post = FacebookPost::create([
                'user_id' => $autor, 'title' => $blog->title, 'source_type' => 'blog_post', 'source_id' => $blog->id,
                'template' => 'fb-foto', 'formato' => '4x5',
                'canales' => RedesPublicador::cuentaInstagram() ? ['facebook', 'instagram'] : ['facebook'],
            ]);
            try {
                RedesFotos::fondoDeOrigen($post);
                $copy->execute($post, RedesFotos::textoArticulo($blog));
                $render->execute($post->fresh());
                $post->update([
                    'status' => 'review',
                    'scheduled_at' => RedesPublicador::siguienteHorario(\Carbon\Carbon::parse($blog->published_at)->addDay()),
                ]);
                $this->info("Listo para aprobar: {$blog->title}");
            } catch (\Throwable $e) {
                $post->update(['publish_error' => 'No se pudo preparar solo: ' . mb_substr($e->getMessage(), 0, 300)]);
                Log::error('PrepararRedesDesdeBlog', ['blog_id' => $blog->id, 'error' => $e->getMessage()]);
                $this->error("Falló: {$blog->title}");
            }
        }

        return self::SUCCESS;
    }
}
