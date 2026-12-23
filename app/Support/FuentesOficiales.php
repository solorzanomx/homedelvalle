<?php

namespace App\Support;

/**
 * Fuentes oficiales del blog (2026-12-23, docs/funcionalidades/blog-fuentes-oficiales.md).
 * Alejandro: «que el blog esté sustentado por datos reales y verificables: SEDUVI, etc.».
 *
 * UN catálogo de instituciones con su liga revisada a mano. Al mostrar un artículo:
 *  - la PRIMERA mención de cada institución se vuelve liga (solo texto de párrafos, listas y tablas; nunca dentro de
 *    otra liga ni en títulos);
 *  - al final va el recuadro «Fuentes oficiales · compruébalo tú» con las que menciona y las de su tema.
 * La IA NUNCA escribe ligas externas (las inventa): nombra la institución y el sitio la liga desde aquí.
 * `php artisan blog:revisar-fuentes` abre cada liga; si una cambia, se corrige aquí y se actualiza REVISADAS_EL.
 */
class FuentesOficiales
{
    /** Fecha en que se abrieron todas las ligas del catálogo. */
    public const REVISADAS_EL = '2026-12-23';

    /**
     * clave => [nombre, url, qué compruebas ahí, patrones de mención (regex sin delimitadores, sin distinguir mayúsculas)].
     */
    public const CATALOGO = [
        // 2026-12-23: la SEDUVI se extinguió con la reforma a la Ley Orgánica (Gaceta 3-oct-2024); desarrollo urbano y
        // el Certificado Único de Zonificación pasaron a la Secretaría de Planeación, Ordenamiento Territorial y
        // Coordinación Metropolitana (metropolis.cdmx.gob.mx; seduvi.cdmx.gob.mx redirige ahí). El visor CiudadMX
        // conserva «seduvi» en su dirección pero tarda ~20 s en abrir: se liga la página de la Secretaría.
        'seduvi' => ['Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana (antes SEDUVI)', 'https://metropolis.cdmx.gob.mx/',
            'La zonificación de tu predio (uso, niveles y área libre) en su visor de uso de suelo CiudadMX. Desde octubre de 2024 esta Secretaría tiene las funciones de desarrollo urbano de la antigua SEDUVI.',
            ['SEDUVI', 'Secretar[ií]a de Desarrollo Urbano y Vivienda', 'Secretar[ií]a de Planeaci[óo]n, Ordenamiento Territorial y Coordinaci[óo]n Metropolitana', 'CiudadMX']],
        'pddu' => ['Programa Delegacional de Desarrollo Urbano de Benito Juárez', 'https://metropolis.cdmx.gob.mx/programas',
            'Las normas de zonificación de la alcaldía y sus normas particulares.',
            ['Programa Delegacional( de Desarrollo Urbano)?', 'PDDU']],
        'certificado' => ['Certificado Único de Zonificación de Uso del Suelo', 'https://metropolis.cdmx.gob.mx/',
            'Lo expide la Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana, también en versión digital, donde además puedes validar uno que te muestren.',
            ['Certificado [ÚU]nico de Zonificaci[óo]n']],
        'leyes_cdmx' => ['Congreso de la CDMX · Marco legal (Código Civil, Código Fiscal, Ley de Condominio…)', 'https://www.congresocdmx.gob.mx/marco-legal-cdmx-107-2.html',
            'El texto vigente de las leyes de la Ciudad, con su última reforma.',
            ['C[óo]digo Civil( para el Distrito Federal| de la (CDMX|Ciudad de M[ée]xico))?', 'C[óo]digo de Procedimientos Civiles', 'C[óo]digo Fiscal de la (CDMX|Ciudad de M[ée]xico)', 'Ley de Propiedad en Condominio']],
        // Ley de Rentas Justas (Gaceta 21-dic-2026, en vigor el 19-jun-2027): texto oficial en la Gaceta de ese día.
        'rentas_justas' => ['Ley de Relaciones Inquilinarias y Rentas Justas, Razonables y Asequibles (Gaceta Oficial, 21-dic-2026)', 'https://data.consejeria.cdmx.gob.mx/portal_old/uploads/gacetas/e446a55fae189bdac87293c8d565ffcf.pdf',
            'El texto oficial de la ley: tope de aumentos, registro digital de contratos, garantías y sanciones. Entra en vigor el 19 de junio de 2027.',
            ['Ley de Relaciones Inquilinarias( y Rentas Justas, Razonables y Asequibles)?', 'Ley de Rentas Justas', 'Rentas Justas']],
                'consejeria' => ['Consejería Jurídica de la CDMX · Leyes y Gaceta Oficial', 'https://data.consejeria.cdmx.gob.mx/',
            'Leyes de la Ciudad y publicaciones de la Gaceta Oficial.',
            ['Gaceta Oficial', 'Consejer[ií]a Jur[ií]dica']],
        'rppc' => ['Registro Público de la Propiedad y de Comercio de la CDMX', 'https://servicios.consejeria.cdmx.gob.mx/cmscejur/dgrppc/',
            'A nombre de quién está inscrito un inmueble y si tiene gravámenes (certificado de libertad de gravamen).',
            ['Registro P[úu]blico de la Propiedad( y de Comercio)?', 'Registro P[úu]blico', 'RPPC', 'libertad de gravamen']],
        'finanzas' => ['Secretaría de Administración y Finanzas · Predial', 'https://ovica.finanzas.cdmx.gob.mx/',
            'Tu boleta predial, adeudos y el valor catastral de tu inmueble.',
            ['Secretar[ií]a de (Administraci[óo]n y )?Finanzas', 'Tesorer[ií]a( de la CDMX)?', 'boleta predial', 'valor catastral']],
        'notarios' => ['Colegio de Notarios de la Ciudad de México', 'https://www.colegiodenotarios.org.mx/',
            'Directorio de notarías y trámites notariales (sucesiones, testamentos, escrituras).',
            ['Colegio de Notarios']],
        'poder_judicial' => ['Poder Judicial de la CDMX', 'https://www.poderjudicialcdmx.gob.mx/',
            'Juzgados familiares y civiles: juicios sucesorios y de arrendamiento.',
            ['Poder Judicial( de la (CDMX|Ciudad de M[ée]xico))?', 'Tribunal Superior de Justicia', 'juzgado (familiar|de lo familiar)']],
        'sat' => ['SAT · Enajenación de bienes (venta de inmuebles)', 'https://www.sat.gob.mx/portal/public/tramites/enajenacion-de-bienes',
            'Cómo se calcula el ISR al vender y cuándo aplica la exención de casa habitación.',
            ['SAT', 'Servicio de Administraci[óo]n Tributaria']],
        'lisr' => ['Ley del Impuesto sobre la Renta (Cámara de Diputados)', 'https://www.diputados.gob.mx/LeyesBiblio/pdf/LISR.pdf',
            'El texto vigente de la Ley del ISR, incluidos los ingresos exentos.',
            ['Ley del (Impuesto sobre la Renta|ISR)', 'LISR']],
        'prosoc' => ['PROSOC · Procuraduría Social de la CDMX', 'https://prosoc.cdmx.gob.mx/',
            'Condominios: administración, cuotas de mantenimiento y conflictos entre condóminos.',
            ['PROSOC', 'Procuradur[ií]a Social']],
        'profeco' => ['Profeco', 'https://www.gob.mx/profeco',
            'Contratos de inmobiliarias registrados y la NOM-247-SE-2021 (información y contratos de compraventa de vivienda).',
            ['Profeco', 'Procuradur[ií]a Federal del Consumidor', 'NOM-247']],
        'inegi_inpc' => ['INEGI · Índice Nacional de Precios al Consumidor (inflación)', 'https://www.inegi.org.mx/temas/inpc/',
            'La inflación oficial, que sirve de referencia para actualizar rentas.',
            ['INPC', '[ÍI]ndice Nacional de Precios al Consumidor', 'INEGI']],
        'shf' => ['Sociedad Hipotecaria Federal · Índice de precios de la vivienda', 'https://www.gob.mx/shf',
            'La tendencia oficial de precios de vivienda por entidad y alcaldía.',
            ['Sociedad Hipotecaria Federal', 'SHF']],
        'infonavit' => ['Infonavit', 'https://portalmx.infonavit.org.mx/',
            'Saldo y cancelación de un crédito Infonavit; requisitos para vender a un comprador con crédito.',
            ['Infonavit']],
        'fovissste' => ['Fovissste', 'https://www.gob.mx/fovissste',
            'Créditos Fovissste y su cancelación.',
            ['Fovissste']],
        'condusef' => ['Condusef', 'https://www.gob.mx/condusef',
            'Comparar créditos hipotecarios y presentar quejas contra bancos.',
            ['Condusef']],
        'paot' => ['PAOT · Procuraduría Ambiental y del Ordenamiento Territorial', 'https://paot.org.mx/',
            'Denuncias por construcciones que violan la zonificación.',
            ['PAOT', 'Procuradur[ií]a Ambiental y del Ordenamiento Territorial']],
        'invea' => ['Instituto de Verificación Administrativa de la CDMX', 'https://invea.cdmx.gob.mx/',
            'Verificación de obras y establecimientos.',
            ['INVEA', 'Instituto de Verificaci[óo]n Administrativa']],
        'alcaldia' => ['Alcaldía Benito Juárez', 'https://alcaldiabenitojuarez.gob.mx/',
            'Licencias, manifestaciones de construcción y trámites de la alcaldía.',
            ['Alcald[ií]a( de)? Benito Ju[áa]rez']],
        'sre' => ['Secretaría de Relaciones Exteriores · Consulados', 'https://www.gob.mx/sre',
            'Poderes notariales y trámites para quien vive fuera de México.',
            ['Secretar[ií]a de Relaciones Exteriores', 'SRE']],
        'observatorio' => ['Observatorio de precios Home del Valle · Metodología', '/precios/metodologia',
            'De dónde salen nuestros precios publicados por colonia y cada cuándo se actualizan.',
            []],
    ];

