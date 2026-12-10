<?php

namespace App\Support;

use App\Actions\FacebookPost\GenerateFacebookPostAction;
use App\Actions\FacebookPost\RenderFacebookPostAction;
use App\Models\FacebookPost;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Piloto automático de redes (2026-12-08, docs/funcionalidades/redes-piloto.md). Alejandro: «necesito algo que lo
 * haga por mí, que aprenda y se autogestione y vaya posteando lo que más funcione».
 *
 * 1. Decide el tema: arma candidatos de lo que ya hay en el CRM (pilares: artículo del blog, propiedad disponible,
 *    prueba social reservada/vendida, reciclaje de lo que mejor funcionó).
 * 2. Aprende: cada post publicado recibe un puntaje (leads >> clics > interacciones > alcance). Por pilar y por diseño
 *    se elige casi siempre lo que mejor rinde (explotar) y 1 de cada 5 veces algo distinto (explorar); los mejores
 *    textos se le dan a Claude como ejemplo.
 * 3. Se autogestiona: arma los posts del día siguiente y los PROGRAMA (silencio = aprobado); avisa al celular para que
 *    Alejandro pueda quitar alguno. Reporte semanal. Interruptor en Posts Facebook.
 */
class RedesPiloto
{
    public const PILARES = [
        'blog' => 'Artículo del blog',
        'propiedad' => 'Propiedad disponible',
        'prueba_social' => 'Reservada / vendida',
        'reciclaje' => 'Repetir lo que mejor funcionó',
    ];

    /** Diseños entre los que elige y aprende (los que mejor se ven con foto en vertical). */
    public const DISENOS = ['fb-foto', 'fb-split-dark'];

    public const HORARIOS = [1 => [[19, 0]], 2 => [[13, 0], [19, 0]], 3 => [[9, 0], [13, 0], [19, 0]]];

    /** Probabilidad de probar algo distinto en lugar de lo que mejor ha funcionado. */
    public const EXPLORAR = 0.2;

    public static function activo(): bool
    {
        return (bool) SiteSetting::first()?->redes_piloto;
    }

    /** Puntaje de un post publicado (null si aún no hay métricas). Leads pesan mucho más que todo lo demás. */
    public static function puntaje(FacebookPost $p): ?float
    {
        $r = $p->resumenMetricas();
        if (! $r) {
            return null;
        }

        return $r['leads'] * 50 + ($r['clics'] ?? 0) * 2 + $r['interacciones'] + ($r['alcance'] ?? 0) * 0.02;
    }

    /**
     * Lo aprendido: promedio de puntaje por pilar, diseño y horario (con un empujón hacia el promedio general cuando
     * hay pocos datos, para no casarse con un post que tuvo suerte).
     *
     * @return array{pilar: array, diseno: array, hora: array, general: float, n: int}
     */
    public static function aprendizaje(): array
    {
        $posts = FacebookPost::where('status', 'published')->whereNotNull('metricas')->get()
            ->map(fn ($p) => ['p' => $p, 's' => self::puntaje($p)])->filter(fn ($x) => $x['s'] !== null);
        $general = $posts->avg('s') ?? 0.0;
        $agrupar = function (callable $clave) use ($posts, $general) {
            return $posts->groupBy(fn ($x) => $clave($x['p']) ?? '—')->map(fn (Collection $g) => [
                'n' => $g->count(),
                'prom' => round(($g->sum('s') + 3 * $general) / ($g->count() + 3), 1),   // suavizado: como si hubiera 3 posts "promedio"
            ])->sortByDesc('prom')->all();
        };

        return [
            'pilar' => $agrupar(fn ($p) => $p->pilar),
            'diseno' => $agrupar(fn ($p) => $p->template),
            'hora' => $agrupar(fn ($p) => $p->published_at?->format('H') . ':00'),
            'general' => round($general, 1),
            'n' => $posts->count(),
        ];
    }

    /** Elige entre opciones: casi siempre la de mejor promedio; a veces otra al azar (explorar). Sin datos, al azar. */
    public static function elegir(array $opciones, array $stats, ?callable $azar = null): string
    {
        $azar ??= fn () => mt_rand() / mt_getrandmax();
        $conDatos = array_values(array_filter($opciones, fn ($o) => isset($stats[$o])));
        if (! $conDatos || $azar() < self::EXPLORAR) {
            return $opciones[array_rand($opciones)];
        }
        usort($conDatos, fn ($a, $b) => $stats[$b]['prom'] <=> $stats[$a]['prom']);
        // Una opción que nunca se ha probado tiene prioridad sobre explotar (hay que conocerla)
        $sinProbar = array_values(array_diff($opciones, array_keys($stats)));

        return $sinProbar ? $sinProbar[0] : $conDatos[0];
    }

