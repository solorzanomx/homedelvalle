<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Contacto de la base vieja (EasyBroker). Nunca recibe envíos: solo memoria y listas. docs/funcionalidades/contactos-historicos.md */
class ContactoHistorico extends Model
{
    protected $table = 'contactos_historicos';

    protected $guarded = ['id'];

    protected $casts = ['otros' => 'array', 'en_crm' => 'array', 'esta_en_crm' => 'boolean', 'alta_en' => 'date', 'revisado_at' => 'datetime', 'felicitado_at' => 'datetime', 'email_revisado_at' => 'datetime'];

    public const TIPOS = [
        'constructor' => '🏗 Constructores e inversionistas',
        'propietario' => '🏠 Propietarios',
        'broker' => '🤝 Brokers y asesores',
        'proveedor' => '🧾 Proveedores (notarías, valuadores…)',
        'comprador' => '🔑 Compradores',
        'inquilino' => '📦 Inquilinos',
        'otro' => 'Sin etiqueta',
    ];

    /** Qué hacer con cada lista (fase 2: se pasa a mano, una persona a la vez). */
    public const DESTINO = [
        'constructor' => 'Pasar a Constructoras y pedirles sus criterios de compra.',
        'propietario' => 'Preguntar si sigue siendo dueño y si le interesa vender o rentar.',
        'broker' => 'Pasar a Brokers externos (con tarea de WhatsApp, nunca correo masivo).',
        'proveedor' => 'Pasar a Proveedores si se sigue trabajando con ellos.',
        'comprador' => 'Solo los recientes (2025 en adelante) como leads; los viejos se quedan aquí.',
        'inquilino' => 'Solo los recientes (2025 en adelante) como leads; los viejos se quedan aquí.',
        'otro' => 'Se quedan aquí como memoria.',
    ];

    public static function tel10(?string $t): ?string
    {
        $d = preg_replace('/\D/', '', (string) $t);

        return strlen($d) >= 10 ? substr($d, -10) : null;
    }

    /** Los contactos históricos de esta persona (por teléfono o correo), el más reciente primero. */
    public static function de(?string $telefono, ?string $email)
    {
        $tel = self::tel10($telefono);
        $mail = $email ? mb_strtolower(trim($email)) : null;
        if (! $tel && ! $mail) {
            return collect();
        }

        return self::query()
            ->where(function ($q) use ($tel, $mail) {
                if ($tel) {
                    $q->orWhere('telefono', $tel);
                }
                if ($mail) {
                    $q->orWhere('email', $mail);
                }
            })
            ->orderByDesc('alta_en')->limit(5)->get();
    }
}