    /** Tema del artículo → fuentes que siempre van en su recuadro (además de las que menciona). */
    public const TEMAS = [
        'zonificacion' => ['seduvi', 'pddu', 'certificado'],
        'herencia' => ['leyes_cdmx', 'notarios', 'poder_judicial', 'rppc'],
        'impuestos' => ['sat', 'lisr', 'finanzas'],
        'venta' => ['rppc', 'finanzas', 'profeco'],
        'renta' => ['rentas_justas', 'leyes_cdmx', 'inegi_inpc', 'poder_judicial'],
        'condominio' => ['prosoc', 'leyes_cdmx'],
        'precios' => ['observatorio', 'shf'],
    ];

    private const PALABRAS = [
        'zonificacion' => '/uso de suelo|zonificaci|niveles|área libre|area libre|norma 26|norma 11|cuántos pisos|cuantos pisos|potencial constructivo|desarrolladora|constructora|\bH[2-8]\b|\bHM\b|terreno/iu',
        'herencia' => '/herenc|hereder|heredad|heredé|sucesi|intestad|testament|albacea|fallecid|usufruct|donar|donaci/iu',
        'impuestos' => '/\bISR\b|\bISAI\b|impuesto|predial|catastral/iu',
        'venta' => '/vender|venta|escritur|hipoteca|gravamen|inmobiliaria|exclusiva|comisi[óo]n/iu',
        'renta' => '/rentar|renta\b|arrendamiento|inquilino|fiador|p[óo]liza jur/iu',
        'condominio' => '/condominio|mantenimiento|indiviso/iu',
        'precios' => '/cu[áa]nto vale|precio|plusval|vivir en|mercado de renta|yield|m²|metro cuadrado/iu',
    ];

