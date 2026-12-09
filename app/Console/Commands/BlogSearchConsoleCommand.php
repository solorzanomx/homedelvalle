<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Search Console → CRM (docs/funcionalidades/blog-aprendizaje.md). Diario.
 *  - post_search_stats: clics, impresiones y posición por artículo y por día.
 *  - blog_search_queries: búsquedas de los últimos 28 días (todas las páginas), para encontrar temas sin artículo.
 * Necesita una cuenta de servicio de Google con acceso de LECTURA a la propiedad (GSC_CREDENTIALS_PATH, GSC_SITE).
 * Sin configurar, no hace nada.
 */
class BlogSearchConsoleCommand extends Command
{
    protected $signature = 'blog:search-console {--dias=5 : Días hacia atrás (90 en la primera corrida)}';

    protected $description = 'Importa clics, impresiones y búsquedas de Google Search Console';

    public function handle(): int
    {
        $cred = config('services.google_search_console.credentials');
        $site = config('services.google_search_console.site');
        if (! $cred || ! is_file($cred) || ! $site) {
            $this->warn('Search Console no está configurado (GSC_CREDENTIALS_PATH / GSC_SITE).');

            return self::SUCCESS;
        }

        $client = new \Google\Client();
        $client->setAuthConfig($cred);
        $client->addScope(\Google\Service\SearchConsole::WEBMASTERS_READONLY);
        $svc = new \Google\Service\SearchConsole($client);

        $slugs = Post::pluck('id', 'slug');
        $postDe = function (string $url) use ($slugs): ?int {
            return preg_match('#/blog/([a-z0-9\-]+)/?(?:[?\#].*)?$#i', $url, $m) ? ($slugs[$m[1]] ?? null) : null;
        };
        $consulta = function (array $dims, string $desde, string $hasta) use ($svc, $site): array {
            $filas = [];
            for ($inicio = 0; $inicio < 25000; $inicio += 5000) {
                $req = new \Google\Service\SearchConsole\SearchAnalyticsQueryRequest([
                    'startDate' => $desde, 'endDate' => $hasta, 'dimensions' => $dims, 'rowLimit' => 5000, 'startRow' => $inicio,
                ]);
                $rows = $svc->searchanalytics->query($site, $req)->getRows() ?? [];
                array_push($filas, ...$rows);
                if (count($rows) < 5000) {
                    break;
                }
            }

            return $filas;
        };

        // 1) Por artículo y día (Search Console tiene ~2 días de retraso)
        $desde = now()->subDays((int) $this->option('dias') + 2)->toDateString();
        $hasta = now()->subDays(2)->toDateString();
        $n = 0;
        foreach ($consulta(['page', 'date'], $desde, $hasta) as $r) {
            [$pagina, $fecha] = $r->getKeys();
            if (! ($id = $postDe($pagina))) {
                continue;
            }
            DB::table('post_search_stats')->updateOrInsert(['post_id' => $id, 'fecha' => $fecha], [
                'clics' => (int) $r->getClicks(), 'impresiones' => (int) $r->getImpressions(),
                'posicion' => round((float) $r->getPosition(), 2), 'updated_at' => now(), 'created_at' => now(),
            ]);
            $n++;
        }

        // 2) Búsquedas de los últimos 28 días (se reemplazan)
        $filas = collect($consulta(['query', 'page'], now()->subDays(30)->toDateString(), $hasta))->map(function ($r) use ($postDe) {
            [$q, $pagina] = $r->getKeys();

            return ['consulta' => mb_substr($q, 0, 300), 'pagina' => mb_substr($pagina, 0, 500), 'post_id' => $postDe($pagina),
                'clics' => (int) $r->getClicks(), 'impresiones' => (int) $r->getImpressions(), 'posicion' => round((float) $r->getPosition(), 2),
                'created_at' => now(), 'updated_at' => now()];
        });
        DB::transaction(function () use ($filas) {
            DB::table('blog_search_queries')->delete();
            foreach ($filas->chunk(500) as $c) {
                DB::table('blog_search_queries')->insert($c->all());
            }
        });

        $this->info("Search Console: {$n} filas por artículo y {$filas->count()} búsquedas.");

        return self::SUCCESS;
    }
}
