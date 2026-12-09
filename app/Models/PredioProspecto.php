<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Predio de BJ calificado para prospección (docs/funcionalidades/prospeccion-predios.md). */
class PredioProspecto extends Model
{
    public const ESTADOS = [
        'nuevo' => 'Nuevo',
        'en_campana' => 'En campaña (carta/volante)',
        'contactado' => 'Contactado',
        'interesado' => 'Interesado',
        'captado' => 'Captado',
        'descartado' => 'Descartado',
    ];

    protected $fillable = ['estado', 'notas', 'estado_at'];

    protected function casts(): array
    {
        return ['estado_at' => 'datetime', 'terreno' => 'float', 'existente' => 'float', 'multiplo' => 'float', 'cobertura' => 'float', 'cruce_dudoso' => 'boolean'];
    }

    /** Código de la carta (va en el QR): id + firma corta, para que no se puedan recorrer los ids. */
    public function codigo(): string
    {
        return base_convert((string) $this->id, 10, 36) . '-' . substr(hash_hmac('sha256', 'prospecto:' . $this->id, (string) config('app.key')), 0, 6);
    }

    public static function desdeCodigo(?string $codigo): ?self
    {
        // La carta lo imprime en mayúsculas ("MSC-59740A") y la gente lo escribe como sea: da igual
        $codigo = strtolower(trim((string) $codigo));
        if (! $codigo || ! preg_match('/^([0-9a-z]+)-([0-9a-f]{6})$/', $codigo, $m)) {
            return null;
        }
        $p = self::find((int) base_convert($m[1], 36, 10));

        return ($p && hash_equals($p->codigo(), $codigo)) ? $p : null;
    }

    /** La referencia de una carta dentro de un mensaje ("Les escribo por el predio MSC-59740A"). Solo una válida (firmada). */
    public static function enTexto(?string $texto): ?self
    {
        preg_match_all('/\b([0-9a-z]{1,8})\s*-\s*([0-9a-f]{6})\b/i', (string) $texto, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            if ($p = self::desdeCodigo($x[1] . '-' . $x[2])) {
                return $p;
            }
        }

        return null;
    }

    /** Datos del predio con las mismas llaves que el payload de "Analiza tu predio" (AnalisisPredio::payload). */
    public function analisis(): array
    {
        return [
            'direccion' => trim(mb_convert_case(mb_strtolower((string) $this->calle), MB_CASE_TITLE) . ' ' . $this->numero),
            'colonia' => $this->colonia ? mb_convert_case(mb_strtolower($this->colonia), MB_CASE_TITLE) : null,
            'clave' => $this->clave, 'nivel' => $this->nivel ?? 'sin_datos', 'terreno' => $this->terreno,
            'viviendas' => $this->viviendas, 'construible' => $this->construible, 'existente' => $this->existente,
        ];
    }

    /** Respondió la carta: pasa a Interesado y deja la nota (misma regla que el QR). */
    public function respondio(string $como): void
    {
        $this->update([
            'estado' => in_array($this->estado, ['captado'], true) ? $this->estado : 'interesado', 'estado_at' => now(),
            'notas' => trim(($this->notas ? $this->notas . "\n" : '') . now()->format('d/m/Y') . ': respondió la carta (' . $como . ').'),
        ]);
    }

    /** Liga del QR de la carta: abre "Analiza tu predio" con este predio ya buscado. */
    public function urlCarta(): string
    {
        return route('landing.analiza-predio', ['c' => $this->codigo()]);
    }

    /** ¿Vale la pena mandarle carta? (la carta dice cuántos departamentos permite) */
    public function apareceEnCarta(): bool
    {
        return in_array($this->nivel, ['alto', 'medio'], true) && ($this->viviendas ?? 0) >= 2;
    }

    public function getMapaUrlAttribute(): ?string
    {
        return ($this->latitud && $this->longitud) ? "https://www.google.com/maps?q={$this->latitud},{$this->longitud}" : null;
    }
}
