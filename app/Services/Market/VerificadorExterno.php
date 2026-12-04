<?php

namespace App\Services\Market;

use App\Models\MarketColonia;
use App\Models\MarketComparable;
use App\Models\MarketExternalCheck;
use App\Models\MarketZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Verificador externo del Observatorio (2026-12-03, docs/funcionalidades/observatorio-verificador-externo.md).
 * Un portal grande que el servidor no puede leer (bloquea la lectura automática) lo lee Claude in Chrome una vez al
 * mes con el skill "revisar-precios-inmuebles24", a ritmo de persona, y lo entrega aquí:
 *  - modo "verificacion": anuncios de búsqueda (sin antigüedad) → mediana de la zona contra la nuestra (todas las
 *    antigüedades); si se separan > 8% el cierre marca la casilla para revisión. No entran al Observatorio.
 *  - modo "fichas": anuncios con antigüedad (leída de su ficha) para casillas flacas (casa en condominio, casa con
 *    uso comercial, local) → entran como comparables con la MISMA limpieza: colonia de la zona, MXN, m² y precio sanos.
 * La fuente nunca se nombra en lo público (FUENTE_PUBLICA).
 */
class VerificadorExterno
{
    public const FUENTE = 'inmuebles24';

    /** Casillas que se verifican cada mes. */
    public const VERIFICAR = [['sale', 'apartment'], ['sale', 'house'], ['rent', 'apartment']];

    /** Casillas flacas candidatas a completar con fichas. */
    public const FLACAS = [['sale', 'condo_house'], ['sale', 'casa_comercial'], ['sale', 'local']];

    /** Qué pedirle al skill este mes: por zona, sus colonias, casillas a verificar y casillas flacas. */
    public function objetivos(): array
    {
        $mes = now()->startOfMonth()->toDateString();
        $checks = MarketExternalCheck::whereDate('period', $mes)->where('fuente', self::FUENTE)->get()
            ->keyBy(fn ($c) => "{$c->market_zone_id}|{$c->operation_type}|{$c->property_type}");
        $out = [];
        foreach (MarketZone::published()->with('colonias')->orderBy('sort_order')->get() as $z) {
            $verificar = [];
            foreach (self::VERIFICAR as [$op, $tipo]) {
                $c = $checks["{$z->id}|{$op}|{$tipo}"] ?? null;
                $verificar[] = ['op' => $op, 'tipo' => $tipo, 'hecho' => (bool) $c, 'check' => $c];
            }
            $flacas = [];
            foreach (self::FLACAS as [$op, $tipo]) {
                $n = $this->pool($z->id, $op, $tipo)->count();
                if ($n < \App\Models\MarketZoneSnapshot::MIN_PUBLICAR) {
                    $flacas[] = ['op' => $op, 'tipo' => $tipo, 'n' => $n];
                }
            }
            $out[] = ['zona' => $z, 'colonias' => $z->colonias->pluck('name')->all(), 'verificar' => $verificar, 'flacas' => $flacas];
        }

        return $out;
    }

