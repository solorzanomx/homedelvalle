<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Permiso de contacto por canal, por dirección de correo o teléfono (no por ficha): así vale igual para un
 * lead y para el cliente en que se convierta. Manda el registro más reciente de cada canal.
 * docs/funcionalidades/enviar-a-interesados.md
 */
class ContactConsent extends Model
{
    protected $fillable = ['email', 'phone', 'channel', 'status', 'source', 'user_id'];

    public const CANALES = ['email', 'whatsapp'];

    public const ESTADOS = ['optin' => 'Aceptó', 'optout' => 'Se dio de baja', 'bounced' => 'Correo inválido (rebotó)'];

    /** Correo utilizable (no los de relleno que ponen los importadores de portales). */
    public static function correo(?string $email): ?string
    {
        $email = mb_strtolower(trim((string) $email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || str_contains($email, 'sin-correo')) {
            return null;
        }

        return $email;
    }

    /** Teléfono a 10 dígitos (México), o null si no hay uno usable. */
    public static function telefono(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if (strlen($d) > 10) {
            $d = substr($d, -10);
        }

        return strlen($d) === 10 ? $d : null;
    }

    /** ['email' => optin|optout|bounced|null, 'whatsapp' => …] según el registro más reciente. */
    public static function estado(?string $email, ?string $phone): array
    {
        $email = self::correo($email);
        $phone = self::telefono($phone);
        $out = ['email' => null, 'whatsapp' => null];
        if (! $email && ! $phone) {
            return $out;
        }

        $rows = self::query()
            ->where(function ($q) use ($email, $phone) {
                if ($email) {
                    $q->orWhere('email', $email);
                }
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
            })
            ->orderBy('id')->get();

        foreach ($rows as $r) {
            // El correo solo se decide por la dirección; WhatsApp por el teléfono (una baja de WhatsApp
            // registrada con ambos datos cuenta por cualquiera de los dos).
            if ($r->channel === 'email' && $email && $r->email === $email) {
                $out['email'] = $r->status;
            }
            if ($r->channel === 'whatsapp' && (($phone && $r->phone === $phone) || ($email && $r->email === $email))) {
                $out['whatsapp'] = $r->status;
            }
        }

        return $out;
    }

    public static function registrar(string $canal, string $estado, ?string $email, ?string $phone, string $source, ?int $userId = null): ?self
    {
        $email = self::correo($email);
        $phone = self::telefono($phone);
        if (! $email && ! $phone) {
            return null;
        }

        return self::create(['email' => $email, 'phone' => $phone, 'channel' => $canal, 'status' => $estado, 'source' => $source, 'user_id' => $userId]);
    }
}
