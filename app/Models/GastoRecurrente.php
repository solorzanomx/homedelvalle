<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Gasto fijo que se registra solo (docs/funcionalidades/finanzas-gastos-fijos.md). La lógica vive en App\Support\GastosFijos. */
class GastoRecurrente extends Model
{
    protected $table = 'gastos_recurrentes';

    protected $fillable = ['nombre', 'categoria', 'monto', 'moneda', 'dia', 'frecuencia', 'desde', 'hasta', 'metodo', 'variable', 'activo', 'ultimo_registro', 'notas', 'user_id'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'desde' => 'date', 'hasta' => 'date', 'ultimo_registro' => 'date', 'variable' => 'boolean', 'activo' => 'boolean', 'dia' => 'integer'];
    }

    public function transacciones()
    {
        return $this->hasMany(Transaction::class, 'gasto_recurrente_id');
    }
}
