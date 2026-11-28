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
    private const PREFIJOS = ['AV', 'AVENIDA', 'CALLE', 'CL', 'C', 'CALZ', 'CALZADA', 'CZDA', 'PRIV', 'PRIVADA', 'CDA', 'CERRADA', 'DE', 'DEL', 'LA', 'LAS', 'LOS', 'EL',
        // "Eje 5 Sur Eugenia" se registra a veces solo como "EUGENIA": los ejes y puntos cardinales no ayudan a buscar
        'EJE', 'SUR', 'NORTE', 'ORIENTE', 'PONIENTE', 'OTE', 'PTE', 'NO', 'NUM', 'NUMERO'];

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
        $sig = array_values(array_filter($words, fn ($w) => !in_array($w, self::PREFIJOS, true) && !ctype_digit($w)));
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
                // "1448 BIS" es OTRO número exterior (otro predio), no un interior del 1448 — 2026-11-27:
                // antes el 1448 salía con el catastro del 1448-BIS.
                if (isset($resto[0]) && $resto[0] === 'BIS') {
                    $num .= 'BIS';
                    $resto = array_slice($resto, 1);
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
        // Norma de Ordenación General 11: la fracción de 0.5 o más se redondea hacia arriba
        // (ej. 330 / 50 = 6.6 → 7, igual que la ficha oficial de SEDUVI).
        $viviendas = ($terreno && $m2PorVivienda) ? (int) round($terreno / $m2PorVivienda, 0, PHP_ROUND_HALF_UP) : null;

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

    /**
     * Separa una dirección escrita libre ("Calle Moctezuma 45 Depto 3, Narvarte Poniente",
     * "Eje 5 Sur Eugenia 729-302") en [calle, número, interior]. null si no hay número.
     * El número es el primero que sigue a una palabra de calle y que no es parte del nombre
     * ("Eje 5 Sur", "5 de Mayo").
     */
    public static function parsearDireccion(?string $direccion): ?array
    {
        if (!$direccion) return null;
        foreach (preg_split('/[,;]/', $direccion) as $segmento) {
            $seg = preg_replace('/(\d+)\s*-\s*(\w+)/', '$1 $2', $segmento); // "729-302" → "729 302"
            $seg = preg_replace('/(?<=\s|^)(#|No\.?|Num\.?|Número)\s*(?=\d)/iu', '', $seg);
            $tokens = array_values(array_filter(explode(' ', self::normalizar($seg)), fn ($t) => $t !== ''));
            for ($i = 1; $i < count($tokens); $i++) {
                if (!preg_match('/^\d+[A-Z]?$/', $tokens[$i])) continue;
                $sig = $tokens[$i + 1] ?? null;
                if (in_array($sig, ['SUR', 'NORTE', 'ORIENTE', 'PONIENTE', 'DE'], true)) continue; // parte del nombre
                $calle = implode(' ', array_slice($tokens, 0, $i));
                if (!preg_match('/[A-Z]{3,}/', $calle)) continue;
                return [$calle, $tokens[$i], implode(' ', array_slice($tokens, $i + 1))];
            }
        }
        return null;
    }

    /**
     * Resumen de SEDUVI + catastro para guardar dentro de una valuación (snapshot: aunque el
     * catastro se reimporte, la valuación conserva lo que se consultó ese día).
     * Prioridad: calle/número explícitos; si no, se intenta leer la dirección libre.
     * Devuelve null si no hay con qué buscar; ['encontrado' => false, ...] si se buscó y no hubo.
     */
    public function paraValuacion(?string $calle, ?string $numero, ?string $colonia = null, ?string $interior = null, ?string $direccionLibre = null): ?array
    {
        if ((!$calle || !$numero) && $direccionLibre) {
            $p = self::parsearDireccion($direccionLibre);
            if ($p) {
                [$calle, $numero, $intLibre] = $p;
                $interior = $interior ?: ($intLibre ?: null);
            }
        }
        if (!$calle || !$numero) return null;

        $r = $this->buscar($calle, $numero, $colonia);
        if (!$r['fichas'] && $colonia) {
            // La colonia del CRM puede venir escrita distinto ("Del Valle" vs "DEL VALLE CENTRO"): reintentar sin ella
            $r = $this->buscar($calle, $numero, null);
        }
        $consulta = ['calle' => $calle, 'numero' => $numero, 'colonia' => $colonia, 'interior' => $interior];
        if (!$r['fichas']) {
            return ['encontrado' => false, 'consulta' => $consulta, 'consultado_at' => now()->toDateTimeString()];
        }

        // Si hay varios predios con esa dirección, preferir el de la colonia indicada
        $f = $r['fichas'][0];
        if ($colonia && count($r['fichas']) > 1) {
            $cn = self::normalizar($colonia);
            foreach ($r['fichas'] as $cand) {
                $cc = self::normalizar($cand['colonia']);
                if ($cc && ($cc === $cn || str_contains($cc, $cn) || str_contains($cn, $cc))) { $f = $cand; break; }
            }
        }
        $unidad = null;
        if ($interior && $f['unidades']) {
            $unidad = self::buscarUnidad($f['unidades'], $interior);
        } elseif (count($f['unidades']) === 1) {
            $unidad = $f['unidades'][0];
        }

        $resumen = $f;
        unset($resumen['unidades']);

        return [
            'encontrado'    => true,
            'consulta'      => $consulta,
            'consultado_at' => now()->toDateTimeString(),
            'ficha'         => $resumen,
            'unidad'        => $unidad,
            // Lista corta de las unidades del condominio: para elegir "cuál es la mía" sin volver a consultar
            'unidades'      => ($f['es_condominio'] ?? false) ? array_map(fn ($u) => [
                'interior' => $u['interior'], 'construccion' => $u['construccion'], 'terreno' => $u['terreno'], 'anio' => $u['anio'],
            ], $f['unidades']) : [],
            'otras_fichas'  => count($r['fichas']) - 1,
        ];
    }

    /** "DEL VALLE CENTRO" (catastro) → MarketColonia "Del Valle Centro" del catálogo de mercado. */
    public static function coloniaDeMercado(?string $nombre): ?\App\Models\MarketColonia
    {
        if (!$nombre) return null;
        $n = self::normalizar($nombre);
        $colonias = \App\Models\MarketColonia::published()->get();
        return $colonias->first(fn ($c) => self::normalizar($c->name) === $n)
            ?? $colonias->filter(fn ($c) => str_contains($n, self::normalizar($c->name)) || str_contains(self::normalizar($c->name), $n))
                ->sortByDesc(fn ($c) => strlen($c->name))->first();
    }

    /** Encuentra el depto por su interior: "302" encuentra "DEPTO 302" / "DPTO E 302"; "PH" encuentra "PH 1". */
    public static function buscarUnidad(array $unidades, string $interior): ?array
    {
        $q = self::normalizar($interior);
        $q = trim(preg_replace('/\b(DEPTO|DPTO|DEPARTAMENTO|DEP|INT|INTERIOR|NUM|NO)\b/', '', $q));
        if ($q === '') return null;
        $qTokens = explode(' ', preg_replace('/\s+/', ' ', $q));
        $mejor = null;
        foreach ($unidades as $u) {
            $t = explode(' ', self::normalizar($u['interior']));
            if (array_diff($qTokens, $t) === []) {
                // Preferir la coincidencia más corta ("302" → "DEPTO 302" antes que "EDIF B DEPTO 302")
                if (!$mejor || strlen($u['interior']) < strlen($mejor['interior'])) $mejor = $u;
            }
        }
        return $mejor;
    }
}
