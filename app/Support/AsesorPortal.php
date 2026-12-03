<?php

namespace App\Support;

use App\Models\Client;
use App\Models\SiteSetting;

/**
 * El asesor que ve el cliente en el Portal (2026-12-03, docs/funcionalidades/portal-clientes.md): quien lleva su
 * captación o renta, si no su responsable del CRM, si no el WhatsApp de la empresa. Antes el menú leía un campo
 * `advisor_whatsapp` que no existe y el enlace "Contactar asesor" nunca salía.
 */
class AsesorPortal
{
    /** @return array{nombre: string, inicial: string, telefono: ?string, wa: ?string} */
    public static function para(?Client $client, $user = null, string $mensaje = 'Hola, tengo una pregunta sobre mi proceso.'): array
    {
        $user ??= $client?->assignedUser;
        $tel = $user?->whatsapp ?? $user?->phone ?? null;
        if (! $tel) {
            $s = SiteSetting::select('whatsapp_number', 'contact_phone')->first();
            $tel = $s?->whatsapp_number ?: $s?->contact_phone;
        }
        $d = preg_replace('/\D/', '', (string) $tel);
        if (strlen($d) === 10) {
            $d = '52' . $d;
        }
        $nombre = $user?->name ?: 'Tu asesor';

        return ['nombre' => $nombre, 'inicial' => mb_strtoupper(mb_substr($nombre, 0, 1)), 'telefono' => $tel ?: null,
            'wa' => $d ? 'https://wa.me/' . $d . '?text=' . rawurlencode($mensaje) : null];
    }
}
