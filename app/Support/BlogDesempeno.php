<?php

namespace App\Support;

use App\Models\BlogWaClic;
use App\Models\FormSubmission;
use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Qué está funcionando en el blog (2026-12-09, docs/funcionalidades/blog-aprendizaje.md).
 *
 * Puntaje por artículo, por mes publicado (para no castigar a los nuevos):
 *   lead que avanzó (cliente / ganado) ×50 · lead ×20 · lead que contestó ×10 · clic de WhatsApp ×5
 *   · clic de Google ×1 · 100 impresiones ×1 · 100 vistas ×1
 * Se agrupa por TIPO (casas y predios / venta de departamento / renta / herencias / colonias) y alimenta
 * «Generar más temas»: 70 % en lo que funciona, 20 % variaciones de los ganadores, 10 % exploración.
 * Search Console (post_search_stats, blog_search_queries) es opcional: sin él, cuenta leads, WhatsApp y vistas.
 */
class BlogDesempeno
{
    public const TIPOS = [
        'predios' => 'Casas y predios (constructoras)',
        'depa_venta' => 'Vender departamento',
        'renta' => 'Rentar mi inmueble',
        'herencias' => 'Herencias y sucesiones',
        'colonias' => 'Guías de colonia y precios',
        'otros' => 'Otros',
    ];

    /** Mínimo de artículos con 3+ semanas publicados para que el aprendizaje opine. */
    public const MINIMO_POSTS = 5;

    public static function tipo(Post $p): string
    {
        $c = BlogCluster::forPost($p);
        $slug = (string) $p->slug;

        return match (true) {
            $c === BlogCluster::HERENCIAS => 'herencias',
            $c === BlogCluster::RENTA_PROPIETARIO => 'renta',
            (bool) preg_match('/departamento|(^|-)depa(-|$)/i', $slug) => 'depa_venta',
            $c === BlogCluster::TERRENO_DESARROLLADORA || (bool) preg_match('/casa|terreno|predio|esquina|zonificacion|uso-de-suelo|desarrollador|constructora/i', $slug) => 'predios',
            in_array($c, [BlogCluster::GUIAS_COLONIA, BlogCluster::PRECIOS_INVERSION], true) => 'colonias',
            default => 'otros',
        };
    }

    public static function hayBuscador(): bool
    {
        return Schema::hasTable('post_search_stats') && DB::table('post_search_stats')->exists();
    }

    /** Una fila por artículo publicado, con su puntaje por mes. */
    public static function porPost(): Collection
    {
        $posts = Post::with('category')->where('status', 'published')->whereNotNull('published_at')->get();
        if ($posts->isEmpty()) {
            return collect();
        }
        $ids = $posts->pluck('id');
        $leads = FormSubmission::whereIn('landing_post_id', $ids)->whereNull('duplicate_of_id')
            ->selectRaw('landing_post_id as id, COUNT(*) as n, SUM(CASE WHEN responded_at IS NOT NULL THEN 1 ELSE 0 END) as contestaron, SUM(CASE WHEN client_id IS NOT NULL OR status = ? THEN 1 ELSE 0 END) as avanzaron, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as n90', ['won', now()->subDays(90)])
            ->groupBy('landing_post_id')->get()->keyBy('id');
        $wa = Schema::hasTable('blog_wa_clics')
            ? BlogWaClic::humanos()->whereIn('post_id', $ids)->selectRaw('post_id as id, COUNT(*) as n')->groupBy('post_id')->pluck('n', 'id') : collect();
        $gsc = self::hayBuscador()
            ? DB::table('post_search_stats')->whereIn('post_id', $ids)->where('fecha', '>=', now()->subDays(90)->toDateString())
                ->selectRaw('post_id as id, SUM(clics) as clics, SUM(impresiones) as impresiones, SUM(posicion * impresiones) / NULLIF(SUM(impresiones), 0) as posicion')->groupBy('post_id')->get()->keyBy('id')
            : collect();

        return $posts->map(function (Post $p) use ($leads, $wa, $gsc) {
            $l = $leads[$p->id] ?? null;
            $g = $gsc[$p->id] ?? null;
            $dias = max(7, (int) $p->published_at->diffInDays(now()));
            $r = [
                'post' => $p, 'tipo' => self::tipo($p), 'dias' => $dias,
                'leads' => (int) ($l->n ?? 0), 'contestaron' => (int) ($l->contestaron ?? 0), 'avanzaron' => (int) ($l->avanzaron ?? 0),
                'wa' => (int) ($wa[$p->id] ?? 0), 'vistas' => (int) $p->views_count,
                'clics' => (int) ($g->clics ?? 0), 'impresiones' => (int) ($g->impresiones ?? 0), 'posicion' => $g?->posicion ? round((float) $g->posicion, 1) : null,
            ];
            // Leads por cada 100 clics de Google (misma ventana de 90 días); null con pocos clics para no exagerar
            $r['leads90'] = (int) ($l->n90 ?? 0);
            $r['conversion'] = $r['clics'] >= 20 ? round($r['leads90'] * 100 / $r['clics'], 1) : null;
            $r['ctr'] = $r['impresiones'] ? round($r['clics'] * 100 / $r['impresiones'], 1) : null;
            $bruto = $r['avanzaron'] * 50 + $r['leads'] * 20 + $r['contestaron'] * 10 + $r['wa'] * 5
                + $r['clics'] + $r['impresiones'] / 100 + $r['vistas'] / 100;   // un lead vale más que 400 vistas (hay bots)
            $r['puntaje'] = round($bruto / min($dias, 90) * 30, 1);   // puntos por mes (con tope de 90 días para comparar)

            return $r;
        })->sortByDesc('puntaje')->values();
    }

