<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\User;

/**
 * Leads cuyo teléfono no tiene WhatsApp (2026-12-14). Alejandro: «algunos dejan el teléfono solamente y no está en
 * WhatsApp; necesitamos un botón y mandarlos a algún lugar para juntarlos y que alguien llame y vea si su número era falso».
 * El botón «🚫 No tiene WhatsApp» (resultado `sin_whatsapp` de LeadSeguimiento) marca `sin_whatsapp_at` y lo pone para
 * hoy; la bandeja «📞 Por llamar» los junta. Ahí: llamar, mandar SMS, o registrar contestó / no contestó / número
 * equivocado. Sale de la bandeja al contestar o al cerrarse.
 */
class SinWhatsApp
{
    /** Liga sms: con un mensaje corto (mismo estilo de EstiloMensajes) para quien no contesta la llamada. */
    public static function sms(FormSubmission $lead, ?User $asesor): ?string
    {
        $tel = LeadResumen::tel10($lead->phone);
        if (! $tel) {
            return null;
        }
        $mio = LeadResumen::tel10($asesor?->whatsapp ?: $asesor?->phone);
        $texto = EstiloMensajes::inicio(LeadSituacion::nombreReal($lead), $asesor?->name)
            . ' Recibí tu solicitud en nuestro sitio e intenté escribirte por WhatsApp, pero tu número no aparece ahí. ¿Te puedo llamar?'
            . ($mio ? ' Mi número es ' . substr($mio, 0, 2) . ' ' . substr($mio, 2, 4) . ' ' . substr($mio, 6) . '.' : '');

        return 'sms:+52' . $tel . '?&body=' . rawurlencode($texto);
    }

    public static function pendiente(FormSubmission $lead): bool
    {
        return $lead->sin_whatsapp_at !== null && ! $lead->responded_at && ! in_array($lead->status, ['lost', 'won'], true);
    }
}
