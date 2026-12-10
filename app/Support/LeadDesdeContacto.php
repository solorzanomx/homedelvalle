<?php

namespace App\Support;

use App\Models\FormSubmission;
use Illuminate\Support\Facades\Log;

/**
 * Mensajes del sitio que antes solo se guardaban en «Mensajes de contacto» (ContactSubmission) y nunca llegaban a la
 * bandeja de leads (2026-12-09): la pregunta desde la ficha de una propiedad y los formularios de contacto. Ahora
 * también nacen como lead (FormSubmission), así pasan por LeadEntrante: reparto, repetidos, aviso al responsable,
 * app del celular y respuesta con IA. El ContactSubmission se sigue guardando (módulo de mensajes y atribución).
 */
class LeadDesdeContacto
{
    /** Pregunta desde la ficha de un inmueble del sitio → caso «inmueble publicado», va a ventas y rentas. */
    public static function interesInmueble(string $nombre, string $email, string $tel, ?string $mensaje, ?int $propertyId, string $titulo): ?FormSubmission
    {
        return self::crear([
            'form_type' => 'interes_inmueble',
            'lead_tag' => 'LEAD_INTERES_INMUEBLE',
            'source_page' => $propertyId ? '/propiedades/' . $propertyId : '/propiedades',
            'full_name' => $nombre, 'email' => $email, 'phone' => $tel,
            'payload' => array_filter([
                'propiedad_local_id' => $propertyId,
                'inmueble' => $titulo,
                'mensaje' => trim((string) $mensaje) ?: null,
                'origen' => 'Ficha de un inmueble del sitio',
            ]),
        ]);
    }

    /** Formulario de contacto general (/contacto, landings) → caso «consulta general». */
    public static function contacto(array $v, string $pagina, ?string $resumenIa = null): ?FormSubmission
    {
        return self::crear([
            'form_type' => 'contacto',
            'lead_tag' => 'LEAD_CONTACTO',
            'source_page' => $pagina,
            'full_name' => (string) ($v['name'] ?? $v['nombre'] ?? ''),
            'email' => $v['email'] ?? null,
            'phone' => (string) ($v['phone'] ?? $v['whatsapp'] ?? ''),
            'payload' => array_filter([
                'mensaje' => trim((string) ($v['message'] ?? $v['mensaje'] ?? '')) ?: null,
                'interes' => $v['interest'] ?? $v['interes'] ?? null,
                'ai_resumen' => $resumenIa,
                'origen' => 'Formulario de contacto del sitio',
            ]),
        ]);
    }

    private static function crear(array $datos): ?FormSubmission
    {
        try {
            return FormSubmission::create($datos + [
                'status' => 'new',
                'utm_source' => request()->input('utm_source'),
                'utm_medium' => request()->input('utm_medium'),
                'utm_campaign' => request()->input('utm_campaign'),
                'referrer' => request()->headers->get('referer'),
                'ip' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // Nunca tumbar el formulario del cliente: el mensaje ya quedó en «Mensajes de contacto»
            Log::error('LeadDesdeContacto: no se creó el lead', ['error' => $e->getMessage(), 'form_type' => $datos['form_type']]);

            return null;
        }
    }
}