    /** Temas del artículo, por título (pesa doble) y cuerpo. */
    public static function temas(string $titulo, string $texto = ''): array
    {
        $t = [];
        foreach (self::PALABRAS as $tema => $re) {
            $enTitulo = preg_match($re, $titulo);
            $enCuerpo = $texto !== '' ? preg_match_all($re, $texto) : 0;
            if ($enTitulo || $enCuerpo >= 3) {
                $t[$tema] = ($enTitulo ? 10 : 0) + $enCuerpo;
            }
        }
        arsort($t);

        return array_keys($t);
    }

    /** Claves del catálogo que el texto menciona. */
    public static function mencionadas(string $texto): array
    {
        $out = [];
        foreach (self::CATALOGO as $k => [, , , $pats]) {
            foreach ($pats as $p) {
                if (preg_match('/\b(?:' . $p . ')\b/u' . (self::esSigla($p) ? '' : 'i'), $texto)) {
                    $out[] = $k;
                    break;
                }
            }
        }

        return $out;
    }

    /** Las fuentes del recuadro: las de su tema principal, luego las que menciona, luego las de su 2.º tema. Máximo 6. */
    public static function paraArticulo(string $titulo, string $html): array
    {
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $temas = array_slice(self::temas($titulo, $texto), 0, 2);
        $claves = array_merge($temas ? self::TEMAS[$temas[0]] : [], self::mencionadas($texto), isset($temas[1]) ? self::TEMAS[$temas[1]] : []);

        return array_slice(array_values(array_unique($claves)), 0, 6);
    }

