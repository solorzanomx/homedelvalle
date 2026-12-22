<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Symfony\Component\Mime\Email;

/**
 * Que los correos lleguen a la bandeja y no a spam (2026-12-22, docs/funcionalidades/entregabilidad-correo.md).
 * Se aplica a TODO correo que sí sale (listener MessageSending de AppServiceProvider, después del candado):
 *  - versión en texto plano cuando solo trae HTML (los filtros castigan el correo solo-HTML);
 *  - List-Unsubscribe + List-Unsubscribe-Post (baja de un clic, RFC 8058) en correos a personas de fuera del equipo:
 *    Gmail muestra «Anular suscripción» en vez de que la persona pulse «Denunciar spam».
 * La baja registra `optout` de correo en contact_consents: deja de recibir promociones y felicitaciones.
 */
class Entregabilidad
{
    public static function preparar(Email $m): void
    {
        try {
            self::textoPlano($m);
            self::listaBaja($m);
        } catch (\Throwable $e) {
            report($e);   // nunca impedir un envío por esto
        }
    }

    public static function textoPlano(Email $m): void
    {
        $html = $m->getHtmlBody();
        if ($m->getTextBody() !== null || ! is_string($html) || trim($html) === '') {
            return;
        }
        $m->text(self::aTexto($html), 'utf-8');
    }

    public static function aTexto(string $html): string
    {
        $html = preg_replace('#<(style|script|head)\b[^>]*>.*?</\1>#is', '', $html);
        // Ligas: «texto (url)» para que se puedan abrir desde el texto plano
        $html = preg_replace_callback('#<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', function ($x) {
            $txt = trim(strip_tags($x[2]));
            $url = html_entity_decode($x[1]);
            if (str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') || $txt === '' || $txt === $url) {
                return $txt !== '' ? $txt : $url;
            }

            return "{$txt} ({$url})";
        }, $html);
        $html = preg_replace('#<br\s*/?>#i', "\n", $html);
        $html = preg_replace('#</(p|div|tr|h[1-6]|li|table)>#i', "\n\n", $html);
        $txt = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $txt = preg_replace("/[ \t\x{00A0}]+/u", ' ', $txt);
        $txt = preg_replace("/ *\n */", "\n", $txt);
        $txt = preg_replace("/\n{3,}/", "\n\n", $txt);

        return trim($txt);
    }

    public static function listaBaja(Email $m): void
    {
        $h = $m->getHeaders();
        if ($h->has('List-Unsubscribe')) {
            return;
        }
        $to = $m->getTo();
        if (count($to) !== 1 || ModoPrueba::esDelEquipo($to[0]->getAddress())) {
            return;
        }
        $h->addTextHeader('List-Unsubscribe', '<' . self::ligaBaja($to[0]->getAddress()) . '>');
        $h->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
    }

    /** Liga pública de baja: el correo va cifrado (nunca legible en la URL). */
    public static function ligaBaja(string $email): string
    {
        $t = Crypt::encryptString(mb_strtolower(trim($email)));

        return rtrim((string) config('app.url'), '/') . route('correo.baja', ['t' => $t], false);
    }

    public static function correoDe(string $t): ?string
    {
        try {
            return \App\Models\ContactConsent::correo(Crypt::decryptString($t));
        } catch (\Throwable) {
            return null;
        }
    }
}
