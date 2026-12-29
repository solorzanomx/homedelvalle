<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Una consulta de la INE en la Lista Nominal (docs/funcionalidades/verificacion-ine.md). */
class VerificacionIne extends Model
{
    protected $table = 'verificaciones_ine';

    protected $fillable = ['client_id', 'rental_aval_id', 'rental_process_id', 'cic', 'identificador', 'resultado', 'lectura', 'cotejo', 'foto_cotejada', 'document_id', 'verificado_por', 'verificado_at'];

    protected $casts = ['verificado_at' => 'datetime', 'lectura' => 'array', 'cotejo' => 'array', 'foto_cotejada' => 'boolean'];

    public const RESULTADOS = ['vigente' => 'Vigente', 'no_vigente' => 'No vigente', 'no_aparece' => 'No aparece en la Lista Nominal'];

    public function documento() { return $this->belongsTo(Document::class, 'document_id'); }
    public function verificador() { return $this->belongsTo(User::class, 'verificado_por'); }

    public function getResultadoLabelAttribute(): string
    {
        return self::RESULTADOS[$this->resultado] ?? $this->resultado;
    }
}