    /**
     * @param  array{modo: string, zona: string|int, op: string, tipo: string, anuncios: array}  $d
     * @return array{validos: int, descartados: array, nuevos: int, texto: string}
     */
    public function recibir(array $d): array
    {
        $zona = is_numeric($d['zona'] ?? null) ? MarketZone::with('colonias')->find($d['zona'])
            : MarketZone::with('colonias')->get()->first(fn ($z) => self::norm($z->name) === self::norm((string) ($d['zona'] ?? '')));
        if (! $zona) {
            return ['validos' => 0, 'descartados' => ['zona' => 1], 'nuevos' => 0, 'texto' => 'Zona no reconocida: ' . ($d['zona'] ?? '—')];
        }
        $op = ($d['op'] ?? 'sale') === 'rent' ? 'rent' : 'sale';
        $tipo = (string) ($d['tipo'] ?? 'apartment');
        [$min, $max] = MercadoEstadistica::CORDURA[$op];
        $colonias = $zona->colonias->keyBy(fn ($c) => self::norm($c->name));
        $desc = ['usd' => 0, 'm2' => 0, 'precio' => 0, 'otra_colonia' => 0, 'repetido' => 0];
        $validos = collect();
        $vistos = [];
        foreach ((array) ($d['anuncios'] ?? []) as $a) {
            $id = (string) ($a['id'] ?? '');
            if ($id !== '' && isset($vistos[$id])) {
                $desc['repetido']++;

                continue;
            }
            $vistos[$id] = true;
            if (strtoupper((string) ($a['moneda'] ?? 'MXN')) !== 'MXN') {
                $desc['usd']++;

                continue;
            }
            $m2 = (float) ($a['m2'] ?? 0);
            $precio = (float) ($a['precio'] ?? 0);
            if ($m2 < 15 || $m2 > 3000) {
                $desc['m2']++;

                continue;
            }
            $pm2 = $precio / $m2;
            if ($pm2 < $min || $pm2 > $max) {
                $desc['precio']++;

                continue;
            }
            // Cada anuncio demuestra su colonia (un portal sin esa colonia muestra resultados generales)
            $col = self::colonia((string) ($a['colonia'] ?? ''), $colonias);
            if (! $col) {
                $desc['otra_colonia']++;

                continue;
            }
            $validos->push($a + ['_pm2' => $pm2, '_m2' => $m2, '_precio' => $precio, '_col' => $col]);
        }

        $pool = $this->pool($zona->id, $op, $tipo);
        $nuevos = $validos->reject(fn ($a) => $pool->first(fn ($o) => abs((float) ($tipo === 'land' ? $o->m2_total : $o->m2_construction) - $a['_m2']) <= 1.5
            && abs((float) $o->list_price - $a['_precio']) <= 0.02 * $a['_precio']));

        if (($d['modo'] ?? 'verificacion') === 'fichas') {
            $n = $this->guardarFichas($zona, $op, $tipo, $validos);

            return ['validos' => $validos->count(), 'descartados' => array_filter($desc), 'nuevos' => $nuevos->count(),
                'texto' => "{$zona->name} · " . self::etiqueta($op, $tipo) . ": {$n} comparables con antigüedad guardados ({$nuevos->count()} no los teníamos)."];
        }

        $st = MercadoEstadistica::estadisticas($validos->pluck('_pm2'));
        $nuestra = MercadoEstadistica::estadisticas($pool->pluck('price_m2')->map(fn ($v) => (float) $v));
        $dif = $st['n'] >= MercadoEstadistica::MIN_ANUNCIOS && $nuestra['mediana'] > 0 ? $st['mediana'] / $nuestra['mediana'] - 1 : null;
        $mes = now()->startOfMonth()->toDateString();
        // Fecha casteada: buscar con whereDate y guardar a mano (updateOrCreate no hace match, gotcha 2026-07)
        $check = MarketExternalCheck::where(['market_zone_id' => $zona->id, 'operation_type' => $op, 'property_type' => $tipo, 'fuente' => self::FUENTE])
            ->whereDate('period', $mes)->first() ?? new MarketExternalCheck(['market_zone_id' => $zona->id, 'operation_type' => $op, 'property_type' => $tipo, 'fuente' => self::FUENTE, 'period' => $mes]);
        $check->fill(['n' => $st['n'], 'nuevos' => $nuevos->count(), 'mediana' => $st['mediana'], 'p25' => $st['p25'], 'p75' => $st['p75'],
            'nuestra_mediana' => $nuestra['mediana'] ?: null, 'nuestra_n' => $nuestra['n'], 'diferencia' => $dif])->save();

        return ['validos' => $validos->count(), 'descartados' => array_filter($desc), 'nuevos' => $nuevos->count(),
            'texto' => "{$zona->name} · " . self::etiqueta($op, $tipo) . ": mediana externa $" . number_format($st['mediana']) . " (n={$st['n']}) vs nuestra $" . number_format($nuestra['mediana']) . " (n={$nuestra['n']})"
                . ($dif !== null ? ' → ' . ($dif >= 0 ? '+' : '') . round($dif * 100, 1) . '%' . (abs($dif) > MarketExternalCheck::ALERTA ? ' · REVISAR' : '') : ' · muestra insuficiente')];
    }

