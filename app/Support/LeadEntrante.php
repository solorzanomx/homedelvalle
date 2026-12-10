<?php

namespace App\Support;

use App\Models\FormSubmission;
use Illuminate\Support\Facades\Log;

/**
 * Lo que pasa cuando entra un lead (2026-12-04): primero, ¿es la misma persona que ya teníamos? (LeadDuplicado);
 * luego el aviso al teléfono: "nuevo lead" o "volvió a escribir". Lo llaman el evento `created` de FormSubmission
 * (formularios del sitio) y los importadores de portales (que crean sin eventos para no mandar acuses).
 */
class LeadEntrante
{
    public static function llego(FormSubmission $lead): void
    {
        // Reparto (2026-12-09): sitio → responsable de predios; portales → responsable de ventas y rentas.
        // Antes de LeadDuplicado: si se une a un lead que ya existía, ese conserva su responsable.
        try {
            RepartoLeads::asignar($lead);
        } catch (\Throwable $e) {
            Log::warning('RepartoLeads: ' . $e->getMessage());
        }
        $r = null;
        try {
            $r = LeadDuplicado::procesar($lead);
        } catch (\Throwable $e) {
            Log::warning('LeadDuplicado: ' . $e->getMessage());
        }
        try {
            match ($r['tipo'] ?? null) {
                'lead' => AvisosEquipo::volvioAEscribir($r['principal'], $lead),
                'cliente' => AvisosEquipo::clienteVolvio($r['principal'], $lead),
                default => AvisosEquipo::leadNuevo($lead),
            };
        } catch (\Throwable $e) {
            Log::warning('Aviso de lead: ' . $e->getMessage());
        }
    }
}
