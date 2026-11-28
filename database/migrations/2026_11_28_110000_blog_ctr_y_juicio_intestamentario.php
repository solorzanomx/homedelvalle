<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ronda de CTR 2026-11-28 (Search Console, 3 meses al 28-nov). Dos cosas:
 *
 * 1) Title/meta de 4 artículos con miles de impresiones y <1.5% de clics. Esta vez se escriben con
 *    las CONSULTAS REALES de cada página (la ronda del 30-sep no las tenía y el CTR no se movió):
 *    - hermano-no-quiere-vender…  5,790 imp · 1.1% → la gente pregunta "¿se puede vender sin la firma de un heredero?"
 *    - usufructo-vitalicio…       5,130 imp · 0.5% → "cancelación de usufructo por fallecimiento", "¿se hereda?"
 *    - vender-…-sin-escrituras…   3,150 imp · 0.6% → "¿se puede vender una casa (heredada) sin escrituras?"
 *    - uso-de-suelo-h4…           2,519 imp · 1.5% → "uso de suelo h4", "qué significa h4" (pos. 2.6, 1 clic en 232)
 *    Cada respuesta del title/meta ya está en el cuerpo del post (verificado leyendo el post publicado).
 *
 * 2) cuanto-cuesta-sucesion-cdmx-2026: ~2,900 impresiones de "cuánto cuesta un juicio intestamentario" en
 *    posición ~4 y el post no daba una cifra para ese caso. Se inserta una sección con las cifras de la
 *    calculadora (SuccessionCalculatorConfig, escenario sin testamento, validadas por Alejandro con su
 *    notario) + una pregunta en faq_schema. Inserción quirúrgica antes del H2 "Tres decisiones…": si el
 *    ancla ya no existe, no se inserta (mejor nada que en el lugar equivocado).
 *
 * Solo SERP + una sección nueva: no toca H1, slug ni el texto existente. No-op donde el post no existe
 * (local no tiene el catálogo real).
 */
