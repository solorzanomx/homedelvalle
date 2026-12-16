<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Post;
use App\Models\User;

/**
 * Primer mensaje a un lead del BLOG: una presentación tranquila para iniciar la conversación (2026-12-16,
 * docs/funcionalidades/leads-seguimiento.md). Alejandro: «en los leads de temas de blog, tanto atrasados como no
 * atrasados, me gustaría una respuesta de este tipo, o como presentación, algo tranquilo para iniciar una conversación»:
 *
 *   Buenos días, Eduardo. Te saluda Alejandro, de Home del Valle. Hace unos días nos compartiste tus datos a través de
 *   nuestra calculadora de sucesión, en el artículo «…».
 *
 *   Quería retomar el contacto y ponerme a tus órdenes por si todavía necesitas orientación o apoyo con el tema de la
 *   sucesión de tu propiedad. Con mucho gusto revisamos tu caso.
 *
 *   ¿Sigues considerando realizar algún trámite relacionado con la propiedad?
 *
 * Se arma al momento (no se guarda texto viejo): «Hoy / Ayer / Hace unos días / Hace un par de semanas…» siempre es
 * cierto. Termina con la pregunta (regla 2026-12-14). No vende, no pide datos, no da cifras.
 */
class PresentacionBlog
{
    /** Frase que identifica un texto armado aquí (para rearmarlo fresco en vez de mandar uno guardado con fecha vieja). */
    public const HUELLA = 'ponerme a tus órdenes por si';

    public const ORIGENES = ['blog_calculadora_sucesion', 'blog_cta', 'blog_quick_form', 'blog_whatsapp'];

    public static function aplica(FormSubmission $lead): bool
    {
        if (! empty(($lead->payload ?? [])['carta'])) {
            return false;   // las cartas van de usted y con su propio mensaje
        }

        return in_array((string) (($lead->payload ?? [])['origen'] ?? ''), self::ORIGENES, true)
            || str_starts_with((string) $lead->source_page, '/blog/')
            || (bool) $lead->landing_post_id;
    }

    public static function esSuya(?string $texto): bool
    {
        return $texto !== null && str_contains($texto, self::HUELLA);
    }

    /** El texto guardado, o la presentación rearmada hoy si ese texto salió de aquí (para no mandar un «Hoy» de hace días). */
    public static function fresca(FormSubmission $lead, ?string $texto): ?string
    {
        return self::esSuya($texto) && self::aplica($lead)
            ? self::mensaje($lead, LeadResumen::responsable($lead) ?? auth()->user())
            : $texto;
    }

    public static function mensaje(FormSubmission $lead, User|string|null $asesor = null): string
    {
        $nombreAsesor = $asesor instanceof User ? ($asesor->full_name ?: $asesor->name) : $asesor;
        $dias = $lead->created_at ? (int) $lead->created_at->copy()->startOfDay()->diffInDays(EstiloMensajes::ahora()->startOfDay()) : 0;
        [$apoyo, $pregunta] = self::tema($lead);

        $inicio = EstiloMensajes::inicio(LeadSituacion::nombreReal($lead), $nombreAsesor);
        $retomar = $dias >= 3
            ? "Quería retomar el contacto y ponerme a tus órdenes por si todavía necesitas orientación o apoyo {$apoyo}."
            : "Quería ponerme a tus órdenes por si necesitas orientación o apoyo {$apoyo}.";

        return $inicio . ' ' . self::cuando($dias) . ' ' . self::como($lead) . ".\n\n"
            . $retomar . " Con mucho gusto revisamos tu caso.\n\n"
            . ($dias >= 3 ? $pregunta : str_replace('¿Sigues ', '¿Estás ', $pregunta));   // recién llegado: «¿Estás considerando…?»
    }

