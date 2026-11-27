<?php

namespace App\Services;

use App\Models\CatastroPredio;
use App\Models\ZonificacionPredio;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Ficha de un predio de Benito Juárez buscando por calle + número.
 *
 * Junta las DOS bases públicas, que son cosas distintas y por eso confundían en dos pestañas:
 *  - zonificacion_predios (SEDUVI): UNA fila por TERRENO — uso de suelo, niveles, área libre, densidad.
 *  - catastro_predios (catastro 2021): UNA fila por CUENTA PREDIAL — en un edificio, cada depto
 *    es una fila con sus m² de construcción e indiviso de terreno. `fid` = el polígono del predio,
 *    así que todas las cuentas de un mismo edificio comparten `fid`.
 *
 * Las columnas `calle`/`numero` de catastro_predios NO sirven para buscar: el importador tomaba el
 * ÚLTIMO número de la dirección, así que "Bayoneta 6 Depto 202" quedó como número 202. Aquí se busca
 * sobre `calle_numero` (texto original) y el número exterior se saca como el primer número que
 * aparece DESPUÉS del nombre de la calle.
 */
class PredioLookupService
{
    /** Prefijos que la gente escribe o no ("Av.", "Calle"...) — no se usan para buscar. */
    private const PREFIJOS = ['AV', 'AVENIDA', 'CALLE', 'CL', 'C', 'CALZ', 'CALZADA', 'CZDA', 'PRIV', 'PRIVADA', 'CDA', 'CERRADA', 'DE', 'DEL', 'LA', 'LAS', 'LOS', 'EL'];

    private const MAX_CANDIDATOS = 6000;
    public const MAX_UNIDADES = 600;

