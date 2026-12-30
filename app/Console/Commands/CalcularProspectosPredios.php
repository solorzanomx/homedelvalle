<?php

namespace App\Console\Commands;

use App\Models\CatastroPredio;
use App\Models\ZonificacionPredio;
use App\Services\Marketing\ListingStrategyService;
use App\Services\PredioLookupService as L;
use App\Support\FichaPredioData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Llena `predio_prospectos`: cada predio de SEDUVI (zonificación) cruzado con catastro (construcción,
 * año, cuentas) y calificado con la MISMA evaluación que la Estrategia y "Analiza tu predio".
 * docs/funcionalidades/prospeccion-predios.md
 *
 * Cruce: catastro.calle/numero vienen mal parseados (ver consulta-predios-bj.md), así que se parsea
 * `calle_numero` igual que PredioLookupService (palabras de la calle sin "Av."/"Calle" + número exterior).
 * Re-ejecutable: actualiza los números y conserva estado/notas del broker.
 */
class CalcularProspectosPredios extends Command
{
    protected $signature = 'predios:prospectos {--dry-run : Solo cuenta, no escribe}';

    protected $description = 'Cruza SEDUVI + catastro de Benito Juárez y califica cada predio para prospección';

    public function handle(): int
    {
        $t0 = microtime(true);

        // ── 1. Catastro agrupado por predio (fid) e indexado por calle|número ──
        $cat = [];
        CatastroPredio::query()
            ->selectRaw('fid, MIN(calle_numero) as cn, MAX(colonia) as col, COUNT(*) as cuentas, SUM(sup_construccion) as cons, SUM(sup_terreno) as ter, MIN(anio_construccion) as anio')
            ->whereNotNull('fid')->groupBy('fid')->orderBy('fid')
            ->chunk(5000, function ($rows) use (&$cat) {
                foreach ($rows as $r) {
                    $key = self::claveDeCatastro((string) $r->cn);
                    if (! $key) {
                        continue;
                    }
                    $cat[$key][] = [
                        'col' => L::normalizar($r->col), 'cuentas' => (int) $r->cuentas,
                        'cons' => $r->cons !== null ? (float) $r->cons : null, 'anio' => $r->anio ? (int) $r->anio : null,
                        'ter' => $r->ter !== null ? (float) $r->ter : null,
                    ];
                }
            });
        $this->info('Catastro: ' . count($cat) . ' direcciones indexadas.');

        // ── 2. Cada predio de SEDUVI ──
        $stats = ['total' => 0, 'con_catastro' => 0, 'sin_numero' => 0, 'cruce_dudoso' => 0, 'alto' => 0, 'medio' => 0, 'bajo' => 0, 'condominio' => 0, 'sin_datos' => 0];
        $buffer = [];
        $now = now();

        ZonificacionPredio::query()->orderBy('id')->chunk(2000, function ($zonas) use (&$cat, &$stats, &$buffer, $now) {
            foreach ($zonas as $z) {
                $palabras = L::palabrasCalle((string) $z->calle);
                $num = self::numero((string) $z->no_externo);
                $col = L::normalizar($z->colonia);
                if (! $palabras) {
                    continue;
                }
                // Lotes "sin número" en SEDUVI (no_externo 0/vacío, ~2,500 en BJ): entran sin catastro (no hay con qué
                // cruzarlos) para que se encuentren por ubicación. Antes se saltaban y no aparecían nunca.
                $sinNumero = $num === '' || $num === '0';
                $key = $sinNumero ? 'SN' . $z->id : implode(' ', $palabras) . '|' . $num;

                $c = $sinNumero ? null : self::elegirCatastro($cat[$key] ?? [], $col);
                $fila = self::calificar($z, $c);
                if ($sinNumero) {
                    $fila['numero'] = null;
                    $stats['sin_numero']++;
                }
                if ($fila['cruce_dudoso']) {
                    $stats['cruce_dudoso']++;
                }
                $fila['clave_predio'] = mb_substr($key . '|' . $col, 0, 191);
                $fila['created_at'] = $now;
                $fila['updated_at'] = $now;

                $stats['total']++;
                $stats[$fila['nivel']]++;
                if ($c) {
                    $stats['con_catastro']++;
                }
                $buffer[$fila['clave_predio']] = $fila;   // la misma dirección con 2 zonas: se queda la última
            }

            if (! $this->option('dry-run') && count($buffer) >= 1000) {
                $this->guardar($buffer);
                $buffer = [];
            }
        });

        if (! $this->option('dry-run') && $buffer) {
            $this->guardar($buffer);
        }

        $this->table(array_keys($stats), [array_values($stats)]);
        $this->info(sprintf('Listo en %.1f s%s.', microtime(true) - $t0, $this->option('dry-run') ? ' (dry-run, nada escrito)' : ''));

        return self::SUCCESS;
    }

    private function guardar(array $filas): void
    {
        $cols = array_diff(array_keys(reset($filas)), ['clave_predio', 'created_at']);   // estado/notas NO se tocan
        foreach (array_chunk(array_values($filas), 500) as $chunk) {
            DB::table('predio_prospectos')->upsert($chunk, ['clave_predio'], array_values($cols));
        }
    }

