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

    /** ¿El artículo habla de rentar? Entonces el recuadro agrega la renta por m² al lado del precio de venta. */
    public static function hablaDeRenta(Post $post): bool
    {
        return (bool) preg_match('/(^|-)rent(a|as|ar|arse|arlo|o)(-|$)/', $post->slug ?? '');
    }

    /**
     * Artículo sin colonia en el slug (p. ej. "vender o rentar mi departamento en Benito Juárez"): una fila por zona del
     * Observatorio con el departamento seminuevo (6–20 años) en venta y, si aplica, en renta. Solo anuncios reales.
     *
     * @return array{filas:list<array{zona:string, url:string, venta:?int, renta:?int}>, anuncios:int, mes:?string, conRenta:bool}
     */
    public static function resumenBj(Post $post): array
    {
        $conRenta = self::hablaDeRenta($post);
        $filas = [];
        $anuncios = 0;
        $periodo = null;
        // roma-sur-doctores es Cuauhtémoc: no va en una tabla titulada "en Benito Juárez".
        foreach (MarketZone::published()->where('slug', '!=', 'roma-sur-doctores')->get() as $zona) {
            $of = MarketZoneSnapshot::oficialesDeZona($zona->id);
            $v = $of['sale']['apartment']['mid'] ?? null;
            $r = $of['rent']['apartment']['mid'] ?? null;
            $v = ($v && $v->es_anuncios_reales && $v->price_m2_avg) ? $v : null;
            $r = ($conRenta && $r && $r->es_anuncios_reales && $r->price_m2_avg) ? $r : null;
            if (! $v && ! $r) {
                continue;
            }
            foreach (array_filter([$v, $r]) as $s) {
                $anuncios += (int) $s->sample_size;
                $periodo = max($periodo ?? $s->period, $s->period);
            }
            $filas[] = ['zona' => $zona->name, 'url' => '/precios/' . $zona->slug, 'venta' => $v ? (int) $v->price_m2_avg : null, 'renta' => $r ? (int) $r->price_m2_avg : null];
        }

        return [
            'filas' => $filas,
            'anuncios' => $anuncios,
            'mes' => $periodo ? Carbon::parse($periodo)->locale('es')->isoFormat('MMMM YYYY') : null,
            'conRenta' => $conRenta && collect($filas)->whereNotNull('renta')->isNotEmpty(),
        ];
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
