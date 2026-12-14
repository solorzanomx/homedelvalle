<?php

namespace App\Models;

use App\Support\CartasPropietario;
use Illuminate\Database\Eloquent\Model;

/**
 * Un departamento al que se le escribe la carta «Al propietario» (2026-12-14, docs/funcionalidades/prospeccion-predios.md).
 * Sale de catastro (cada unidad del edificio) o se captura a mano (edificios fuera de catastro o de fuera de BJ).
 * Misma mecánica que PredioProspecto: referencia firmada (con prefijo «d» para no confundirse), secuencia, respuesta.
 */
class DepartamentoProspecto extends Model
{
    public const ESTADOS = [
        'nuevo' => 'Nuevo',
        'en_campana' => 'En campaña (carta)',
        'interesado' => 'Interesado (respondió)',
        'visita' => 'Visita',
        'opinion' => 'Opinión de valor entregada',
        'captado' => 'Captado (firmó)',
        'descartado' => 'Descartado',
    ];

    public const AVANZADOS = ['visita', 'opinion', 'captado'];

    /** Defaults también en memoria: un registro recién creado ya trae su estado (marcarCarta lo lee). */
    protected $attributes = ['estado' => 'nuevo', 'cartas_enviadas' => 0, 'fuente' => 'catastro'];

    protected $fillable = ['edificio', 'calle', 'numero', 'interior', 'colonia', 'cp', 'alcaldia', 'm2', 'anio', 'fuente', 'estado', 'estado_at', 'notas',
        'cartas_enviadas', 'ultima_carta_at', 'respondio_at', 'respondio_tras_carta'];

    protected function casts(): array
    {
        return ['m2' => 'float', 'estado_at' => 'datetime', 'ultima_carta_at' => 'datetime', 'respondio_at' => 'datetime'];
    }

    public static function claveEdificio(string $calle, string $numero, ?string $colonia): string
    {
        $n = fn ($s) => trim(preg_replace('/\s+/', ' ', mb_strtoupper(\Illuminate\Support\Str::ascii((string) $s))));

        return mb_substr($n($calle) . '|' . $n($numero) . '|' . $n($colonia), 0, 191);
    }

    /** «DEPTO 302» / «DPTO E 302» → «302» / «E 302»; «PH 1» se queda. */
    public static function limpiarInterior(?string $interior): string
    {
        $t = trim(preg_replace('/\b(DEPTO|DPTO|DEPARTAMENTO|DEP|INT|INTERIOR|NUM|NO)\.?\b/i', '', (string) $interior));

        return trim(preg_replace('/\s+/', ' ', $t), " -.#") ?: trim((string) $interior);
    }

    public function interiorCorto(): string
    {
        return self::limpiarInterior($this->interior);
    }

    public function direccion(): string
    {
        return trim(preg_replace_callback('/(?<=\s)(Y|E|De|Del|La|Las|Los|El)(?=\s)/u', fn ($m) => mb_strtolower($m[0]), mb_convert_case(mb_strtolower($this->calle), MB_CASE_TITLE)) . ' ' . $this->numero);
    }

    public function codigo(): string
    {
        return 'd' . base_convert((string) $this->id, 10, 36) . '-' . substr(hash_hmac('sha256', 'depto:' . $this->id, (string) config('app.key')), 0, 6);
    }

    public static function desdeCodigo(?string $codigo): ?self
    {
        $codigo = strtolower(trim((string) $codigo));
        if (! preg_match('/^d([0-9a-z]+)-([0-9a-f]{6})$/', $codigo, $m)) {
            return null;
        }
        $d = self::find((int) base_convert($m[1], 36, 10));

        return ($d && hash_equals($d->codigo(), $codigo)) ? $d : null;
    }

    public static function enTexto(?string $texto): ?self
    {
        preg_match_all('/\b(d[0-9a-z]{1,8})\s*-\s*([0-9a-f]{6})\b/i', (string) $texto, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            if ($d = self::desdeCodigo($x[1] . '-' . $x[2])) {
                return $d;
            }
        }

        return null;
    }

    public function urlCarta(): string
    {
        return route('landing.calculadora-valor', ['c' => strtoupper($this->codigo())]);
    }

    /** La carta que le toca (1–3), o null si ya respondió, está descartado o recibió las 3. */
    public function siguienteCarta(): ?int
    {
        if ($this->respondio_at || in_array($this->estado, ['descartado', 'interesado', ...self::AVANZADOS], true)) {
            return null;
        }

        return $this->cartas_enviadas < CartasPropietario::maximo('departamento') ? $this->cartas_enviadas + 1 : null;
    }

    /** ¿Ya pasó el tiempo para la siguiente? (la 1 siempre). */
    public function listoParaSiguiente(): bool
    {
        $n = $this->siguienteCarta();

        return $n !== null && ($n === 1 || ($this->ultima_carta_at && $this->ultima_carta_at->lte(now()->subDays(CartasPropietario::ESPERA_DIAS[$n] ?? 21))));
    }

    public function marcarCarta(int $n): void
    {
        $this->update([
            'cartas_enviadas' => max($n, (int) $this->cartas_enviadas), 'ultima_carta_at' => now(),
            'estado' => $this->estado === 'nuevo' ? 'en_campana' : $this->estado,
            'estado_at' => $this->estado === 'nuevo' ? now() : $this->estado_at,
        ]);
    }

    public function respondio(string $como): void
    {
        $avanzado = in_array($this->estado, self::AVANZADOS, true);
        $this->update([
            'estado' => $avanzado ? $this->estado : 'interesado',
            'estado_at' => $avanzado ? $this->estado_at : now(),
            'respondio_at' => $this->respondio_at ?? now(),
            'respondio_tras_carta' => $this->respondio_tras_carta ?? ($this->cartas_enviadas ?: null),
            'notas' => trim(($this->notas ? $this->notas . "\n" : '') . now()->format('d/m/Y') . ': respondió la carta'
                . ($this->cartas_enviadas ? ' ' . $this->cartas_enviadas : '') . ' (' . $como . ').'),
        ]);
    }
}