    /** «Hoy», «Ayer», «Hace unos días», «Hace un par de semanas», «Hace unas semanas», «Hace un tiempo». */
    public static function cuando(int $dias): string
    {
        return match (true) {
            $dias <= 0 => 'Hoy',
            $dias === 1 => 'Ayer',
            $dias <= 6 => 'Hace unos días',
            $dias <= 20 => 'Hace un par de semanas',
            $dias <= 45 => 'Hace unas semanas',
            default => 'Hace un tiempo',
        };
    }

    /** Cómo llegó: «nos compartiste tus datos a través de nuestra calculadora de sucesión, en el artículo «…»». */
    public static function como(FormSubmission $lead): string
    {
        $origen = (string) (($lead->payload ?? [])['origen'] ?? '');
        $post = LeadSituacion::articulo($lead);
        $titulo = $post ? self::titulo($post) : null;

        return match (true) {
            $origen === 'blog_calculadora_sucesion' => 'nos compartiste tus datos a través de nuestra calculadora de sucesión' . ($titulo ? ", en el artículo «{$titulo}»" : ''),
            $origen === 'blog_whatsapp' => 'nos escribiste' . ($titulo ? " desde nuestro artículo «{$titulo}»" : ' desde nuestro blog'),
            default => 'nos compartiste tus datos' . ($titulo ? " en nuestro artículo «{$titulo}»" : ' en nuestro blog'),
        };
    }

    /** Título corto y sin año: «¿Cuánto ISR paga una propiedad heredada en 2027?» → «¿Cuánto ISR paga una propiedad heredada?». */
    public static function titulo(Post $post): string
    {
        $t = (string) $post->title;
        // «¿Cuánto cuesta una sucesión en CDMX en 2026? Notaría vs juicio…» → solo la pregunta (2026-12-16, caso real)
        if (str_starts_with($t, '¿') && ($q = mb_strpos($t, '?')) !== false) {
            $t = mb_substr($t, 0, $q + 1);
        }
        $t = trim(preg_split('/\s*(?::|\||—| - )\s*/u', $t)[0] ?? $t);
        $t = preg_replace('/\s*\(?\b(en|para|de)?\s*20\d\d\)?(?=\s*\??$)/iu', '', $t);   // «… en 2027?», «(2027)»
        $t = trim(preg_replace('/\s+/', ' ', $t));
        if (str_starts_with($t, '¿') && ! str_ends_with($t, '?')) {
            $t .= '?';
        }

        return $t;
    }

    /** [con qué lo apoyamos, la pregunta] según su tema. Nunca habla de vender a quien llegó por una herencia. */
    public static function tema(FormSubmission $lead): array
    {
        $cluster = BlogCluster::forPost(LeadSituacion::articulo($lead)) ?? (($lead->payload ?? [])['cluster'] ?? null);

        return match (true) {
            LeadSituacion::tema($lead) === 'sucesion' => ['con el tema de la sucesión de tu propiedad', '¿Sigues considerando realizar algún trámite relacionado con la propiedad?'],
            $cluster === BlogCluster::TERRENO_DESARROLLADORA || LeadSituacion::tema($lead) === 'predio' => ['con lo que puedes hacer con tu casa o terreno', '¿Sigues evaluando qué hacer con el inmueble?'],
            $cluster === BlogCluster::RENTA_PROPIETARIO || LeadSituacion::tema($lead) === 'renta' => ['con la renta de tu inmueble', '¿Sigues pensando en rentarlo?'],
            $cluster === BlogCluster::PROCESO_VENTA || LeadSituacion::tema($lead) === 'vendedor' => ['con la venta de tu inmueble', '¿Sigues considerando venderlo?'],
            $cluster === BlogCluster::PRECIOS_INVERSION => ['con lo que estés evaluando en la zona', '¿Sigues evaluando comprar, vender o invertir en la zona?'],
            $cluster === BlogCluster::GUIAS_COLONIA || LeadSituacion::tema($lead) === 'busca' => ['con tu búsqueda en la zona', '¿Sigues buscando inmueble en la zona?'],
            default => ['con el tema que consultaste', '¿Te quedó alguna duda sobre el tema?'],
        };
    }
}
