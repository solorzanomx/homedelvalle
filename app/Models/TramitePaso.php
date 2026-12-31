<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lo que una persona hizo sobre un paso de la Ruta a la escritura (la plantilla vive en App\Support\RutaEscritura). */
class TramitePaso extends Model
{
    protected $table = 'tramite_pasos';

    protected $fillable = ['operation_id', 'clave', 'hecho_at', 'hecho_por', 'fecha', 'nota', 'compromiso_fecha', 'compromiso_texto', 'compromiso_task_id', 'contacto_nombre', 'contacto_tel', 'contacto_correo'];

    protected function casts(): array
    {
        return ['hecho_at' => 'datetime', 'fecha' => 'date', 'compromiso_fecha' => 'date'];
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hecho_por');
    }
}
