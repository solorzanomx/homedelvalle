<?php

namespace App\Support;

use App\Models\BlogWaClic;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Lee un mensaje de WhatsApp que llegó desde el blog (2026-12-05, docs/funcionalidades/blog-whatsapp-rastro.md):
 * "(ref: p32)" artículo · "(ref: p32-K7Q)" clic sin formulario · "(ref: p32 · L456)" lead que ya dejó sus datos.
 * Si trae el estimado de la calculadora de sucesión ("mi estimado fue de $108,000 a $219,000"), también lo toma.
 */
class WhatsAppEntrante
{
    /** @return array{texto: string, post: ?Post, clic: ?BlogWaClic, lead_id: ?int, estimado: ?array{0: int, 1: int}} */
    public static function leer(string $mensaje): array
    {
        $m = trim($mensaje);
        $post = preg_match('/ref:\s*p(\d+)/i', $m, $a) ? Post::find((int) $a[1]) : null;
        $clic = preg_match('/ref:\s*p\d+-([A-Z0-9]{4})/i', $m, $b) ? BlogWaClic::where('code', strtoupper($b[1]))->first() : null;
        $lead = preg_match('/\bL(\d+)\b/', $m, $c) ? (int) $c[1] : null;
        $lead ??= self::leadDeFolio($m);   // «Folio HDV-8DB8-376» de los formularios del sitio (2026-12-17)
        $est = preg_match('/estimado fue de \$([\d,\.]+) a \$([\d,\.]+)/i', $m, $e)
            ? [(int) preg_replace('/\D/', '', $e[1]), (int) preg_replace('/\D/', '', $e[2])] : null;
        $post ??= $clic?->post;
        // Botón de WhatsApp de la ficha de un inmueble del sitio (2026-12-13): "(ref: inm12-K7Q4)"
        $clicInm = preg_match('/ref:\s*inm\d+-([A-Z0-9]{4})/i', $m, $f) ? \App\Models\ContactoClic::where('code', strtoupper($f[1]))->first() : null;
        $inmueble = preg_match('/ref:\s*inm(\d+)/i', $m, $g) ? \App\Models\Property::find((int) $g[1]) : $clicInm?->property;
        $texto = trim(preg_replace('/\s*\(ref:[^)]*\)\s*/i', ' ', $m));

        return ['texto' => $texto, 'post' => $post, 'clic' => $clic, 'lead_id' => $lead, 'estimado' => $est, 'inmueble' => $inmueble, 'clic_inmueble' => $clicInm];
    }

    /**
     * El folio que dan los formularios del sitio al terminar (`HDV-{4 hex}-{id}`, con prefijo B2B/PR/RENTA en algunos) y la
     * calculadora de valor (`HDV-{id}`). Caso real: «Hola, acabo de revisar mi predio en Miravalle… Folio HDV-8DB8-376» (Analiza
     * tu predio). Se verifica que el código corresponda al número (no se liga un lead por adivinar un id).
     */
    public static function leadDeFolio(string $m): ?int
    {
        if (preg_match('/\bHDV-(?:(B2B|PR|RENTA)-)?([A-F0-9]{4})-(\d+)\b/i', $m, $f)) {
            $id = (int) $f[3];
            $sufijos = match (strtoupper($f[1])) {
                'B2B' => ['b2b'],
                'PR' => ['propietario_renta'],
                'RENTA' => ['arrendatario'],
                default => ['analiza_predio', 'vendedor_predio', 'vendedor', 'contacto', 'comprador', ''],
            };
            foreach ($sufijos as $suf) {
                if (strtoupper(substr(md5($id . $suf), 0, 4)) === strtoupper($f[2])) {
                    return $id;
                }
            }

            return null;
        }

        return preg_match('/\bFolio\s+HDV-(\d+)\b/i', $m, $g) ? (int) $g[1] : null;   // calculadora de valor (sin código)
    }

    /**
     * Número de lead a partir de lo que se escribe en un buscador (CRM y app, 2026-12-17: «busco HDV-8DB8-376 y no me encuentra
     * nada»): el folio de los formularios (verificado), la referencia del WhatsApp del blog «L376» o «#376».
     */
    public static function idDeBusqueda(string $texto): ?int
    {
        $t = trim($texto);

        return self::leadDeFolio($t)
            ?? GruposWhatsapp::leadDe(GruposWhatsapp::buscar($t))   // folio del grupo de WhatsApp «HDV Legal 012» (2026-12-22)
            ?? (preg_match('/^(?:L|#)\s*(\d+)$/i', $t, $m) ? (int) $m[1] : null);
    }

    /** Datos para el lead nuevo (alta manual desde la app: sin eventos, ella ya está atendiéndolo). */
    public static function datosLead(array $r, string $tel, ?string $nombre, User $u): array
    {
        if ($i = $r['inmueble'] ?? null) {   // pregunta por un inmueble publicado (mismo caso que el formulario de su ficha)
            return [
                'form_type' => 'interes_inmueble', 'lead_tag' => 'LEAD_INTERES_INMUEBLE',
                'source_page' => '/propiedades/' . $i->id,
                'full_name' => trim((string) $nombre) ?: 'WhatsApp de la ficha del sitio',
                'phone' => $tel, 'status' => 'new', 'lead_temperature' => 'warm', 'assigned_to' => $u->id,
                'utm_source' => $r['clic_inmueble']?->utm_source, 'utm_campaign' => $r['clic_inmueble']?->utm_campaign,
                'payload' => array_filter([
                    'propiedad_local_id' => $i->id, 'inmueble' => $i->title, 'mensaje' => Str::limit($r['texto'], 1000, ''),
                    'origen' => 'WhatsApp desde la ficha de un inmueble del sitio', 'wa_clic' => $r['clic_inmueble']?->code, 'alta_desde' => 'whatsapp_app',
                ], fn ($v) => $v !== null && $v !== ''),
            ];
        }
        $calc = $r['estimado'] !== null;
        $p = array_filter([
            'origen' => $calc ? 'blog_calculadora_sucesion' : 'blog_whatsapp',
            'mensaje' => Str::limit($r['texto'], 1000, ''),
            'intento' => $calc ? null : 'Pidió informes por WhatsApp desde el blog',
            'estimado_min' => $r['estimado'][0] ?? null,
            'estimado_max' => $r['estimado'][1] ?? null,
            'wa_clic' => $r['clic']?->code,
            'cta' => $r['clic']?->location,
            'cluster' => $r['clic']?->variant,
            'alta_desde' => 'whatsapp_app',
        ], fn ($v) => $v !== null && $v !== '');

        return [
            'form_type' => $calc ? 'vendedor_predio' : 'contacto',
            'lead_tag' => $calc ? 'LEAD_CALCULADORA_SUCESION' : 'LEAD_BLOG_WHATSAPP',
            'source_page' => $r['post'] ? '/blog/' . $r['post']->slug : '/blog',
            'landing_post_id' => $r['post']?->id,
            'full_name' => trim((string) $nombre) ?: 'WhatsApp del blog',
            'phone' => $tel,
            'status' => 'new',
            'lead_temperature' => 'warm',
            'assigned_to' => $u->id,
            'utm_source' => $r['clic']?->utm_source,
            'utm_campaign' => $r['clic']?->utm_campaign,
            'payload' => $p,
        ];
    }
}
