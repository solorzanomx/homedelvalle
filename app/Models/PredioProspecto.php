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
        return ['estado_at' => 'datetime', 'terreno' => 'float', 'existente' => 'float', 'multiplo' => 'float'];
    }

    public function getMapaUrlAttribute(): ?string
    {
        return ($this->latitud && $this->longitud) ? "https://www.google.com/maps?q={$this->latitud},{$this->longitud}" : null;
    }
}