    /**
     * Un candidato del pilar, o null si no hay.
     *
     * @return array{source_type:string, source_id:int, title:string, reciclado_de?:int}|null
     */
    public static function candidato(string $pilar, Carbon $cuando): ?array
    {
        $publicadosRecientes = fn (string $tipo, int $dias) => FacebookPost::where('source_type', $tipo)
            ->where('created_at', '>=', now()->subDays($dias))->pluck('source_id');

        switch ($pilar) {
            case 'blog':
                $hechos = FacebookPost::where('source_type', 'blog_post')->pluck('source_id');
                $b = Post::where('status', 'published')->where('published_at', '<=', $cuando->copy()->subHours(2))
                    ->where('published_at', '>=', now()->subDays(60))->whereNotIn('id', $hechos)->latest('published_at')->first();

                return $b ? ['source_type' => 'blog_post', 'source_id' => $b->id, 'title' => $b->title] : null;

            case 'propiedad':
                $p = Property::where('status', 'available')->whereHas('photos')
                    ->whereNotIn('id', $publicadosRecientes('property', 21))
                    ->orderByDesc('is_featured')->orderByDesc('updated_at')->first();

                return $p ? ['source_type' => 'property', 'source_id' => $p->id, 'title' => $p->title] : null;

            case 'prueba_social':
                $hechos = FacebookPost::where('pilar', 'prueba_social')->pluck('source_id');
                $p = Property::whereIn('status', ['reserved', 'sold', 'rented'])->whereHas('photos')
                    ->where('updated_at', '>=', now()->subDays(30))->whereNotIn('id', $hechos)->latest('updated_at')->first();

                return $p ? ['source_type' => 'property', 'source_id' => $p->id, 'title' => $p->title] : null;

            case 'reciclaje':
                $mejor = FacebookPost::where('status', 'published')->whereNotNull('metricas')
                    ->where('published_at', '<=', now()->subDays(60))->whereIn('source_type', ['blog_post', 'property'])->get()
                    ->filter(function ($p) {
                        $yaReciclado = FacebookPost::where('reciclado_de', $p->id)->where('created_at', '>=', now()->subDays(60))->exists();
                        $prop = $p->propiedad();

                        return ! $yaReciclado && ($p->source_type !== 'property' || $prop?->status === 'available');
                    })
                    ->sortByDesc(fn ($p) => self::puntaje($p))->first();

                return $mejor && self::puntaje($mejor) > 0
                    ? ['source_type' => $mejor->source_type, 'source_id' => $mejor->source_id, 'title' => $mejor->title, 'reciclado_de' => $mejor->id]
                    : null;
        }

        return null;
    }

    /** Los mejores textos publicados, para que Claude aprenda el estilo. */
    public static function ejemplos(int $n = 3): string
    {
        return FacebookPost::where('status', 'published')->whereNotNull('metricas')->whereNotNull('caption')->get()
            ->sortByDesc(fn ($p) => self::puntaje($p))->take($n)
            ->map(fn ($p) => '- ' . str_replace("\n", ' ', trim($p->caption)))->implode("\n");
    }

    /**
     * Arma y programa los posts del día $dia (por default mañana) en los horarios libres.
     *
     * @return Collection<int, FacebookPost>
     */
    public function planear(?Carbon $dia = null): Collection
    {
        $s = SiteSetting::first();
        $dia = ($dia ?? now()->addDay())->copy()->startOfDay();
        // Días que ya cubre el plan del mes (RedesEditorial): el piloto no agrega más ese día
        if (FacebookPost::whereNotNull('plan_mes')->whereDate('scheduled_at', $dia->toDateString())->whereNotIn('status', ['failed', 'draft'])->exists()) {
            return collect();
        }
        $horarios = self::HORARIOS[max(1, min(3, (int) ($s?->redes_piloto_por_dia ?: 2)))];
        $apr = self::aprendizaje();
        $hechos = collect();

        foreach ($horarios as [$h, $m]) {
            $cuando = $dia->copy()->setTime($h, $m);
            $ocupado = FacebookPost::whereIn('status', ['scheduled', 'review', 'publishing', 'published'])
                ->whereBetween('scheduled_at', [$cuando->copy()->subMinutes(90), $cuando->copy()->addMinutes(90)])->exists();
            if ($ocupado) {
                continue;
            }
            // Pilar: lo que mejor funciona (o explorar); si no hay candidato, el siguiente
            $pilares = array_keys(self::PILARES);
            $primero = self::elegir($pilares, $apr['pilar']);
            $orden = array_values(array_unique(array_merge([$primero], $pilares)));
            $cand = null;
            // Primero sin repetir pilar en el mismo día; si no hay nada, se permite repetir
            foreach ([true, false] as $sinRepetir) {
                foreach ($orden as $pilar) {
                    if ($sinRepetir && $hechos->contains('pilar', $pilar)) {
                        continue;
                    }
                    $c = self::candidato($pilar, $cuando);
                    if ($c && ! $hechos->contains(fn ($p) => $p->source_type === $c['source_type'] && (int) $p->source_id === (int) $c['source_id'])) {
                        $cand = $c + ['pilar' => $pilar];
                        break 2;
                    }
                }
            }
            if (! $cand) {
                continue;
            }
            $post = $this->crear($cand, $cuando, self::elegir(self::DISENOS, $apr['diseno']));
            if ($post) {
                $hechos->push($post);
            }
        }

        if ($hechos->isNotEmpty()) {
            self::avisar($hechos);
        }

        return $hechos;
    }

