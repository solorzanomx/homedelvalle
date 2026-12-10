<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\SiteSetting;
use App\Models\User;

/**
 * Reparto automático de leads (2026-12-09, pedido de Alejandro: «yo consigo los predios, Ana Laura las ventas y rentas»).
 * - Portales (preguntas de departamentos en venta y renta): form_type inmuebles24 (Inmuebles24, Lamudi… por correo) o
 *   easybroker → responsable de portales.
 * - Todo lo demás que llega solo (formularios del sitio, blog, calculadoras, Analiza tu predio, cartas) → responsable
 *   del sitio.
 * Solo asigna si el lead no trae responsable (las altas manuales y la app ya lo ponen). Lo corre LeadEntrante::llego,
 * la entrada única de formularios y portales. Los responsables se eligen en Leads → «Reparto automático».
 */
class RepartoLeads
{
    /** Preguntas por un inmueble publicado: portales y, desde 2026-12-09, la ficha de un inmueble del sitio. */
    public const PORTALES = ['inmuebles24', 'easybroker', 'interes_inmueble'];

    public static function esDePortal(FormSubmission $l): bool
    {
        return in_array($l->form_type, self::PORTALES, true);
    }

    public static function responsable(FormSubmission $l): ?int
    {
        $s = SiteSetting::first();
        $id = self::esDePortal($l) ? $s?->leads_portales_user_id : $s?->leads_sitio_user_id;

        // Solo si sigue activo y es del equipo (User::asignables)
        return $id && User::asignables()->whereKey($id)->exists() ? (int) $id : null;
    }

    /** Asigna el responsable si no tiene. @return bool si cambió */
    public static function asignar(FormSubmission $l): bool
    {
        if ($l->assigned_to || ! ($id = self::responsable($l))) {
            return false;
        }
        FormSubmission::withoutEvents(fn () => $l->forceFill(['assigned_to' => $id])->save());

        return true;
    }
}
