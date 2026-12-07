<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Familiar o abogado que ve (solo lectura) el proceso de compra de un comprador en su propio Portal. */
class CompraAcompanante extends Model
{
    protected $fillable = ['acompanante_id', 'comprador_id', 'relacion', 'created_by'];

    public const RELACIONES = ['papa_mama' => 'Papá / mamá', 'pareja' => 'Pareja', 'familiar' => 'Familiar', 'abogado' => 'Abogado(a)', 'otro' => 'Otro'];

    public function acompanante() { return $this->belongsTo(Client::class, 'acompanante_id'); }
    public function comprador() { return $this->belongsTo(Client::class, 'comprador_id'); }

    public function getRelacionLabelAttribute(): string
    {
        return self::RELACIONES[$this->relacion] ?? ($this->relacion ?: 'Acompañante');
    }
}
