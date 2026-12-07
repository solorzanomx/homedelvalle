<?php

namespace App\Support;

use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Models\Post;
use Carbon\Carbon;

/**
 * "Respuesta corta" de los artículos para dueños de departamento (2026-12-06): arriba del primer subtítulo, el precio
 * por m² de su zona tal como lo publica el Observatorio — igual que el post de sucesión muestra sus cifras arriba, que
 * es lo que mejor convierte. Solo datos PUBLICADOS de anuncios reales; si no hay, no se muestra nada (nunca un estimado).
 */
class PrecioDepaBlog
{
    /** Palabra del slug → zona del Observatorio (la primera que aparezca en el slug). */
    private const ZONAS = [
        'narvarte' => 'narvarte', 'vertiz' => 'narvarte',
        'del-valle' => 'del-valle',
        'portales' => 'portales',
        'napoles' => 'napoles-florida',
        'xoco' => 'alamos-xoco', 'alamos' => 'alamos-xoco',
        'letran' => 'moderna-letran', 'moderna' => 'moderna-letran',
        'ciudad-de-los-deportes' => 'ciudad-deportes-san-pedro', 'san-pedro' => 'ciudad-deportes-san-pedro',
    ];

    /** @return list<string> slugs de zona (máx. 2) en el orden en que aparecen en el slug del post */
    public static function zonasDe(Post $post): array
    {
        $slug = '-' . ($post->slug ?? '') . '-';
        $hallados = [];
        foreach (self::ZONAS as $palabra => $zona) {
            $pos = strpos($slug, '-' . $palabra . '-');
            if ($pos !== false && ! in_array($zona, $hallados, true)) {
                $hallados[$pos] = $zona;
            }
        }
        ksort($hallados);

        return array_slice(array_values($hallados), 0, 2);
    }

    /**
     * @return list<array{zona:string, url:string, filas:list<array{edad:string, avg:int, low:int, high:int}>, anuncios:int, mes:string}>
     */
    public static function datos(Post $post): array
    {
        $out = [];
        foreach (self::zonasDe($post) as $slugZona) {
            $zona = MarketZone::where('slug', $slugZona)->first();
            if (! $zona) {
                continue;
            }
            $snaps = MarketZoneSnapshot::oficialesDeZona($zona->id)['sale']['apartment'] ?? [];
            $filas = [];
            $anuncios = 0;
            $periodo = null;
            foreach (ObservatorioResumen::EDADES as $edad => $etiqueta) {
                $s = $snaps[$edad] ?? null;
                if (! $s || ! $s->es_anuncios_reales || ! $s->price_m2_avg) {
                    continue;
                }
                $filas[] = ['edad' => $etiqueta, 'avg' => (int) $s->price_m2_avg, 'low' => (int) $s->price_m2_low, 'high' => (int) $s->price_m2_high];
                $anuncios += (int) $s->sample_size;
                $periodo = max($periodo ?? $s->period, $s->period);
            }
            if ($filas) {
                $out[] = [
                    'zona' => $zona->name,
                    'url' => '/precios/' . $zona->slug,
                    'filas' => $filas,
                    'anuncios' => $anuncios,
                    'mes' => Carbon::parse($periodo)->locale('es')->isoFormat('MMMM YYYY'),
                ];
            }
        }

        return $out;
    }
}