return new class extends Migration
{
    private const SLUG_SUCESION = 'cuanto-cuesta-sucesion-cdmx-2026';

    private const ANCLA = '<h2>Tres decisiones que abaratan (o encarecen) todo</h2>';

    private const MARCA = 'id="costo-juicio-intestamentario"';

    /** slug => [meta_title anterior, meta_description anterior] (respaldo para down()). */
    private const OLD = [
        'hermano-no-quiere-vender-propiedad-heredada-opciones-legales-cdmx' => [
            'Mi Hermano No Quiere Vender la Propiedad Heredada: Qué Hacer (CDMX)',
            '¿Un coheredero bloquea la venta? Opciones legales reales en CDMX 2026: negociación, compra de su parte y partición judicial — con costos y tiempos de cada camino.',
        ],
        'usufructo-vitalicio-que-pasa-al-morir-benito-juarez' => [
            'Usufructo vitalicio: qué pasa con la casa al morir (CDMX)',
            '¿Qué pasa con el usufructo vitalicio cuando fallece el usufructuario en Benito Juárez, CDMX? Proceso legal, trámites y cómo maximizar tu patrimonio.',
        ],
        'vender-propiedad-heredada-sin-escrituras-benito-juarez' => [
            '¿Vender una casa heredada sin escrituras? Sí se puede: pasos',
            '¿Heredaste una casa en Benito Juárez y quieres venderla? Aprende qué pasos legales necesitas antes de escriturar y cómo maximizar su valor. Guía 2026.',
        ],
        'uso-de-suelo-h4-benito-juarez' => [
            'Uso de suelo H4 en Benito Juárez: cuántos pisos y cuánto vale',
            'Descubre qué permite construir la zonificación H4 en Benito Juárez: 4 niveles, densidad media y usos mixtos. Conoce el potencial de tu predio hoy.',
        ],
        self::SLUG_SUCESION => [
            '¿Cuánto cuesta una sucesión en CDMX 2026? Tabla de costos',
            'Tabla de costos de una sucesión en CDMX 2026: notaría vs juicio intestamentario, de qué depende el precio y las 3 decisiones que lo abaratan.',
        ],
    ];

    /** slug => [meta_title nuevo, meta_description nueva]. El sufijo "| Home del Valle" lo agrega la vista. */
    private const NEW = [
        'hermano-no-quiere-vender-propiedad-heredada-opciones-legales-cdmx' => [
            '¿Se puede vender si un heredero no quiere firmar? (CDMX)',
            'Sin su firma ningún notario escritura la venta, pero hay salida: comprarle su parte, el derecho del tanto o la partición judicial. Tiempos y costos en CDMX.',
        ],
        'usufructo-vitalicio-que-pasa-al-morir-benito-juarez' => [
            'Usufructo vitalicio al fallecer: ¿se hereda? Cómo cancelarlo',
            'El usufructo vitalicio no se hereda: se extingue con la muerte del usufructuario. Cómo se cancela ante notario y en el Registro Público en CDMX, paso a paso.',
        ],
        'vender-propiedad-heredada-sin-escrituras-benito-juarez' => [
            '¿Se puede vender una casa heredada sin escrituras? (CDMX)',
            'No hasta que esté a tu nombre: sucesión, adjudicación e inscripción en el Registro Público. Los 4 pasos y cuánto tarda (7 a 10 meses hasta cobrar la venta).',
        ],
        'uso-de-suelo-h4-benito-juarez' => [
            'Uso de suelo H4: qué significa y cuántos deptos puedes hacer',
            'H4 = hasta 4 niveles y 20% de área libre; con densidad M, una vivienda por cada 50 m² de terreno. Ejemplos en Benito Juárez y por qué le interesa a una desarrolladora.',
        ],
        self::SLUG_SUCESION => [
            '¿Cuánto cuesta una sucesión en CDMX 2026? Tabla de costos',
            'Costos de una sucesión en CDMX 2026 con y sin testamento: cuánto cuesta un juicio intestamentario (ejemplo con una casa de $8 M), tiempos y cómo abaratarlo.',
        ],
    ];

    private const FAQ = [
        'q' => '¿Cuánto cuesta un juicio intestamentario en CDMX?',
        'a' => 'Como referencia 2026, el trámite (notaría o abogado si va a juzgado) cuesta del 6% al 9% del valor del inmueble, más ISAI (0% a 2%), registro, avalúo, edictos y gestoría. Para una casa de $8 millones con 3 herederos y escrituras en orden: entre $495,000 y $911,000.',
    ];

    private function seccion(): string
    {
        return <<<'HTML'
<h2 id="costo-juicio-intestamentario">¿Cuánto cuesta un juicio intestamentario en CDMX?</h2>
<p>Es la pregunta que más nos hacen. Sin testamento, esto es lo que se paga, con cifras de referencia 2026 confirmadas con notarías con las que trabajamos:</p>
<table>
<thead><tr><th>Concepto</th><th>Cuánto cuesta</th></tr></thead>
<tbody>
<tr><td>Trámite: notaría, o abogado si va a juzgado</td><td>6% a 9% del valor del inmueble</td></tr>
<tr><td>ISAI (impuesto de adquisición)</td><td>0% a 2% del valor (los herederos directos suelen tener reducción)</td></tr>
<tr><td>Registro Público de la Propiedad</td><td>$3,000 a $8,000</td></tr>
<tr><td>Avalúo</td><td>$3,000 a $6,000</td></tr>
<tr><td>Edictos, gestoría y copias certificadas</td><td>$4,000 a $12,000</td></tr>
<tr><td>Cada heredero adicional</td><td>$2,500</td></tr>
<tr><td>Si el inmueble no estaba escriturado a nombre de quien falleció</td><td>$8,000 a $25,000 más</td></tr>
</tbody>
</table>
<p><strong>Ejemplo:</strong> una casa de $8 millones en Benito Juárez, tres hijos como herederos y escrituras en orden. El total queda <strong>entre $495,000 y $911,000</strong>.</p>
<ul>
<li><strong>Si todos están de acuerdo y son mayores de edad</strong>, buena parte se hace ante notario: de 6 a 12 meses, y el costo tiende a la parte baja del rango.</li>
<li><strong>Si hay que ir a juzgado</strong> (menores de edad, desacuerdo o herederos que no aparecen): de 1 a 3 años, y los honorarios del abogado crecen con cada año que el juicio siga abierto.</li>
</ul>
<p>Es una referencia, no una cotización. Para tu caso, usa la calculadora de arriba con el valor de tu inmueble y el número de herederos, o revisa si te conviene la Jornada Notarial en nuestra guía de <a href="https://homedelvalle.mx/blog/propiedad-sin-testamento-cdmx-como-regularizar-vender-2026">propiedad sin testamento</a>.</p>
HTML;
    }

    /** faq_schema puede venir codificado una o dos veces (cast del modelo encima de un json_encode manual). */
    private function faq($raw): array
    {
        $v = $raw;
        for ($i = 0; $i < 2 && is_string($v); $i++) {
            $v = json_decode($v, true);
        }

        return is_array($v) ? $v : [];
    }

    public function up(): void
    {
        foreach (self::NEW as $slug => [$title, $desc]) {
            DB::table('posts')->where('slug', $slug)->update(['meta_title' => $title, 'meta_description' => $desc]);
        }

        $post = DB::table('posts')->where('slug', self::SLUG_SUCESION)->first();
        if (! $post) {
            return;
        }

        $body = (string) $post->body;
        if (! str_contains($body, self::MARCA) && substr_count($body, self::ANCLA) === 1) {
            $body = str_replace(self::ANCLA, $this->seccion() . "\n" . self::ANCLA, $body);
        }

        $faq = $this->faq($post->faq_schema);
        if (! collect($faq)->contains(fn ($f) => ($f['q'] ?? '') === self::FAQ['q'])) {
            $faq[] = self::FAQ;
        }

        DB::table('posts')->where('id', $post->id)->update([
            'body' => $body,
            'faq_schema' => json_encode($faq, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function down(): void
    {
        foreach (self::OLD as $slug => [$title, $desc]) {
            DB::table('posts')->where('slug', $slug)->update(['meta_title' => $title, 'meta_description' => $desc]);
        }

        $post = DB::table('posts')->where('slug', self::SLUG_SUCESION)->first();
        if (! $post) {
            return;
        }

        $faq = array_values(array_filter(
            $this->faq($post->faq_schema),
            fn ($f) => ($f['q'] ?? '') !== self::FAQ['q']
        ));

        DB::table('posts')->where('id', $post->id)->update([
            'body' => str_replace($this->seccion() . "\n", '', (string) $post->body),
            'faq_schema' => $faq ? json_encode($faq, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
};
