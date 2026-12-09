<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\BlogLecciones;
use Illuminate\Console\Command;

/** Saca lecciones de los borradores ya revisados (docs/funcionalidades/blog-aprendizaje.md). Cada 30 min. */
class BlogLeccionesCommand extends Command
{
    protected $signature = 'blog:lecciones {--max=5 : Borradores por corrida}';

    protected $description = 'Compara la versión de la IA con la revisada y agrega lecciones a la campaña';

    public function handle(BlogLecciones $lecciones): int
    {
        $posts = Post::whereNotNull('revisado_at')->whereNotNull('body_ia')->whereNull('lecciones_at')
            ->whereNotNull('blog_campaign_id')->orderBy('revisado_at')->limit((int) $this->option('max'))->get();
        foreach ($posts as $p) {
            $nuevas = $lecciones->extraer($p);
            $this->line("#{$p->id} {$p->title}: " . (count($nuevas) ? implode(' | ', $nuevas) : 'sin lecciones nuevas'));
        }

        return self::SUCCESS;
    }
}
