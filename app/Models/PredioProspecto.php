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
        if (! $codigo || ! preg_match('/^([0-9a-z]+)-([0-9a-f]{6})$/', $codigo, $m)) {
            return null;
        }
        $p = self::find((int) base_convert($m[1], 36, 10));

        return ($p && hash_equals($p->codigo(), $codigo)) ? $p : null;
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
