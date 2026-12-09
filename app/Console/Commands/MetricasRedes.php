<?php

namespace App\Console\Commands;

use App\Models\FacebookPost;
use App\Models\SiteSetting;
use App\Support\RedesPublicador;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Métricas de los posts de redes (2026-12-08, fase 4): reacciones, comentarios, compartidos, alcance y clics de
 * Facebook; alcance, me gusta, comentarios y guardados de Instagram; y los leads que llegaron por la liga (UTM).
 * Diario, para lo publicado en los últimos 30 días. Lo que Meta no entregue (permiso read_insights / métrica retirada)
 * se omite sin romper lo demás.
 */
class MetricasRedes extends Command
{
    protected $signature = 'social:metricas {--dias=30}';

    protected $description = 'Trae alcance, interacciones y leads de los posts publicados en Facebook e Instagram';

    public function handle(): int
    {
        $s = SiteSetting::first();
        $token = $s?->fb_page_access_token;
        $graph = RedesPublicador::graph();
        $posts = FacebookPost::where('status', 'published')->where('published_at', '>=', now()->subDays((int) $this->option('dias')))->get();

        foreach ($posts as $post) {
            $m = ['leads' => $post->leads()];
            if ($token && $post->fb_page_post_id) {
                $m['fb'] = array_filter(array_merge(
                    $this->campos("{$graph}/{$post->fb_page_post_id}", $token, 'shares,reactions.summary(total_count).limit(0),comments.summary(total_count).limit(0)', fn ($j) => [
                        'reacciones' => $j['reactions']['summary']['total_count'] ?? null,
                        'comentarios' => $j['comments']['summary']['total_count'] ?? null,
                        'compartidos' => $j['shares']['count'] ?? 0,
                    ]),
                    $this->insights("{$graph}/{$post->fb_page_post_id}/insights", $token, ['post_impressions_unique' => 'alcance', 'post_clicks' => 'clics']),
                ), fn ($v) => $v !== null);
            }
            if ($token && $post->ig_media_id) {
                $m['ig'] = array_filter(array_merge(
                    $this->campos("{$graph}/{$post->ig_media_id}", $token, 'like_count,comments_count', fn ($j) => [
                        'me_gusta' => $j['like_count'] ?? null, 'comentarios' => $j['comments_count'] ?? null,
                    ]),
                    $this->insights("{$graph}/{$post->ig_media_id}/insights", $token, ['reach' => 'alcance', 'saved' => 'guardados', 'shares' => 'compartidos']),
                ), fn ($v) => $v !== null);
            }
            $post->update(['metricas' => $m, 'metricas_at' => now()]);
        }
        $this->info("Métricas actualizadas: {$posts->count()} post(s)");

        return self::SUCCESS;
    }

    private function campos(string $url, string $token, string $fields, callable $map): array
    {
        try {
            $r = Http::timeout(15)->get($url, ['fields' => $fields, 'access_token' => $token]);

            return $r->successful() ? $map($r->json()) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /** Una métrica por llamada: si una no existe o no hay permiso, las demás siguen. */
    private function insights(string $url, string $token, array $metricas): array
    {
        $out = [];
        foreach ($metricas as $metrica => $nombre) {
            try {
                $r = Http::timeout(15)->get($url, ['metric' => $metrica, 'access_token' => $token]);
                $v = $r->successful() ? ($r->json('data.0.values.0.value') ?? $r->json('data.0.total_value.value')) : null;
                if (is_numeric($v)) {
                    $out[$nombre] = (int) $v;
                }
            } catch (\Throwable) {
            }
        }

        return $out;
    }
}
