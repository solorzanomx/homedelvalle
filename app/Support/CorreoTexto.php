<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Texto legible de los correos que llegan (2026-12-20, docs/funcionalidades/correo-desde-la-ficha.md). Caso real: el asunto
 * «=?Windows-1252?Q?Re:_Tu_opini=F3n_de_valor_=97_Home_del_Valle?=» se guardaba tal cual y en la ficha se leía con
 * códigos raros; del cuerpo solo quedaban 500 caracteres con todo el historial citado.
 */
class CorreoTexto
{
    /** Decodifica los «encoded-words» MIME (=?charset?Q|B?…?=) que aparezcan en cualquier parte del texto. */
    public static function decodificar(?string $s): string
    {
        $s = (string) $s;
        if (! str_contains($s, '=?')) {
            return $s;
        }
        // Solo los pedazos codificados (lo demás se queda tal cual); entre dos pedazos seguidos el espacio no cuenta (RFC 2047)
        $s = preg_replace('/(\?=)\s+(=\?)/', '$1$2', $s);
        $out = preg_replace_callback('/=\?([^?\s]+)\?([QqBb])\?([^?\s]*)\?=/', function ($m) {
            $bytes = strtoupper($m[2]) === 'B' ? base64_decode($m[3]) : quoted_printable_decode(str_replace('_', ' ', $m[3]));
            try {   // un charset que PHP no conoce lanza ValueError: se deja como venía
                $u = mb_convert_encoding($bytes, 'UTF-8', strtoupper($m[1]) === 'WINDOWS-1252' ? 'Windows-1252' : $m[1]);
            } catch (\ValueError) {
                $u = false;
            }

            return $u !== false && $u !== '' ? $u : $m[0];
        }, $s);

        return trim($out);
    }

    /** Lo que se muestra de un Message guardado: si es HTML (correos automáticos), su texto; si no, tal cual (decodificado). */
    public static function paraLeer(?string $body): string
    {
        $b = self::decodificar($body);
        if (preg_match('~<(html|body|table|div|p|br)\b~i', $b)) {
            $b = self::cuerpo('', $b);
            $b = preg_replace(["/[ \t]+/u", "/\n[ \t]+/u", "/\n{3,}/"], [' ', "\n", "\n\n"], $b);
        }

        return trim($b);
    }

    public static function asunto(?string $s): string
    {
        $a = self::decodificar($s);

        return $a !== '' ? $a : '(sin asunto)';
    }

    /**
     * Cuerpo legible: texto (o HTML convertido), sin el historial citado («El … escribió:», líneas con «>») ni firmas de
     * «Enviado desde mi iPhone». Lo que escribió la persona, completo.
     */
    public static function cuerpo(?string $texto, ?string $html = null): string
    {
        $t = trim((string) $texto);
        if ($t === '' && $html) {
            $h = preg_replace(['~<(head|script|style|title)[^>]*>.*?</\1>~is', '~<(br|/p|/div|/li|/tr|/h\d|/td)[^>]*>~i'], ['', "\n"], $html);
            $t = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $t = str_replace(["\r\n", "\r"], "\n", $t);
        $lineas = [];
        foreach (explode("\n", $t) as $l) {
            $limpia = trim($l);
            // Empieza la cita del correo anterior: todo lo de abajo es historial
            if (preg_match('/^(El|On)\s.+(escribi[oó]|wrote)\s*:?\s*$/iu', $limpia)
                || preg_match('/^-{2,}\s*(Mensaje original|Original Message)/iu', $limpia)
                || preg_match('/^(De|From)\s*:\s.+@/iu', $limpia)) {
                break;
            }
            if (str_starts_with($limpia, '>')) {
                continue;
            }
            $lineas[] = rtrim($l);
        }
        $t = trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lineas)));
        $t = preg_replace('/\n*(Enviado desde mi (iPhone|iPad|celular|Android)|Sent from my (iPhone|iPad))\s*$/iu', '', $t);

        return Str::limit(trim($t), 20000);
    }
}
