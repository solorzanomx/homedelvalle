<?php

namespace App\Support;

use App\Models\Post;
use App\Models\SiteSetting;

/**
 * Arma el link de WhatsApp prellenado por artículo (Fase 3 del prompt de leads del blog): mismo
 * número que ya usa el resto del sitio, mensaje con el título del post y un código de referencia
 * corto para que Alejandro sepa de qué artículo viene la conversación con solo leerla.
 * Usado por el CTA inline (link puro) y por CtaCapture (después de enviar el form).
 */
class BlogWhatsapp
{
    /**
     * @param  ?int  $leadId  si ya dejó sus datos (calculadora, formulario), el número de su lead: "(ref: p32 · L456)"
     *                        para encontrarlo en el CRM al leer el WhatsApp (2026-12-05).
     * @param  ?string  $clic  código del clic (sin formulario): "(ref: p32-K7Q)" → BlogWaClic
     */
    public static function urlFor(?Post $post, string $messageTemplate, ?int $leadId = null, ?string $clic = null): ?string
    {
        $settings = SiteSetting::select('whatsapp_number', 'contact_phone')->first();
        $number = $settings?->whatsapp_number ?: $settings?->contact_phone;
        $digits = $number ? preg_replace('/[^0-9]/', '', $number) : null;
        if (! $digits) {
            return null;
        }
        $digits = strlen($digits) === 10 ? '52' . $digits : $digits;

        $ref = 'p' . ($post?->id ?? 0) . ($clic ? '-' . $clic : '') . ($leadId ? ' · L' . $leadId : '');
        $message = str_replace('{titulo}', $post?->title ?? '', $messageTemplate) . " (ref: {$ref})";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Liga para los botones de WhatsApp SIN formulario (2026-12-05): pasa por /wa/{post}, que guarda el clic con un
     * código único y abre WhatsApp con "(ref: p32-K7Q)". Así, cuando la persona escribe, el CRM sabe de qué artículo
     * y botón vino (📥 Llegó por WhatsApp en la app). Relativa al sitio público.
     */
    public static function clicUrl(?Post $post, string $messageTemplate, string $location, ?string $variant = null): ?string
    {
        if (! self::urlFor($post, $messageTemplate)) {
            return null;
        }

        return route('blog.wa', array_filter(['post' => $post?->id ?? 0, 'l' => $location, 'v' => $variant, 'm' => $messageTemplate]), false);
    }

    /** Código corto sin letras confusas (0/O, 1/I). */
    public static function codigo(): string
    {
        do {
            $c = collect(range(1, 4))->map(fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)])->implode('');
        } while (\App\Models\BlogWaClic::where('code', $c)->exists());

        return $c;
    }
}
