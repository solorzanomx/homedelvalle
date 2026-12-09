<?php

namespace App\Console\Commands;

use App\Support\BlogDesempeno;
use App\Support\BlogTitulosGoogle;
use Illuminate\Console\Command;

/**
 * ✏️ Títulos para Google (docs/funcionalidades/blog-aprendizaje.md). Semanal: a los artículos con muchas impresiones y
 * pocos clics les deja 2 propuestas de título/descripción para aprobar con un clic en la campaña.
 */
class BlogProponerTitulosCommand extends Command
{
    protected $signature = 'blog:proponer-titulos {--max=6 : Artículos por corrida}';

    protected $description = 'Propone títulos y descripciones para artículos que Google muestra mucho y reciben pocos clics';

    public function handle(BlogTitulosGoogle $titulos): int
    {
        if (! BlogDesempeno::hayBuscador()) {
            $this->warn('Sin datos de Search Console todavía.');

            return self::SUCCESS;
        }
        $candidatos = BlogDesempeno::paraMejorarTitulo()
            ->filter(fn ($r) => empty($r['post']->propuesta_titulos['opciones']))   // no repetir si ya tiene propuesta sin decidir
            ->take((int) $this->option('max'));
        foreach ($candidatos as $fila) {
            try {
                $ops = $titulos->proponer($fila);
                $this->info("#{$fila['post']->id} {$fila['post']->title}: " . count($ops) . ' opciones');
            } catch (\Throwable $e) {
                $this->error("#{$fila['post']->id}: " . $e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