    public static function normalizar(?string $s): string
    {
        $s = Str::upper(Str::ascii((string) $s));
        $s = preg_replace('/[^A-Z0-9]+/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /** Palabras significativas de la calle buscada (sin "Av.", "Calle", "de"...). */
    public static function palabrasCalle(string $calle): array
    {
        $words = array_values(array_filter(explode(' ', self::normalizar($calle)), fn ($w) => $w !== ''));
        $sig = array_values(array_filter($words, fn ($w) => !in_array($w, self::PREFIJOS, true)));
        return $sig ?: $words;
    }

    /**
     * Separa una dirección de catastro en [número exterior, interior] buscando el primer número
     * que aparece después de la última palabra de la calle. null si la calle no aparece.
     */
    public static function separarNumero(string $calleNumero, array $palabras): ?array
    {
        $tokens = explode(' ', self::normalizar($calleNumero));
        $pos = -1;
        foreach ($palabras as $w) {
            $found = null;
            for ($i = $pos + 1; $i < count($tokens); $i++) {
                if ($tokens[$i] === $w) { $found = $i; break; }
            }
            if ($found === null) return null;
            $pos = $found;
        }
        for ($i = $pos + 1; $i < count($tokens); $i++) {
            if (preg_match('/^\d+[A-Z]?$/', $tokens[$i])) {
                $resto = array_slice($tokens, $i + 1);
                // "1005 A" → número 1005A si lo que sigue es una sola letra suelta
                $num = $tokens[$i];
                if (isset($resto[0]) && preg_match('/^[A-Z]$/', $resto[0]) && count($resto) === 1) {
                    $num .= $resto[0];
                    $resto = [];
                }
                return [$num, trim(implode(' ', $resto))];
            }
        }
        return null;
    }

    /** "CALZ. DE TLALPAN 572 DEPTO. E 706" → "CALZ DE TLALPAN 572" (sin el interior). */
    public static function soloExterior(string $calleNumero, array $palabras): string
    {
        $sep = self::separarNumero($calleNumero, $palabras);
        if (!$sep) return $calleNumero;
        $norm = self::normalizar($calleNumero);
        return $sep[1] !== '' ? trim(Str::beforeLast($norm, ' ' . $sep[1])) : $norm;
    }

    private static function mismoNumero(string $a, string $b): bool
    {
        $a = self::normalizar($a); $b = self::normalizar($b);
        $a = str_replace(' ', '', $a); $b = str_replace(' ', '', $b);
        if ($a === $b) return true;
        // Si el usuario escribió solo "1005", aceptar "1005A"/"1005B" no — pero sí ignorar ceros a la izquierda.
        return ltrim($a, '0') === ltrim($b, '0');
    }

    /**
     * @return array{fichas: array, aviso: ?string}
     */
    public function buscar(string $calle, string $numero, ?string $colonia = null): array
    {
        $palabras = self::palabrasCalle($calle);
        $numero = self::normalizar($numero);
        if (!$palabras || $numero === '') {
            return ['fichas' => [], 'aviso' => 'Escribe la calle y el número.'];
        }
        $like = '%' . implode('%', $palabras) . '%';
        $colNorm = $colonia ? self::normalizar($colonia) : null;

        // ── Catastro: candidatos por calle, filtrados por número exterior real ──
        $q = CatastroPredio::query()->where('calle_numero', 'like', $like);
        if ($colNorm) $q->where('colonia', 'like', '%' . str_replace(' ', '%', $colNorm) . '%');
        $candidatos = $q->limit(self::MAX_CANDIDATOS)->get(['fid', 'calle_numero', 'colonia']);

        $fids = [];
        foreach ($candidatos as $c) {
            $sep = self::separarNumero((string) $c->calle_numero, $palabras);
            if ($sep && self::mismoNumero($sep[0], $numero) && $c->fid) {
                $fids[$c->fid] = true;
            }
        }
        $fids = array_keys($fids);

        $unidadesPorFid = collect();
        if ($fids) {
            $unidadesPorFid = CatastroPredio::whereIn('fid', $fids)
                ->orderBy('fid')->orderBy('fid_2')
                ->limit(self::MAX_UNIDADES * count($fids))
                ->get()
                ->groupBy('fid');
        }

        // ── Zonificación (SEDUVI): calle + número exterior ──
        $zq = ZonificacionPredio::query()->where('calle', 'like', $like);
        if ($colNorm) $zq->where('colonia', 'like', '%' . str_replace(' ', '%', $colNorm) . '%');
        $zonas = $zq->get()->filter(fn ($z) => $z->no_externo !== null && self::mismoNumero((string) $z->no_externo, $numero))->values();

        // ── Armar fichas: una por predio de catastro; la zonificación se pega por colonia ──
        $fichas = [];
        $zonasUsadas = [];
        foreach ($unidadesPorFid as $fid => $unidades) {
            $colCat = self::normalizar($unidades->first()->colonia);
            $zMatch = $zonas->filter(fn ($z) => self::normalizar($z->colonia) === $colCat
                || str_contains(self::normalizar($z->colonia), $colCat) || str_contains($colCat, self::normalizar($z->colonia)));
            if ($zMatch->isEmpty() && $unidadesPorFid->count() === 1) {
                $zMatch = $zonas; // un solo predio: la zonificación es la suya aunque la colonia venga escrita distinto
            }
            foreach ($zMatch->keys() as $k) $zonasUsadas[$k] = true;
            $fichas[] = $this->armarFicha($unidades, $zMatch->values(), $palabras);
        }
        // Zonificación sin cuenta de catastro encontrada
        foreach ($zonas as $k => $z) {
            if (!isset($zonasUsadas[$k])) {
                $fichas[] = $this->armarFicha(collect(), collect([$z]), $palabras);
            }
        }

        $aviso = null;
        if (!$fichas) {
            $aviso = 'No encontramos ese número en esa calle. Prueba sin "Av."/"Calle", con menos palabras de la calle (ej. "San Juan"), o revisa el número.';
        } elseif ($candidatos->count() >= self::MAX_CANDIDATOS) {
            $aviso = 'La calle es muy larga: agrega la colonia para asegurar que no falte ningún resultado.';
        }

        return ['fichas' => $fichas, 'aviso' => $aviso];
    }

    private function armarFicha(Collection $unidades, Collection $zonas, array $palabras): array
    {
        $z = $zonas->first();
        $u0 = $unidades->first();

        // Terreno: SEDUVI primero (es el del lote); si no, la suma de indivisos de catastro.
        $terrenoSeduvi = $z?->superficie ? (float) $z->superficie : null;
        $terrenoCatastro = $unidades->count() ? (float) $unidades->sum(fn ($u) => (float) $u->sup_terreno) : null;
        $terreno = $terrenoSeduvi ?: $terrenoCatastro;

        $niveles = ($z && is_numeric($z->niveles)) ? (int) $z->niveles : null;
        $areaLibre = ($z && is_numeric($z->area_libre)) ? (int) $z->area_libre : null;
        $construible = ($terreno && $niveles !== null && $areaLibre !== null)
            ? round($terreno * (1 - $areaLibre / 100) * $niveles) : null;
        $desplante = ($terreno && $areaLibre !== null) ? round($terreno * (1 - $areaLibre / 100)) : null;

        $m2PorVivienda = ($z && preg_match('/c\/\s*(\d+)\s*m2/i', (string) $z->densidad_d, $m)) ? (int) $m[1] : null;
        $viviendas = ($terreno && $m2PorVivienda) ? (int) floor($terreno / $m2PorVivienda) : null;

        $esCondominio = $unidades->count() > 1;
        $filas = $unidades->map(function ($u) use ($palabras) {
            $sep = self::separarNumero((string) $u->calle_numero, $palabras);
            return [
                'direccion'   => $u->calle_numero,
                'interior'    => $sep ? ($sep[1] !== '' ? $sep[1] : '—') : $u->calle_numero,
                'construccion'=> $u->sup_construccion !== null ? (float) $u->sup_construccion : null,
                'terreno'     => $u->sup_terreno !== null ? (float) $u->sup_terreno : null,
                'anio'        => $u->anio_construccion,
                'valor_suelo' => $u->valor_suelo !== null ? (float) $u->valor_suelo : null,
            ];
        })->values();

        $construcciones = $filas->pluck('construccion')->filter(fn ($v) => $v > 0)->sort()->values();
        $mediana = $construcciones->count()
            ? ($construcciones->count() % 2 ? $construcciones[intdiv($construcciones->count(), 2)]
                : ($construcciones[$construcciones->count() / 2 - 1] + $construcciones[$construcciones->count() / 2]) / 2)
            : null;

        $direccion = $z ? trim($z->calle . ' ' . $z->no_externo) : ($u0 ? self::soloExterior((string) $u0->calle_numero, $palabras) : '');

        return [
            'direccion'        => $direccion,
            'colonia'          => $z?->colonia ?? $u0?->colonia,
            'cp'               => $z?->codigo_postal ? str_pad((string) $z->codigo_postal, 5, '0', STR_PAD_LEFT) : $u0?->codigo_postal,
            'zonificaciones'   => $zonas->map(fn ($x) => [
                'uso' => $x->uso_descri, 'niveles' => $x->niveles, 'area_libre' => $x->area_libre,
                'densidad' => $x->densidad_d, 'minimo_viv' => $x->minimo_viv, 'superficie' => $x->superficie,
            ])->values()->all(),
            'uso'              => $z?->uso_descri,
            'niveles'          => $niveles,
            'area_libre'       => $areaLibre,
            'densidad'         => $z?->densidad_d,
            'minimo_viv'       => ($z && is_numeric($z->minimo_viv)) ? (int) $z->minimo_viv : null,
            'terreno'          => $terreno,
            'terreno_seduvi'   => $terrenoSeduvi,
            'terreno_catastro' => $terrenoCatastro,
            'desplante'        => $desplante,
            'construible'      => $construible,
            'viviendas'        => $viviendas,
            'm2_por_vivienda'  => $m2PorVivienda,
            'liga_seduvi'      => $z?->liga_ciudadana,
            'mapa'             => ($z && $z->latitud && $z->longitud) ? "https://www.google.com/maps?q={$z->latitud},{$z->longitud}" : null,
            'cuentas'          => $unidades->count(),
            'es_condominio'    => $esCondominio,
            'construccion_total' => $unidades->count() ? (float) $unidades->sum(fn ($u) => (float) $u->sup_construccion) : null,
            'anio'             => $unidades->pluck('anio_construccion')->filter()->min(),
            'valor_unitario_suelo' => $u0?->valor_unitario_suelo !== null ? (float) $u0->valor_unitario_suelo : null,
            'mediana_depto'    => $esCondominio ? $mediana : null,
            'unidades'         => $filas->all(),
            'unidades_truncadas' => $unidades->count() >= self::MAX_UNIDADES,
        ];
    }
}
