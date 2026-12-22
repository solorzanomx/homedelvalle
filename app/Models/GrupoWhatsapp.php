<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un grupo de WhatsApp de un caso: folio que ve el cliente y el estado de su ícono (App\Support\GruposWhatsapp). */
class GrupoWhatsapp extends Model
{
    protected $table = 'grupos_whatsapp';

    protected $fillable = ['linea', 'numero', 'folio', 'estado', 'estado_previo', 'estado_desde', 'ultimo_reporte_at',
        'asunto_type', 'asunto_id', 'inmueble', 'responsable_id', 'historial'];

    protected $casts = ['historial' => 'array', 'estado_desde' => 'datetime', 'ultimo_reporte_at' => 'datetime'];

    public function asunto()
    {
        return $this->morphTo();
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }
}
