<?php

namespace App\Support;

use App\Models\DeveloperContact;
use App\Models\PredioProspecto;
use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * 🎯 Campaña piloto de cartas (2026-12-30, docs/funcionalidades/prospeccion-predios.md). Alejandro eligió
 * Narvarte, Del Valle y Nápoles: concentrar las cartas en pocas colonias juntas (presencia, volver a pasar, conserjes).
 *
 *  - colonias(): las de la campaña (site_settings.prospeccion_colonias; por default las de Alejandro).
 *  - tipoSugerido(): qué carta le toca a cada predio. Constructora SOLO si alguna constructora de la cartera lo compraría
 *    (sus criterios por escrito: terreno, niveles, viviendas, zonas); si ninguna tiene criterios capturados, la regla
 *    general (un dueño, 6+ departamentos o 1,000+ m² construibles sin densidad, el doble de lo construido). Si no, casa
 *    como residencia. Así no se manda «su casa vale más como terreno» a una casa que ninguna constructora compraría.
 *  - lote(): los siguientes N del mejor puntaje para la carta 1 de ese tipo, o los listos para la carta N.
 */
class CampanaPiloto
{
    public const COLONIAS_DEFAULT = [
        'NARVARTE PONIENTE', 'NARVARTE ORIENTE', 'PIEDAD NARVARTE', 'VERTIZ NARVARTE',
        'DEL VALLE CENTRO', 'DEL VALLE NORTE', 'DEL VALLE SUR', 'NAPOLES',
    ];

    public const LOTE = 75;

    /** Usos que casi nunca se venden a un particular (escuelas, hospitales, gobierno, mercados): sin carta sugerida. */
    public const USOS_SIN_CARTA = ['E', 'CB'];

    /** Regla general cuando ninguna constructora tiene criterios capturados. */
    public const MIN_VIVIENDAS = 6;

    public const MIN_CONSTRUIBLE_SIN_DENSIDAD = 1000;

    public static function colonias(): array
    {
        $guardadas = Schema::hasColumn('site_settings', 'prospeccion_colonias') ? SiteSetting::first()?->prospeccion_colonias : null;
        $guardadas = is_string($guardadas) ? json_decode($guardadas, true) : $guardadas;

        return $guardadas ?: self::COLONIAS_DEFAULT;
    }

    public static function guardarColonias(array $colonias): void
    {
        $s = SiteSetting::first() ?? new SiteSetting();
        $s->forceFill(['prospeccion_colonias' => json_encode(array_values(array_unique(array_filter(array_map('strtoupper', $colonias)))))])->save();
    }

    public static function scope(Builder $q): Builder
    {
        return $q->whereIn('colonia', self::colonias());
    }

    /** Constructoras activas con algún criterio por escrito. */
    private static ?Collection $cache = null;

    public static function constructoras(): Collection
    {
        if (self::$cache === null) {
            self::$cache = Schema::hasTable('developer_contacts') && Schema::hasColumn('developer_contacts', 'terreno_min_m2')
                ? DeveloperContact::where('status', 'active')->where(fn ($q) => $q->whereNotNull('terreno_min_m2')->orWhereNotNull('terreno_max_m2')
                    ->orWhereNotNull('niveles_min')->orWhereNotNull('viviendas_min'))->get()
                : collect();
        }

        return self::$cache;
    }

    /** Vuelve a leer las constructoras (pruebas o tras capturar criterios en la misma petición). */
    public static function olvidar(): void
    {
        self::$cache = null;
    }

    /** ¿Esta constructora compraría este predio, según lo que nos dio por escrito? (el frente se confirma en la visita) */
    public static function lecompraria(DeveloperContact $d, PredioProspecto $p): bool
    {
        $t = (float) $p->terreno;
        if ($d->terreno_min_m2 && $t < (float) $d->terreno_min_m2) {
            return false;
        }
        if ($d->terreno_max_m2 && $t > (float) $d->terreno_max_m2) {
            return false;
        }
        if ($d->niveles_min && (int) $p->niveles < (int) $d->niveles_min) {
            return false;
        }
        // Sin densidad oficial (Nápoles) no se descarta por viviendas: la constructora lo calcula
        if ($d->viviendas_min && $p->viviendas !== null && (int) $p->viviendas < (int) $d->viviendas_min) {
            return false;
        }
        $zonas = array_filter((array) $d->interest_zones);
        if ($zonas) {
            $col = self::norm($p->colonia);
            $ok = collect($zonas)->contains(fn ($z) => ($zn = self::norm($z)) !== '' && str_contains($col, $zn));   // igual que en SQL
            if (! $ok) {
                return false;
            }
        }

        return true;
    }

    /** Las constructoras de la cartera que comprarían este predio. */
    public static function compradores(PredioProspecto $p): Collection
    {
        return self::constructoras()->filter(fn ($d) => self::lecompraria($d, $p))->values();
    }

