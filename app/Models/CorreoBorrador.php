<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Borrador del correo en la ficha del cliente (docs/funcionalidades/correo-desde-la-ficha.md). */
class CorreoBorrador extends Model
{
    protected $table = 'correo_borradores';

    protected $fillable = ['client_id', 'user_id', 'asunto', 'mensaje', 'responde_a', 'adjuntos', 'indicaciones'];

    protected function casts(): array
    {
        return ['adjuntos' => 'array'];
    }
}
