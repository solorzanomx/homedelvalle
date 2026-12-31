<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bitácora de un paso de la Ruta a la escritura: observaciones, compromisos, recordatorios y cambios (2026-12-31). */
class TramiteBitacora extends Model
{
    protected $table = 'tramite_bitacora';

    protected $fillable = ['operation_id', 'clave', 'user_id', 'tipo', 'texto', 'fecha'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function operation(): BelongsTo
    {
        return $this->belongsTo(Operation::class);
    }
}