    /** Comparables con antigüedad para casillas flacas (misma forma que los del Observatorio v3). */
    private function guardarFichas(MarketZone $zona, string $op, string $tipo, Collection $validos): int
    {
        $n = 0;
        $hoy = now();
        foreach ($validos as $a) {
            $edad = isset($a['edad']) && $a['edad'] !== '' && $a['edad'] !== null ? (int) $a['edad'] : (! empty($a['nuevo']) ? 0 : null);
            if ($edad === null || empty($a['id'])) {
                continue;   // sin antigüedad no sirve para casillas por antigüedad
            }
            $sub = match ($tipo) {
                'condo_house' => 'condominio', 'casa_comercial' => 'uso_comercial', 'local' => 'local',
                default => Subtipo::detectar($tipo, $a['titulo'] ?? null, $a['descripcion'] ?? null),
            };
            $c = MarketComparable::firstOrNew(['portal' => self::FUENTE, 'portal_id' => (string) $a['id']]);
            $c->fill([
                'market_zone_id' => $zona->id, 'market_colonia_id' => $a['_col']->id, 'colonia_raw' => Str::limit($a['_col']->name, 120, ''),
                'operation_type' => $op, 'property_type' => Subtipo::propertyType($tipo), 'subtipo' => $sub,
                'titulo' => isset($a['titulo']) ? Str::limit((string) $a['titulo'], 250, '') : $c->titulo,
                'm2_construction' => $tipo === 'land' ? null : $a['_m2'], 'm2_total' => $tipo === 'land' ? $a['_m2'] : $c->m2_total,
                'bedrooms' => $a['rec'] ?? null, 'bathrooms' => $a['banos'] ?? null, 'parking' => $a['estac'] ?? null,
                'age_years' => $edad, 'age_category' => MercadoEstadistica::categoriaEdad($edad, ''),
                'list_price' => $a['_precio'], 'price_m2' => round($a['_pm2'], 2),
                'period' => $hoy->copy()->startOfMonth()->toDateString(), 'source' => 'portal', 'address_hint' => self::FUENTE,
                'source_url' => 'https://www.inmuebles24.com/propiedades/' . $a['id'] . '.html', 'is_verified' => true,
                'first_seen_at' => $c->first_seen_at ?? $hoy, 'last_seen_at' => $hoy, 'ficha_at' => $hoy,
            ])->save();
            $n++;
        }

        return $n;
    }

    /** Pool vigente de la casilla (todas las antigüedades), igual que el cierre. */
    private function pool(int $zoneId, string $op, string $tipo): Collection
    {
        return ObservatorioV3::pool($zoneId, $op, $tipo);
    }

    private static function colonia(string $texto, Collection $colonias): ?MarketColonia
    {
        $t = self::norm($texto);
        if ($t === '') {
            return null;
        }

        return $colonias[$t] ?? $colonias->first(fn ($c, $k) => str_contains($t, $k) || (strlen($t) >= 6 && str_contains($k, $t)));
    }

    public static function norm(string $s): string
    {
        return Str::of($s)->ascii()->lower()->replaceMatches('/[^a-z0-9 ]/', ' ')->squish()->toString();
    }

    public static function etiqueta(string $op, string $tipo): string
    {
        return (['apartment' => 'Departamentos', 'house' => 'Casas', 'condo_house' => 'Casas en condominio', 'casa_comercial' => 'Casas con uso comercial', 'local' => 'Locales', 'office' => 'Oficinas', 'land' => 'Terrenos'][$tipo] ?? $tipo)
            . ($op === 'rent' ? ' en renta' : ' en venta');
    }
}
