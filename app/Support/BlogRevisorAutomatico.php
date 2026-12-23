<?php

namespace App\Support;

use App\Models\Post;
use App\Models\PostCategory;
use App\Services\BlogAIService;

/**
 * Revisor automático de borradores del blog (2026-12-09, docs/funcionalidades/blog-aprendizaje.md).
 *
 * Corre justo después de que la IA escribe el borrador. Son las correcciones que se repetían a mano en cada bloque
 * (126–145). Dos tipos:
 *  - ARREGLOS mecánicos seguros (se aplican solos): sufijo «| Home del Valle» en el título de Google, categoría según
 *    el tema (renta / departamento / herencias), «valuador certificado» → «perito valuador», «valuación gratuita» →
 *    «opinión de valor gratuita», «recuadro de arriba» en la intro y «calculadora de más abajo» al final.
 *  - AVISOS («⚠ Revisa»): lo que necesita criterio humano — cifras y porcentajes, leyes o iniciativas con año,
 *    palabras clave repetidas, ligas internas rotas, temas parecidos a uno publicado, cierres que mandan a /contacto,
 *    «usted», largo del título/descripción.
 * Nunca toca slug, status ni published_at. El texto original de la IA se guarda en body_ia (para BlogLecciones).
 */
class BlogRevisorAutomatico
{
    /** Reemplazos de texto seguros (en el HTML del cuerpo). */
    private const REEMPLAZOS = [
        'valuador certificado externo' => 'perito valuador',
        'valuadores certificados externos' => 'peritos valuadores',
        'valuador certificado' => 'perito valuador',
        'valuadores certificados' => 'peritos valuadores',
        'valuación gratuita' => 'opinión de valor gratuita',
        'valuación gratis' => 'opinión de valor gratuita',
        'portales inmobiliarios' => 'anuncios inmobiliarios',
    ];