    /** 🚨 Artículos con tráfico de Google y cero leads en 90 días: el problema es el CTA o la promesa, no el SEO. */
    public static function sinLeads(?Collection $filas = null): Collection
    {
        return ($filas ?? self::porPost())->filter(fn ($r) => $r['clics'] >= 40 && $r['leads90'] === 0)->sortByDesc('clics')->values();
    }

    /**
     * ✏️ Google los muestra mucho y casi nadie entra: candidatos a título/descripción nuevos (nunca slug).
     * 800+ impresiones en 90 días, posición ≤ 12, CTR < 2.5 %, y sin un cambio de título en los últimos 45 días.
     */
    public static function paraMejorarTitulo(?Collection $filas = null): Collection
    {
        return ($filas ?? self::porPost())->filter(fn ($r) => $r['impresiones'] >= 800 && ($r['posicion'] ?? 99) <= 12
            && ($r['ctr'] ?? 100) < 2.5
            && (! $r['post']->titulo_aplicado_at || $r['post']->titulo_aplicado_at->lt(now()->subDays(45))))
            ->sortByDesc('impresiones')->values();
    }

    /** CTR de un artículo entre dos fechas (para medir antes / después de cambiar el título). */
    public static function ctr(int $postId, \DateTimeInterface $desde, ?\DateTimeInterface $hasta = null): ?array
    {
        if (! self::hayBuscador()) {
            return null;
        }
        $g = DB::table('post_search_stats')->where('post_id', $postId)->where('fecha', '>=', $desde->format('Y-m-d'))
            ->when($hasta, fn ($q) => $q->where('fecha', '<', $hasta->format('Y-m-d')))
            ->selectRaw('SUM(clics) as clics, SUM(impresiones) as impresiones')->first();

        return $g && $g->impresiones ? ['ctr' => round($g->clics * 100 / $g->impresiones, 1), 'clics' => (int) $g->clics, 'impresiones' => (int) $g->impresiones] : null;
    }

    /** Totales por tipo, de mejor a peor. */
    public static function porTipo(?Collection $filas = null): Collection
    {
        $filas ??= self::porPost();

        return $filas->groupBy('tipo')->map(fn ($g, $tipo) => [
            'tipo' => $tipo, 'nombre' => self::TIPOS[$tipo] ?? $tipo, 'posts' => $g->count(),
            'leads' => $g->sum('leads'), 'avanzaron' => $g->sum('avanzaron'), 'clics' => $g->sum('clics'),
            'puntaje' => round($g->avg('puntaje'), 1),
        ])->sortByDesc('puntaje')->values();
    }

    /** Búsquedas por las que salimos en Google sin un artículo que las responda bien (los mejores temas nuevos). */
    public static function huecos(int $n = 15): Collection
    {
        if (! Schema::hasTable('blog_search_queries')) {
            return collect();
        }

        // Por búsqueda (sumando todas las páginas): 15+ impresiones y ningún artículo nuestro arriba de la posición 10.
        // Sin la marca, direcciones ni colonias sueltas (2026-12-27: «home del valle», «vista melbourne 1956», «del valle
        // centro» salían como «temas» y la IA podía escribir de ellos).
        return DB::table('blog_search_queries')
            ->selectRaw('consulta, SUM(impresiones) as impresiones, SUM(clics) as clics, MIN(posicion) as posicion, MAX(post_id) as post_id')
            ->groupBy('consulta')
            ->havingRaw('SUM(impresiones) >= 15 AND (MAX(post_id) IS NULL OR MIN(posicion) > 10)')
            ->orderByDesc('impresiones')->limit($n * 3)->get()
            ->filter(fn ($h) => self::esTema((string) $h->consulta))->take($n)->values();
    }

