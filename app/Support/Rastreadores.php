<?php

namespace App\Support;

/**
 * Buscadores y asistentes de IA que deben poder leer las páginas públicas sin límite de visitas (2026-12-31).
 * Se reconocen por su user agent; un bot que finge serlo pasaría, pero Cloudflare ya frena los de servidores en la nube.
 */
class Rastreadores
{
    public const PATRON = '/googlebot|google-inspectiontool|adsbot-google|bingbot|duckduckbot|yandexbot|applebot|gptbot|chatgpt-user|oai-searchbot|claudebot|claude-searchbot|perplexitybot|facebookexternalhit|whatsapp/i';

    public static function esBuscador(?string $userAgent): bool
    {
        return (bool) preg_match(self::PATRON, (string) $userAgent);
    }
}