    /** @return array{arreglos: list<string>, avisos: list<string>} */
    public static function revisar(Post $post, bool $guardar = true): array
    {
        $arreglos = [];
        $avisos = [];
        $cambios = [];
        $body = (string) $post->body;

        if ($post->body_ia === null && $body !== '') {
            $cambios['body_ia'] = $body;
        }

        // ── Título y descripción para Google ──
        $mt = (string) $post->meta_title;
        // «| Home del Valle», «| Home del V...» (cortado) o cualquier cola «| Benito Juá...» que la IA dejó truncada
        $limpio = trim(preg_replace(['/\s*[|·–\-]\s*Home(?:\s+del\b.*)?$/iu', '/\s*\|\s*[^|]*(?:\.\.\.|…)$/u', '/\s*\|\s*Guía$/iu'], '', $mt));
        if ($limpio !== $mt && $limpio !== '') {
            $cambios['meta_title'] = $limpio;
            $arreglos[] = 'Quité «| Home del Valle» del título de Google (el sitio lo agrega solo).';
            $mt = $limpio;
        }
        if (mb_strlen($mt) > 60) {
            $avisos[] = 'El título de Google tiene ' . mb_strlen($mt) . ' caracteres (máx. 60): Google lo va a cortar.';
        }
        $md = mb_strlen((string) $post->meta_description);
        if ($md && ($md < 110 || $md > 155)) {
            $avisos[] = "La descripción de Google tiene {$md} caracteres (ideal 120–155).";
        }

        // ── Categoría según el tema (la categoría decide el formulario y el tipo de lead) ──
        $slug = (string) $post->slug;
        $catSlug = $post->category?->slug;
        $debe = null;
        if (preg_match('/hered|sucesion|testamento/i', $slug)) {
            $debe = 'herencias-y-sucesiones';
        } elseif (BlogCluster::esDeRenta($post)) {
            $debe = 'renta-e-inquilinos';
        } elseif (preg_match('/departamento|(^|-)depa(-|$)/i', $slug)) {
            $debe = 'vender-tu-propiedad';
        }
        // Herencias: la calculadora de sucesión es lo que convierte (el post de sucesión: ~5 leads por cada 100 clics).
        // 2026-12-09: los borradores de herencias salían sin ella y sin mencionarla en la intro.
        $esHerencia = $debe === 'herencias-y-sucesiones' || $catSlug === 'herencias-y-sucesiones';
        if ($esHerencia && \Illuminate\Support\Facades\Schema::hasColumn('posts', 'show_succession_calculator') && ! $post->show_succession_calculator) {
            $cambios['show_succession_calculator'] = true;
            $arreglos[] = 'Activé la calculadora de sucesión (es lo que más leads trae en herencias).';
        }
        if ($debe && $catSlug !== $debe && ($cat = PostCategory::where('slug', $debe)->first())) {
            $cambios['category_id'] = $cat->id;
            $arreglos[] = 'Categoría «' . ($post->category?->name ?? 'sin categoría') . '» → «' . $cat->name . '» (así el formulario y el lead corresponden al tema).';
        } elseif (! $debe && in_array($catSlug, ['expertos-insights', null], true)) {
            $avisos[] = 'Está en «Expertos & Insights», que no muestra formulario al final. Si le habla a un dueño, cámbiala.';
        }

        // ── Cuerpo: reemplazos seguros + posición del recuadro/calculadora ──
        $nuevo = $body;
        foreach (self::REEMPLAZOS as $de => $a) {
            $n = 0;
            $nuevo = str_ireplace($de, $a, $nuevo, $n);
            if ($n) {
                $arreglos[] = "«{$de}» → «{$a}» ({$n}).";
            }
        }
        [$nuevo, $posicion] = self::corregirPosiciones($nuevo);
        array_push($arreglos, ...$posicion);
        if ($nuevo !== $body) {
            $cambios['body'] = $nuevo;
        }

        // ── Avisos sobre el texto ──
        $texto = self::texto($nuevo);
        array_push($avisos, ...self::cifras($texto));
        array_push($avisos, ...self::leyesConAnio($texto));
        array_push($avisos, ...self::aniosViejos($texto . ' ' . $post->title . ' ' . $mt));
        if ($k = self::keywordRepetida($texto, (string) $post->focus_keyword)) {
            $avisos[] = $k;
        }
        array_push($avisos, ...self::ligasRotas($nuevo));
        array_push($avisos, ...self::fuentes($post->title . '', $nuevo, $texto));
        if ($p = self::parecidoAPublicado($post)) {
            $avisos[] = $p;
        }
        $intro = mb_strtolower(self::texto(substr($nuevo, 0, (int) (stripos($nuevo, '<h2') ?: strlen($nuevo)))));
        if ($esHerencia && ! str_contains($intro, 'calculadora')) {
            $avisos[] = 'La intro no anuncia la calculadora de sucesión. Agrega en el 2.º párrafo: «Usa la calculadora más abajo: con el valor del inmueble y el número de herederos te da el desglose completo». Sin eso, un post de herencias puede tener tráfico y cero leads (pasó con «sin testamento»).';
        }
        if (BlogCluster::llevaCalculadora($post) && ! str_contains($intro, 'recuadro')) {
            $avisos[] = 'Es de departamento y la intro no menciona el recuadro de precios de abajo («En el recuadro de abajo está el precio por m² de tu zona…»).';
        }
        if (self::cierreAContacto($nuevo)) {
            $avisos[] = 'El cierre manda a /contacto. Mejor: «déjanos tus datos aquí abajo» (el formulario está al final del post).';
        }
        if (preg_match_all('/\busted(es)?\b/iu', $texto, $m) && count($m[0]) > 0) {
            $avisos[] = 'Usa «usted» ' . count($m[0]) . ' vez/veces: el blog siempre es de «tú».';
        }

        $cambios['revision_auto'] = ['arreglos' => $arreglos, 'avisos' => array_values(array_unique($avisos)), 'at' => now()->toDateTimeString()];
        if ($guardar) {
            $post->forceFill($cambios)->save();
        }

        return ['arreglos' => $arreglos, 'avisos' => $cambios['revision_auto']['avisos']];
    }