    /** ¿Una búsqueda sirve como tema? No la marca, no una dirección (calle + número), no el nombre de una colonia solo. */
    public static function esTema(string $consulta): bool
    {
        $q = trim(mb_strtolower($consulta));
        if ($q === '' || str_contains($q, 'home del valle') || str_contains($q, 'homedelvalle')) {
            return false;
        }
        $palabras = preg_split('/\s+/', $q);
        if (count($palabras) <= 4 && preg_match('/\b\d{2,5}\b/', $q) && ! preg_match('/\b20\d\d\b/', $q)) {
            return false;   // «vista melbourne 1956», «providencia 1122»: una dirección, no un tema
        }
        $sinColonia = trim(preg_replace('/^(colonia|col\.?)\s+/', '', $q));
        $colonias = collect(\App\Support\BenitoJuarezColonias::validValues())->map(fn ($c) => mb_strtolower(trim((string) $c)));

        return ! $colonias->contains($sinColonia) && ! in_array($sinColonia, ['benito juarez', 'benito juárez', 'cdmx'], true);
    }

    /**
     * 🏆 Los que de verdad convierten (2026-12-27): solo artículos con leads, por leads cada 100 clics y luego por leads.
     * Antes se ordenaba por puntos y 6 de los 8 «ganadores» que recibía la IA tenían 0 leads (tráfico de Google/vistas).
     */
    public static function ganadores(?Collection $filas = null, int $n = 8): Collection
    {
        return ($filas ?? self::porPost())->filter(fn ($r) => $r['leads'] > 0)
            ->sortByDesc(fn ($r) => [$r['conversion'] ?? 0, $r['leads']])->take($n)->values();
    }

    /** Lo que se le pasa a la IA al generar el mapa de temas. Vacío si todavía no hay datos suficientes. */
    public static function resumenParaPrompt(): string
    {
        $filas = self::porPost();
        $maduros = $filas->filter(fn ($r) => $r['dias'] >= 21);
        if ($maduros->count() < self::MINIMO_POSTS) {
            return '';
        }
        $tipos = self::porTipo($maduros)->map(fn ($t) => "  - {$t['nombre']}: {$t['puntaje']} pts/mes promedio · {$t['leads']} leads · {$t['posts']} artículos")->implode("\n");
        $ganadores = self::ganadores($maduros)->map(fn ($r) => '  - «' . $r['post']->title . "» ({$r['leads']} leads"
            . ($r['conversion'] !== null ? ", {$r['conversion']} leads por cada 100 clics" : '') . ')')->implode("\n");
        $traficoSinLeads = self::sinLeads($maduros)->take(6)->map(fn ($r) => '  - «' . $r['post']->title . "» ({$r['clics']} clics de Google, 0 leads)")->implode("\n");
        $flojos = $maduros->filter(fn ($r) => $r['dias'] >= 30 && $r['leads'] === 0)->sortBy('puntaje')->take(6)
            ->map(fn ($r) => '  - «' . $r['post']->title . '»')->implode("\n");
        $huecos = self::huecos()->map(fn ($h) => "  - \"{$h->consulta}\" ({$h->impresiones} impresiones en 28 días" . ($h->posicion ? ', posición ' . round($h->posicion) : '') . ')')->implode("\n");

        return "DESEMPEÑO REAL DEL BLOG (datos del CRM: leads, WhatsApp, Google). APRENDE DE ESTO:\n"
            . "Reparte los temas así: ~70 % en los tipos y formatos que más funcionan, ~20 % variaciones de los artículos ganadores (otro ángulo u otra colonia, SIN competir por la misma búsqueda), ~10 % exploración de algo nuevo.\n"
            . "Por tipo (de mejor a peor):\n{$tipos}\n"
            . ($ganadores ? "Artículos ganadores: los ÚNICOS que dan leads (imita su intención de búsqueda: una pregunta de dinero o de plazo con una herramienta que la responde):\n{$ganadores}\n" : '')
            . ($traficoSinLeads ? "Atraen visitas de Google pero NO dan leads (no los imites tal cual; si escribes algo parecido, llévalo a una decisión con dinero o plazo):\n{$traficoSinLeads}\n" : '')
            . ($flojos ? "Artículos que NO están dando leads (evita temas parecidos o cambia el enfoque):\n{$flojos}\n" : '')
            . ($huecos ? "Búsquedas reales en Google donde aparecemos sin un artículo que las responda (son los mejores temas nuevos; si encaja, usa la búsqueda casi literal como keyword):\n{$huecos}\n" : '');
    }
}