    /**
     * La misma regla que tipoSugerido(), en SQL, para filtrar y paginar la lista (2026-12-30):
     * constructora = base + (alguna constructora lo compraría | regla general); residencia = casa de un dueño que no es constructora.
     */
    public static function scopeSugerida(Builder $q, string $tipo): Builder
    {
        $constructora = function ($w) {
            $w->whereIn('nivel', ['alto', 'medio'])->where('cuentas', 1)->where('multiplo', '>=', 2)
                ->where(fn ($x) => $x->where('cruce_dudoso', false)->orWhereNull('cruce_dudoso'))
                ->where(fn ($x) => $x->where('viviendas', '>=', 2)
                    ->orWhere(fn ($y) => $y->whereNull('viviendas')->where('construible', '>=', PredioProspecto::CONSTRUIBLE_SIN_DENSIDAD)));
            $devs = self::constructoras();
            if ($devs->isEmpty()) {
                $w->where(fn ($x) => $x->where('viviendas', '>=', self::MIN_VIVIENDAS)
                    ->orWhere(fn ($y) => $y->whereNull('viviendas')->where('construible', '>=', self::MIN_CONSTRUIBLE_SIN_DENSIDAD)));

                return;
            }
            $w->where(function ($x) use ($devs) {
                foreach ($devs as $d) {
                    $x->orWhere(function ($y) use ($d) {
                        $d->terreno_min_m2 && $y->where('terreno', '>=', (float) $d->terreno_min_m2);
                        $d->terreno_max_m2 && $y->where('terreno', '<=', (float) $d->terreno_max_m2);
                        $d->niveles_min && $y->where('niveles', '>=', (int) $d->niveles_min);
                        $d->viviendas_min && $y->where(fn ($v) => $v->whereNull('viviendas')->orWhere('viviendas', '>=', (int) $d->viviendas_min));
                        $zonas = array_values(array_filter(array_map(fn ($z) => self::norm($z), (array) $d->interest_zones)));
                        if ($zonas) {
                            $y->where(fn ($z) => collect($zonas)->each(fn ($zn) => $z->orWhere('colonia', 'like', '%' . $zn . '%')));
                        }
                    });
                }
            });
        };
        // Equipamiento y centro de barrio fuera (escuelas, hospitales, gobierno): ni constructora ni casa
        $q->where(function ($w) {
            $w->whereNull('clave')->orWhere(function ($x) {
                foreach (self::USOS_SIN_CARTA as $u) {
                    $x->where('clave', 'not like', $u . ' %');
                }
            });
        });
        if ($tipo === 'constructora') {
            return $q->where($constructora);
        }

        // Casa: un dueño, con construcción y número, que NO es para constructora (subconsulta: evita los NULL de un NOT)
        return $q->where('cuentas', 1)->where('existente', '>', 0)->whereNotNull('numero')->where('nivel', '!=', 'condominio')
            ->whereNotIn('id', PredioProspecto::query()->select('id')->where($constructora));
    }

    /** 'constructora' | 'residencia' | null (ni una ni otra: condominio, sin datos, sin número). */
    public static function tipoSugerido(PredioProspecto $p): ?string
    {
        if (in_array(strtok((string) $p->clave, ' '), self::USOS_SIN_CARTA, true)) {
            return null;   // equipamiento / centro de barrio: se revisa a mano (2026-12-30)
        }
        $paraConstructora = $p->apareceEnCarta() && (int) $p->cuentas === 1 && ! $p->cruce_dudoso && (float) $p->multiplo >= 2
            && (self::constructoras()->isNotEmpty()
                ? self::compradores($p)->isNotEmpty()
                : ((int) $p->viviendas >= self::MIN_VIVIENDAS || ($p->viviendas === null && (int) $p->construible >= self::MIN_CONSTRUIBLE_SIN_DENSIDAD)));
        if ($paraConstructora) {
            return 'constructora';
        }

        return $p->apareceEnCartaResidencia() ? 'residencia' : null;
    }

    /**
     * Siguiente lote de la campaña: carta 1 = «Nuevo» sin cartas, del tipo sugerido, mejor puntaje primero;
     * carta N = los listos para la N de ese tipo dentro de las colonias.
     */
    public static function lote(string $tipo, int $n = 1, int $cuantas = self::LOTE): Collection
    {
        $q = self::scope(PredioProspecto::query());
        if ($n > 1) {
            return $q->listosParaCarta($n, $tipo)->orderByDesc('puntaje')->limit($cuantas)->get();
        }
        return self::scopeSugerida($q->where('estado', 'nuevo')->where('cartas_enviadas', 0)->whereNotNull('numero'), $tipo)
            ->orderByDesc('puntaje')->orderBy('id')->limit($cuantas)->get();
    }

    /** Cuántos quedan para la carta 1 de cada tipo y cuántos están listos para las siguientes (en las colonias). */
    public static function resumen(): array
    {
        $listos = fn (string $tipo) => collect(range(2, CartasPropietario::maximo($tipo)))
            ->mapWithKeys(fn ($i) => [$i => self::scope(PredioProspecto::query())->listosParaCarta($i, $tipo)->count()])->all();

        return [
            'colonias' => self::colonias(),
            'predios' => self::scope(PredioProspecto::query())->count(),
            'con_carta' => self::scope(PredioProspecto::query())->where('cartas_enviadas', '>', 0)->count(),
            'respondieron' => self::scope(PredioProspecto::query())->whereNotNull('respondio_at')->count(),
            'constructoras_con_criterios' => self::constructoras()->count(),
            'listos' => ['constructora' => $listos('constructora'), 'residencia' => $listos('residencia')],
        ];
    }

    private static function norm(?string $t): string
    {
        $t = mb_strtoupper(trim((string) $t));

        return trim(preg_replace('/\s+/', ' ', strtr($t, ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N', 'COL.' => '', 'COLONIA' => ''])));
    }
}
