<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un dato del Índice SHF de Precios de la Vivienda (ámbito × trimestre). docs/funcionalidades/indice-shf.md */
class IndiceShf extends Model
{
    protected $table = 'indice_shf';

    protected $fillable = ['clave', 'global', 'estado', 'municipio', 'anio', 'trimestre', 'indice'];

    protected $casts = ['indice' => 'float', 'anio' => 'integer', 'trimestre' => 'integer'];
}