    /**
     * El recuadro de precios va DEBAJO de la intro y la calculadora a ~30 %: en la intro es «de abajo»; en la mitad
     * final del artículo la calculadora quedó «más arriba».
     *
     * @return array{0: string, 1: list<string>}
     */
    private static function corregirPosiciones(string $html): array
    {
        $log = [];
        $primerH2 = stripos($html, '<h2');
        if ($primerH2 !== false) {
            $intro = substr($html, 0, $primerH2);
            $n = 0;
            $intro2 = preg_replace('/recuadro (de )?arriba/iu', 'recuadro de abajo', $intro, -1, $n);
            if ($n) {
                $html = $intro2 . substr($html, $primerH2);
                $log[] = 'En la intro, «recuadro de arriba» → «recuadro de abajo» (el recuadro va debajo de la intro).';
            }
        }
        $mitad = intdiv(strlen($html), 2);
        $fin = substr($html, $mitad);
        $n = 0;
        $fin2 = preg_replace('/calculadora (que está )?(de )?más abajo|calculadora de abajo/iu', 'calculadora de más arriba', $fin, -1, $n);
        if ($n) {
            $html = substr($html, 0, $mitad) . $fin2;
            $log[] = 'Al final, «calculadora de más abajo» → «de más arriba» (la calculadora queda a ~30 % del artículo).';
        }

        return [$html, $log];
    }