    /**
     * Liga la PRIMERA mención de cada institución del catálogo. Solo en texto de <p>, <li> y <td>, nunca dentro de una
     * liga, un título o un bloque del sitio (los módulos de conversión se inyectan después).
     */
    public static function enlazar(string $html): string
    {
        if (trim($html) === '' || ! class_exists(\DOMDocument::class)) {
            return $html;
        }
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<?xml encoding="UTF-8"><div id="hdv-fo-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $ok) {
            return $html;
        }
        $xp = new \DOMXPath($doc);
        $nodos = $xp->query('//*[self::p or self::li or self::td]//text()[not(ancestor::a) and not(ancestor::h1) and not(ancestor::h2) and not(ancestor::h3) and not(ancestor::h4) and not(ancestor::script) and not(ancestor::style)]');
        $hechas = [];
        $cambio = false;
        foreach (iterator_to_array($nodos) as $nodo) {
            // En cada pedazo de texto liga la mención que aparece PRIMERO; el resto se sigue revisando.
            while (true) {
                $mejor = null;
                foreach (self::CATALOGO as $k => [$nombre, $url, , $pats]) {
                    if (isset($hechas[$k]) || ! $pats || ! str_starts_with($url, 'http')) {
                        continue;
                    }
                    foreach ($pats as $p) {
                        if (preg_match('/\b(?:' . $p . ')\b/u' . (self::esSigla($p) ? '' : 'i'), $nodo->nodeValue, $m, PREG_OFFSET_CAPTURE)
                            && ($mejor === null || $m[0][1] < $mejor[1])) {
                            $mejor = [$m[0][0], $m[0][1], $k, $nombre, $url];
                        }
                    }
                }
                if ($mejor === null) {
                    break;
                }
                [$txt, $pos, $k, $nombre, $url] = $mejor;
                $a = $doc->createElement('a');
                $a->appendChild($doc->createTextNode($txt));
                $a->setAttribute('href', $url);
                $a->setAttribute('target', '_blank');
                $a->setAttribute('rel', 'noopener');
                $a->setAttribute('class', 'hdv-fuente');
                $a->setAttribute('title', $nombre . ' (fuente oficial)');
                $padre = $nodo->parentNode;
                $resto = $doc->createTextNode(substr($nodo->nodeValue, $pos + strlen($txt)));
                $padre->insertBefore($doc->createTextNode(substr($nodo->nodeValue, 0, $pos)), $nodo);
                $padre->insertBefore($a, $nodo);
                $padre->insertBefore($resto, $nodo);
                $padre->removeChild($nodo);
                // La SEDUVI se extinguió en 2024: la primera mención aclara quién la sustituye (sin pisar una
                // aclaración que ya traiga entre paréntesis).
                if ($k === 'seduvi' && preg_match('/^(SEDUVI|Secretar[ií]a de Desarrollo Urbano y Vivienda)$/iu', $txt) && ! preg_match('/^\s*\(/u', $resto->nodeValue)) {
                    $padre->insertBefore($doc->createTextNode(' (hoy, Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana)'), $resto);
                }
                $nodo = $resto;
                $hechas[$k] = true;
                $cambio = true;
            }
        }
        if (! $cambio) {
            return $html;
        }
        $raiz = $doc->getElementById('hdv-fo-root');
        $out = '';
        foreach ($raiz->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }

        return $out;
    }

    /** Recuadro «Fuentes oficiales · compruébalo tú» (vacío si no hay fuentes). */
    public static function recuadro(string $titulo, string $html): string
    {
        $claves = self::paraArticulo($titulo, $html);
        if (! $claves) {
            return '';
        }
        $items = '';
        foreach ($claves as $k) {
            [$nombre, $url, $sirve] = self::CATALOGO[$k];
            $externa = str_starts_with($url, 'http');
            $items .= '<li><a href="' . e($url) . '"' . ($externa ? ' target="_blank" rel="noopener"' : '') . '>' . e($nombre) . '</a>'
                . '<span> — ' . e($sirve) . '</span></li>';
        }
        $fecha = \Carbon\Carbon::parse(self::REVISADAS_EL)->locale('es')->isoFormat('D [de] MMMM [de] YYYY');

        return '<aside class="hdv-fuentes not-prose" data-track-location="fuentes_oficiales">'
            . '<div class="hdv-fuentes-tit">Fuentes oficiales · compruébalo tú</div>'
            . '<p class="hdv-fuentes-sub">Lo que dice este artículo lo puedes verificar en las instituciones que lo regulan.</p>'
            . '<ul>' . $items . '</ul>'
            . '<p class="hdv-fuentes-pie">Ligas revisadas el ' . e($fecha) . '. Este artículo es informativo: tu caso concreto lo confirma un notario o abogado.</p>'
            . '</aside>';
    }

    /** Dominios del catálogo (el revisor avisa de ligas externas fuera de esta lista). */
    public static function dominios(): array
    {
        return collect(self::CATALOGO)->map(fn ($f) => parse_url($f[1], PHP_URL_HOST))->filter()->unique()->values()->all();
    }

    /** Las siglas (SAT, SRE, INPC…) se buscan respetando mayúsculas para no ligar palabras comunes. */
    private static function esSigla(string $p): bool
    {
        return (bool) preg_match('/^[A-Z]{2,}$/', $p);
    }
}
