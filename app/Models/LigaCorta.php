<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** homedelvalle.mx/l/{codigo} → destino (App\Support\LigasCortas). */
class LigaCorta extends Model
{
    protected $table = 'ligas_cortas';

    protected $fillable = ['codigo', 'hash', 'destino', 'clics', 'ultimo_clic_at'];

    protected $casts = ['ultimo_clic_at' => 'datetime'];
}