    private static function texto(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '</h2>', '</h3>'], ' ', $html)), ENT_QUOTES)));
    }

    /** Frases alrededor de un hallazgo, para que se encuentre rápido en el editor. */
    private static function frase(string $texto, int $pos, int $len): string
    {
        $ini = max(0, $pos - 50);

        return '«…' . trim(mb_strcut($texto, $ini, $len + 100)) . '…»';
    }

    /** Porcentajes, millones y montos: casi siempre inventados (se permite 5 % = nuestra comisión, y 45–60 días). */
    private static function cifras(string $texto): array
    {
        $out = [];
        preg_match_all('/\d+(?:[.,]\d+)?\s?(?:%|por ciento)|\$\s?\d[\d,.]*|\d+(?:[.,]\d+)?\s?millones?/iu', $texto, $m, PREG_OFFSET_CAPTURE);
        foreach ($m[0] as [$hit, $pos]) {
            if (preg_match('/^5\s?%$/', trim($hit))) {
                continue;   // la comisión de 5 %
            }
            // Datos de zonificación («20 % de área libre», «H3/20/M»): son de la norma, no inventados
            $despues = mb_strtolower(substr($texto, $pos + strlen($hit), 25));
            if (str_contains($despues, 'área libre') || str_contains($despues, 'de area libre') || ($pos > 0 && $texto[$pos - 1] === '/')) {
                continue;
            }
            $out[] = 'Cifra sin fuente: ' . self::frase($texto, $pos, strlen($hit)) . ' — quítala o remite al Observatorio / calculadora / notario.';
            if (count($out) >= 4) {
                break;
            }
        }

        return $out;
    }

    /**
     * Fuentes oficiales (2026-12-23, docs/funcionalidades/blog-fuentes-oficiales.md): un artículo de zonificación,
     * herencias, impuestos o renta debe nombrar a la institución que lo regula (el sitio la liga sola), y no llevar
     * ligas externas fuera del catálogo (las URLs inventadas o de sitios no oficiales restan confianza).
     */
    private static function fuentes(string $titulo, string $html, string $texto): array
    {
        $out = [];
        $temas = array_intersect(\App\Support\FuentesOficiales::temas($titulo, $texto), ['zonificacion', 'herencia', 'impuestos', 'renta', 'condominio']);
        if ($temas && ! \App\Support\FuentesOficiales::mencionadas($texto)) {
            $out[] = 'Sin fuente oficial: es un tema de ' . implode(' / ', $temas) . ' y no nombra a ninguna institución (SEDUVI, Registro Público, Código Civil, SAT…). Agrega quién lo regula y un «Cómo comprobarlo tú».';
        }
        $oficiales = \App\Support\FuentesOficiales::dominios();
        preg_match_all('/href=["\'](https?:\/\/([^\/"\']+)[^"\']*)/i', $html, $m, PREG_SET_ORDER);
        foreach ($m as [, $url, $host]) {
            $host = strtolower($host);
            if (str_contains($host, 'homedelvalle.mx') || $host === 'wa.me' || in_array($host, $oficiales, true) || str_ends_with($host, '.gob.mx')) {
                continue;
            }
            $out[] = 'Liga externa no oficial: ' . $url . ' — cámbiala por una fuente oficial o quítala.';
            if (count($out) >= 4) {
                break;
            }
        }

        return $out;
    }

        /** «En 2026 se discutió una iniciativa…»: afirmaciones legales con año que no podemos verificar. */
    private static function leyesConAnio(string $texto): array
    {
        $out = [];
        if (preg_match_all('/[^.]*\b(iniciativa|reforma|decreto|nueva ley|se aprobó|entra en vigor|entró en vigor)\b[^.]*\b20\d\d\b[^.]*\.|[^.]*\b20\d\d\b[^.]*\b(iniciativa|reforma|decreto|nueva ley|se aprobó|entra en vigor|entró en vigor)\b[^.]*\./iu', $texto, $m)) {
            foreach (array_slice($m[0], 0, 2) as $f) {
                $out[] = 'Afirmación legal con fecha: «' . trim(mb_substr($f, 0, 220)) . '» — confírmala o déjala como «verifica con tu notario o abogado».';
            }
        }

        return $out;
    }

    private static function aniosViejos(string $texto): array
    {
        $editorial = BlogAIService::anioEditorial();
        preg_match_all('/\b(20[12]\d)\b/', $texto, $m);
        $viejos = array_unique(array_filter($m[1], fn ($a) => (int) $a < $editorial - 1));

        return $viejos ? ['Menciona ' . implode(', ', $viejos) . ' (año editorial: ' . $editorial . '). Revisa que no sea un dato viejo.'] : [];
    }

    /** La misma frase clave 4+ veces suena a relleno («aumento de renta 2027 CDMX»…). */
    private static function keywordRepetida(string $texto, string $kw): ?string
    {
        $kw = trim(mb_strtolower($kw));
        if (mb_strlen($kw) < 8) {
            return null;
        }
        $n = mb_substr_count(mb_strtolower($texto), $kw);

        return $n >= 4 ? "La frase clave «{$kw}» aparece {$n} veces: suena forzada. Déjala en el título, la intro y un subtítulo." : null;
    }

    /** Ligas internas a /blog/… que no existen o no están publicadas. */
    private static function ligasRotas(string $html): array
    {
        preg_match_all('#href="(?:https?://(?:www\.)?homedelvalle\.mx)?/blog/([a-z0-9\-]+)"#i', $html, $m);
        $rotas = [];
        foreach (array_unique($m[1]) as $slug) {
            if (! Post::where('slug', $slug)->where('status', 'published')->exists()) {
                $rotas[] = 'Liga a /blog/' . $slug . ' que no existe o no está publicada.';
            }
        }
        if (preg_match('#admin\.homedelvalle\.mx#i', $html)) {
            $rotas[] = 'Hay una liga a admin.homedelvalle.mx (debe ser relativa, sin dominio).';
        }

        return $rotas;
    }

    /** ¿Ya hay un post publicado que pelea por lo mismo? (palabras del slug en común). */
    private static function parecidoAPublicado(Post $post): ?string
    {
        $vacias = ['de', 'la', 'el', 'en', 'tu', 'mi', 'y', 'o', 'a', 'que', 'como', 'para', 'por', 'un', 'una', 'los', 'las', 'del', 'cdmx', 'benito', 'juarez', 'bj', 'cuanto', 'cuando', 'es', 'se', 'con', 'sin', 'al'];
        $palabras = fn ($s) => array_values(array_diff(array_unique(explode('-', preg_replace('/-\d{4}$/', '', (string) $s))), $vacias));
        $mias = $palabras($post->slug);
        if (count($mias) < 2) {
            return null;
        }
        $mejor = null;
        $max = 0;
        foreach (Post::where('status', 'published')->where('id', '!=', $post->id)->get(['id', 'slug', 'title']) as $p) {
            $comun = count(array_intersect($mias, $palabras($p->slug)));
            $ratio = $comun / max(count($mias), 1);
            if ($ratio > $max) {
                [$max, $mejor] = [$ratio, $p];
            }
        }

        return $mejor && $max >= 0.7
            ? 'Se parece mucho a «' . $mejor->title . '» (/blog/' . $mejor->slug . '). Revisa que no compitan por la misma búsqueda; si es así, enlázalos o cambia el enfoque.'
            : null;
    }

    /** El último 30 % del artículo (cierre y preguntas frecuentes) manda a /contacto en vez del formulario de abajo. */
    private static function cierreAContacto(string $html): bool
    {
        return (bool) preg_match('#href="[^"]*/contacto"#i', substr($html, (int) (strlen($html) * 0.7)));
    }
}
