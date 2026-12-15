<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Revisión de Contenido, paso 2 (2026-12-15, docs/funcionalidades/contenido-revision.md):
 * categorías alineadas con los temas del blog (la categoría decide el formulario y el tipo de lead, BlogCluster) y
 * etiquetas sin repetidos. Correr primero con --dry-run: imprime cada cambio sin tocar nada.
 */
class OrdenarCategoriasBlog extends Command
{
    protected $signature = 'blog:ordenar-categorias {--dry-run}';

    protected $description = 'Une categorías repetidas, reparte «Expertos & Insights» por tema y limpia etiquetas repetidas o vacías';

    /** Categoría que se une → la que se queda (mismo tema, así no cambia el formulario de nadie). */
    public const UNIR_CATEGORIAS = [
        'vender-con-estrategia' => 'vender-tu-propiedad',
        'inversion-inmobiliaria' => 'mercado-inmobiliario-cdmx',
    ];

    public const RENOMBRAR = ['mercado-inmobiliario-cdmx' => 'Precios e inversión'];

    /** Etiqueta que se une → la que se queda. */
    public const UNIR_ETIQUETAS = [
        'heredar' => 'herencias', 'paraherederos' => 'herencias',
        'vender' => 'venderpropiedad',
        'invertir' => 'inversion', 'parainversionistas' => 'inversion',
        'usodelsuelo' => 'zonificacion',
    ];

    /** Categoría según el slug de un artículo de «Expertos & Insights» (mismas reglas que BlogRevisorAutomatico). */
    public static function categoriaPorSlug(Post $p): ?string
    {
        $s = (string) $p->slug;

        return match (true) {
            (bool) preg_match('/hered|sucesion|testamento/i', $s) => 'herencias-y-sucesiones',
            \App\Support\BlogCluster::esDeRenta($p) => 'renta-e-inquilinos',
            (bool) preg_match('/constructor|desarroll|predio|terreno|uso-de-suelo|zonific|seduvi|norma-|potencial/i', $s) => 'zonificacion-desarrollo',
            (bool) preg_match('/precio|plusval|invert|inversion|mercado|valor/i', $s) => 'mercado-inmobiliario-cdmx',
            (bool) preg_match('/vender|venta|exclusiva|representacion|notario|gravamen|escritura|comprador|oferta/i', $s) => 'vender-tu-propiedad',
            default => null,
        };
    }

    public function handle(): int
    {
        $seco = (bool) $this->option('dry-run');
        $cat = fn (string $slug) => PostCategory::where('slug', $slug)->first();
        $hacer = fn (callable $f) => $seco ? null : $f();

        DB::transaction(function () use ($seco, $cat, $hacer) {
            foreach (self::UNIR_CATEGORIAS as $de => $a) {
                [$origen, $destino] = [$cat($de), $cat($a)];
                if (! $origen || ! $destino) {
                    continue;
                }
                $n = Post::where('category_id', $origen->id)->count();
                $this->line("Categoría «{$origen->name}» ({$n}) → «{$destino->name}»");
                $hacer(function () use ($origen, $destino) {
                    Post::where('category_id', $origen->id)->update(['category_id' => $destino->id]);
                    $origen->delete();
                });
            }
            foreach (self::RENOMBRAR as $slug => $nombre) {
                if (($c = $cat($slug)) && $c->name !== $nombre) {
                    $this->line("Categoría «{$c->name}» se llama ahora «{$nombre}»");
                    $hacer(fn () => $c->update(['name' => $nombre]));
                }
            }

            if ($expertos = $cat('expertos-insights')) {
                foreach (Post::where('category_id', $expertos->id)->get() as $p) {
                    $nueva = self::categoriaPorSlug($p);
                    $destino = $nueva ? $cat($nueva) : null;
                    $this->line($destino ? "  «{$p->title}» → {$destino->name}" : "  «{$p->title}» → se queda (decidir a mano)");
                    if ($destino) {
                        $hacer(fn () => $p->update(['category_id' => $destino->id]));
                    }
                }
            }

            foreach (self::UNIR_ETIQUETAS as $de => $a) {
                [$origen, $destino] = [Tag::where('slug', $de)->first(), Tag::where('slug', $a)->first()];
                if (! $origen || ! $destino) {
                    continue;
                }
                $this->line("Etiqueta {$origen->name} ({$origen->posts()->count()}) → {$destino->name}");
                $hacer(function () use ($origen, $destino) {
                    $ids = $origen->posts()->pluck('posts.id');
                    $destino->posts()->syncWithoutDetaching($ids);
                    $origen->posts()->detach();
                    $origen->delete();
                });
            }
            // Nunca se borra una etiqueta oficial del generador (BlogAIService::TAGS_CANONICOS), ni una que recibe una
            // fusión, ni Benito Juárez (zona); las demás vacías sí.
            $proteger = array_merge(\App\Services\BlogAIService::TAGS_CANONICOS, ['#BenitoJuárez']);
            $destinos = array_values(self::UNIR_ETIQUETAS);
            foreach (Tag::doesntHave('posts')->get() as $t) {
                if (in_array($t->name, $proteger, true) || in_array($t->slug, $destinos, true) || array_key_exists($t->slug, self::UNIR_ETIQUETAS)) {
                    continue;
                }
                $this->line("Etiqueta {$t->name} sin artículos: se borra");
                $hacer(fn () => $t->delete());
            }
        });

        $this->info($seco ? 'Simulación: no se cambió nada. Sin --dry-run lo aplica.' : 'Listo.');

        return self::SUCCESS;
    }
}