    private function crear(array $c, Carbon $cuando, string $diseno): ?FacebookPost
    {
        $post = FacebookPost::create([
            'user_id' => User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->value('id'),
            'title' => $c['title'], 'source_type' => $c['source_type'], 'source_id' => $c['source_id'],
            'pilar' => $c['pilar'], 'piloto' => true, 'reciclado_de' => $c['reciclado_de'] ?? null,
            'template' => $diseno, 'formato' => '4x5',
            'canales' => RedesPublicador::cuentaInstagram() ? ['facebook', 'instagram'] : ['facebook'],
        ]);
        try {
            if ($c['source_type'] === 'property') {
                $t = RedesFotos::textoPropiedad($post->propiedad());
                $post->update(['headline' => $t['headline'], 'subheadline' => $t['subheadline']]);
                $contenido = $t['contenido'];
            } else {
                $contenido = RedesFotos::textoArticulo(Post::findOrFail($c['source_id']));
            }
            RedesFotos::fondoDeOrigen($post);
            if ($c['source_type'] === 'property' || $c['pilar'] === 'reciclaje') {
                RedesFotos::llenarCarrusel($post);
            }
            app(GenerateFacebookPostAction::class)->execute($post, $contenido, self::ejemplos());
            if ($c['source_type'] === 'property') {   // el título de la imagen con los datos reales, no el de la IA
                $post->update(['headline' => $t['headline'], 'subheadline' => $t['subheadline']]);
            }
            app(RenderFacebookPostAction::class)->execute($post->fresh());
            $post->update(['status' => 'scheduled', 'scheduled_at' => $cuando, 'publish_error' => null, 'publish_attempts' => 0]);

            return $post->fresh();
        } catch (\Throwable $e) {
            $post->update(['publish_error' => 'El piloto no pudo prepararlo: ' . mb_substr($e->getMessage(), 0, 300)]);
            Log::error('RedesPiloto: no se pudo preparar', ['post_id' => $post->id, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** Aviso al celular y a la campanita: lo que sale mañana, con liga para quitarlo. Silencio = aprobado. */
    public static function avisar(Collection $posts): void
    {
        $lista = $posts->map(fn ($p) => $p->scheduled_at->format('H:i') . ' · ' . (self::PILARES[$p->pilar] ?? '') . ': ' . $p->title)->implode("\n");
        $titulo = '📱 Mañana salen ' . $posts->count() . ' post(s) en redes';
        $url = route('admin.facebook.index', ['status' => 'scheduled']);
        $admins = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get();
        foreach ($admins as $u) {
            Notification::create(['user_id' => $u->id, 'type' => 'redes', 'title' => $titulo,
                'body' => $lista . "\nSi no quieres alguno, ábrelo y pulsa Quitar. Si no haces nada, se publican.",
                'data' => ['url' => $url]]);
        }
        try {
            AvisosPush::enviar($admins, 'redes', $titulo, 'Toca para revisarlos. Si no haces nada, se publican.', route('admin.facebook.index', ['status' => 'scheduled'], false));
        } catch (\Throwable $e) {
            Log::warning('RedesPiloto: aviso push', ['error' => $e->getMessage()]);
        }
    }

    /** Reporte semanal: qué salió, qué funcionó y qué está aprendiendo. */
    public static function reporteSemanal(): ?string
    {
        $semana = FacebookPost::where('status', 'published')->where('published_at', '>=', now()->subDays(7))->get();
        if ($semana->isEmpty()) {
            return null;
        }
        $mejor = $semana->sortByDesc(fn ($p) => self::puntaje($p) ?? -1)->first();
        $leads = $semana->sum(fn ($p) => $p->resumenMetricas()['leads'] ?? 0);
        $apr = self::aprendizaje();
        $top = collect($apr['pilar'])->keys()->first();
        $texto = "Publicados: {$semana->count()} · Leads por redes: {$leads}.\n"
            . 'Mejor post: ' . $mejor->title . ($mejor->resumenMetricas() ? ' (alcance ' . ($mejor->resumenMetricas()['alcance'] ?? '—') . ', ' . $mejor->resumenMetricas()['interacciones'] . ' interacciones)' : '') . ".\n"
            . ($top && $apr['n'] >= 5 ? 'Lo que mejor funciona hasta ahora: ' . (self::PILARES[$top] ?? $top) . '. El piloto le dará más espacio.' : 'Todavía juntando datos para aprender (' . $apr['n'] . ' posts con resultados).');

        $admins = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get();
        foreach ($admins as $u) {
            Notification::create(['user_id' => $u->id, 'type' => 'redes', 'title' => '📊 Redes: tu semana', 'body' => $texto,
                'data' => ['url' => route('admin.facebook.index', ['status' => 'published'])]]);
        }
        try {
            AvisosPush::enviar($admins, 'redes', '📊 Redes: tu semana', strtok($texto, "\n"), route('admin.facebook.index', ['status' => 'published'], false));
        } catch (\Throwable) {
        }

        return $texto;
    }
}
