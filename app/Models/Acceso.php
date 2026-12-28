<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un intento de entrar al CRM (App\Support\Seguridad\Accesos). */
class Acceso extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'accesos';

    protected $guarded = [];

    protected $casts = ['dispositivo_nuevo' => 'boolean', 'created_at' => 'datetime'];

    public const RESULTADOS = [
        'ok' => 'Entró',
        'contrasena' => 'Contraseña incorrecta',
        'codigo' => 'Código incorrecto',
        'respaldo' => 'Entró con código de respaldo',
        'inactivo' => 'Cuenta desactivada',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
