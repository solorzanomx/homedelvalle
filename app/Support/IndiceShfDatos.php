<?php

namespace App\Support;

use App\Models\IndiceShf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Lectura del Índice SHF de Precios de la Vivienda (2026-12-30, docs/funcionalidades/indice-shf.md).
 * Mide cuánto cambia el VALOR de la vivienda (avalúos de créditos = precio de cierre). No da precio por m² de una
 * colonia: sirve para tendencia (plusvalía de la alcaldía), para el reporte y para actualizar precios viejos (`factor`).
 */
class IndiceShfDatos
{
    public const BJ = 'm:Ciudad de México|Benito Juárez';

    /** Lo que mostramos: nuestra alcaldía, sus vecinas con dato, la ciudad, la zona metropolitana y el país. */
    public const AMBITOS = [
        self::BJ => 'Benito Juárez',
        'm:Ciudad de México|Cuauhtémoc' => 'Cuauhtémoc',
        'm:Ciudad de México|Miguel Hidalgo' => 'Miguel Hidalgo',
        'e:Ciudad de México' => 'Ciudad de México',
        'g:ZM Valle México' => 'Zona metropolitana del Valle de México',
        'g:Nacional' => 'Nacional',
    ];

    /** Por tipo de vivienda (la SHF solo lo publica a nivel nacional). */
    public const TIPOS = [
        'g:Casa en condominio - depto.' => 'Departamento / casa en condominio',
        'g:Casa sola' => 'Casa sola',
        'g:Usada' => 'Usada',
        'g:Nueva' => 'Nueva',
    ];

    public static function hayDatos(): bool
    {
        return Schema::hasTable('indice_shf') && IndiceShf::query()->exists();
    }

    public static function ultimo(string $clave = self::BJ): ?IndiceShf
    {
        return IndiceShf::where('clave', $clave)->orderByDesc('anio')->orderByDesc('trimestre')->first();
    }

    public static function en(string $clave, int $anio, int $trimestre): ?float
    {
        return IndiceShf::where('clave', $clave)->where('anio', $anio)->where('trimestre', $trimestre)->value('indice');
    }

    /** Variación en % contra N trimestres atrás (4 = anual, 1 = trimestral, 20 = cinco años). */
    public static function variacion(string $clave = self::BJ, int $trimestres = 4): ?float
    {
        $u = self::ultimo($clave);
        if (! $u) {
            return null;
        }
        [$a, $t] = self::restar($u->anio, $u->trimestre, $trimestres);
        $antes = self::en($clave, $a, $t);

        return $antes ? round(($u->indice / $antes - 1) * 100, 1) : null;
    }

    /**
     * Cuánto hay que multiplicar un precio de la fecha $desde para llevarlo a $hasta (o al último trimestre publicado).
     * Ej.: una venta cerrada hace 2 años en BJ × factor = su valor de hoy. null si no hay dato de esos trimestres.
     */
    public static function factor(Carbon|string $desde, Carbon|string|null $hasta = null, string $clave = self::BJ): ?float
    {
        $d = Carbon::parse($desde);
        $base = self::en($clave, $d->year, $d->quarter);
        if ($hasta) {
            $h = Carbon::parse($hasta);
            $fin = self::en($clave, $h->year, $h->quarter) ?? self::ultimo($clave)?->indice;
        } else {
            $fin = self::ultimo($clave)?->indice;
        }

        return $base && $fin ? round($fin / $base, 4) : null;
    }

    /** [año => índice del último trimestre de cada año] desde $desde, para la gráfica. */
    public static function serie(string $clave = self::BJ, int $desde = 2015): array
    {
        return IndiceShf::where('clave', $clave)->where('anio', '>=', $desde)->orderBy('anio')->orderBy('trimestre')
            ->get()->mapWithKeys(fn ($x) => ["{$x->anio} T{$x->trimestre}" => $x->indice])->all();
    }

    /** Una fila por ámbito: último índice, trimestre, variación trimestral, anual y a cinco años. */
    public static function tabla(array $ambitos = self::AMBITOS): array
    {
        $out = [];
        foreach ($ambitos as $clave => $nombre) {
            $u = self::ultimo($clave);
            if (! $u) {
                continue;
            }
            $out[] = ['clave' => $clave, 'nombre' => $nombre, 'indice' => $u->indice, 'periodo' => "{$u->anio} T{$u->trimestre}",
                'trimestral' => self::variacion($clave, 1), 'anual' => self::variacion($clave, 4), 'cinco' => self::variacion($clave, 20)];
        }

        return $out;
    }

    /**
     * Lo que se muestra a clientes y al público (reporte, /precios, Opinión de Valor), SIEMPRE con la misma regla
     * (2026-12-30, decisión de Alejandro): Benito Juárez a 5 años junto al último año, la CDMX como referencia y
     * NUNCA el dato nacional (subió más rápido: haría ver a BJ «estancada»). null si no hay datos.
     *
     * @return array{bj5: float, bj1: float, cdmx5: ?float, cdmx1: ?float, periodo: string, texto: string}|null
     */
    public static function paraClientes(): ?array
    {
        if (! self::hayDatos()) {
            return null;
        }
        $bj5 = self::variacion(self::BJ, 20);
        $bj1 = self::variacion(self::BJ, 4);
        if ($bj5 === null || $bj1 === null) {
            return null;
        }
        $p = self::periodoTexto(self::ultimo());
        $f = fn ($v) => ($v >= 0 ? '' : '−') . number_format(abs($v), 1) . ' %';

        return ['bj5' => $bj5, 'bj1' => $bj1, 'cdmx5' => self::variacion('e:Ciudad de México', 20), 'cdmx1' => self::variacion('e:Ciudad de México', 4),
            'periodo' => $p,
            'texto' => "Según la Sociedad Hipotecaria Federal, el valor de la vivienda en Benito Juárez " . ($bj5 >= 0 ? 'subió ' : 'bajó ') . $f($bj5)
                . " en cinco años y " . ($bj1 >= 0 ? '' : 'bajó ') . $f($bj1) . " en el último año (al {$p})."];
    }

    /** «3er trimestre de 2026». */
    public static function periodoTexto(?IndiceShf $u): string
    {
        return $u ? ['1er', '2º', '3er', '4º'][$u->trimestre - 1] . " trimestre de {$u->anio}" : '';
    }

    private static function restar(int $anio, int $trim, int $n): array
    {
        $i = $anio * 4 + ($trim - 1) - $n;

        return [intdiv($i, 4), $i % 4 + 1];
    }
}