    /** "Czda Obrero Mundial 122 Depto 3" → "OBRERO MUNDIAL|122" */
    public static function claveDeCatastro(string $calleNumero): ?string
    {
        $p = L::parsearDireccion($calleNumero);
        if (! $p) {
            return null;
        }
        $palabras = L::palabrasCalle($p[0]);
        $sep = L::separarNumero($calleNumero, $palabras);
        $num = self::numero($sep[0] ?? $p[1]);

        return ($palabras && $num !== '') ? implode(' ', $palabras) . '|' . $num : null;
    }

    public static function numero(string $n): string
    {
        $n = str_replace(' ', '', L::normalizar($n));

        return ltrim($n, '0');
    }

    /** Mismo criterio que PredioLookupService: colonia que coincide; si no, el único candidato. */
    public static function elegirCatastro(array $candidatos, string $col): ?array
    {
        $match = array_values(array_filter($candidatos, fn ($c) => $c['col'] === $col
            || ($c['col'] !== '' && $col !== '' && (str_contains($c['col'], $col) || str_contains($col, $c['col'])))));
        if (count($match) === 1) {
            return $match[0];
        }
        if (! $match && count($candidatos) === 1) {
            return $candidatos[0];
        }

        return null;   // ambiguo: mejor sin catastro que con el de otro predio
    }

    /** Números del predio y puntaje (0–100) para ordenar la lista. */
    public static function calificar(ZonificacionPredio $z, ?array $c): array
    {
        $terreno = $z->superficie ? (float) $z->superficie : null;
        $niveles = is_numeric($z->niveles) ? (int) $z->niveles : null;
        $areaLibre = is_numeric($z->area_libre) ? (int) $z->area_libre : null;
        $construible = ($terreno && $niveles !== null && $areaLibre !== null) ? (int) round($terreno * (1 - $areaLibre / 100) * $niveles) : null;
        $m2PorViv = preg_match('/c\/\s*(\d+)\s*m2/i', (string) $z->densidad_d, $m) ? (int) $m[1] : null;
        $viviendas = ($terreno && $m2PorViv) ? (int) round($terreno / $m2PorViv, 0, PHP_ROUND_HALF_UP) : null;
        $clave = ($niveles !== null && $areaLibre !== null) ? FichaPredioData::claveUso((string) $z->uso_descri) . " {$niveles}/{$areaLibre}" : null;

        $existente = $c['cons'] ?? null;
        $cuentas = $c['cuentas'] ?? null;
        // Cruce parcial: catastro cubre solo una parte del lote de SEDUVI (o mucho más). Pasa en conjuntos, plazas
        // y lotes fusionados: la "construcción actual" no es la del predio y el múltiplo sale absurdo (50×).
        $cobertura = ($c && ($c['ter'] ?? null) && $terreno) ? round($c['ter'] / $terreno, 2) : null;
        $dudoso = $cobertura !== null && ($cobertura < 0.6 || $cobertura > 1.7);
        $pot = ListingStrategyService::evaluarPotencial([
            'clave' => $clave, 'viviendas' => $viviendas, 'construible' => $construible, 'construccion_existente' => $existente,
        ], ($c && ! $existente) ? 'Land' : 'House');

        $nivel = match (true) {
            $cuentas !== null && $cuentas > 1 => 'condominio',
            ! $clave || ! $terreno => 'sin_datos',
            default => $pot['nivel'],
        };

        // Puntaje: departamentos (40) + cuánto más se construye (25) + antigüedad (15) + un solo dueño (20)
        $puntaje = 0;
        if ($nivel !== 'condominio' && $nivel !== 'sin_datos') {
            // Sin densidad oficial (Nápoles): para ORDENAR se estima 1 vivienda por cada 160 m² construibles (equivale a la
            // densidad típica de BJ). Nunca se imprime: la carta habla de m² de construcción (2026-12-30)
            $puntaje += min($viviendas ?? ($construible ? (int) floor($construible / 160) : 0), 20) * 2;
            $puntaje += $dudoso ? 10 : ($existente ? (int) round(min($pot['multiplo'] ?? 0, 4) / 4 * 25) : ($c ? 25 : 10));
            $anio = $dudoso ? null : ($c['anio'] ?? null);   // en cruce parcial el año tampoco es confiable
            $puntaje += $anio ? ($anio <= 1970 ? 15 : ($anio <= 1985 ? 10 : ($anio <= 2000 ? 5 : 0))) : 0;
            $puntaje += ($cuentas === 1 && ! $dudoso) ? 20 : 0;
        }

        return [
            'zonificacion_predio_id' => $z->id,
            'calle' => $z->calle,
            'numero' => $z->no_externo,
            'colonia' => $z->colonia,
            'cp' => $z->codigo_postal ? str_pad((string) $z->codigo_postal, 5, '0', STR_PAD_LEFT) : null,
            'cuenta_catastral' => $z->cuenta_catastral,
            'clave' => $clave,
            'niveles' => $niveles,
            'area_libre' => $areaLibre,
            'terreno' => $terreno,
            'construible' => $construible,
            'viviendas' => $viviendas,
            'existente' => $existente,
            'anio' => $c['anio'] ?? null,
            'cuentas' => $cuentas,
            'cobertura' => $cobertura,
            'cruce_dudoso' => $dudoso,
            'multiplo' => $pot['multiplo'],
            'nivel' => $nivel,
            'puntaje' => min(100, $puntaje),
            'latitud' => $z->latitud,
            'longitud' => $z->longitud,
            'liga_seduvi' => $z->liga_ciudadana,
        ];
    }
}
