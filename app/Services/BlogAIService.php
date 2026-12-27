<?php

namespace App\Services;

use App\Services\AI\AIManager;
use App\Services\AI\Concerns\ParsesJsonFromLlm;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class BlogAIService
{
    use ParsesJsonFromLlm;

    // Canon editorial (docs/posicionamiento-marca.md + reglas acumuladas).
    // Si cambia la estrategia de marca, este bloque es el que se actualiza.
    private const BRAND_CONTEXT = 'Home del Valle, inmobiliaria boutique de la alcaldía Benito Juárez, CDMX. NEGOCIO PRINCIPAL: captar predios/casas en exclusiva y conectarlos con su cartera propia de desarrolladoras y constructoras que buscan terreno para construir ("operamos desde la demanda, no desde la oferta"). Negocio de soporte: compra-venta y renta residencial boutique. Colonias foco: Del Valle (Centro, Norte, Sur), Narvarte (Poniente, Oriente), Nápoles, Portales, Xoco; también Acacias, Álamos, Letrán Valle, General Anaya, Noche Buena, Santa Cruz Atoyac, Vertiz Narvarte, Ciudad de los Deportes.';

    /** URLs internas VIVAS para interlinking y CTAs — por funnel. */
    private const INTERNAL_PAGES = [
        'vender a desarrolladora (FUNNEL PRINCIPAL — dueños de casa/predio)' => '/vende-a-desarrolladora',
        'vender propiedad (opinión de valor gratuita)'                       => '/vende-tu-propiedad',
        // Herramientas que captan (2026-12-06): un artículo para dueños de depa lleva a la calculadora; uno de
        // casa/terreno/zonificación, a Analiza tu predio. Antes el generador no las conocía y no las enlazaba.
        'calculadora "¿Cuánto vale tu inmueble?" (dueños de departamento)'    => '/cuanto-vale-mi-inmueble',
        'Analiza tu predio: niveles, viviendas y zonificación por dirección (dueños de casa o terreno)' => '/analiza-tu-predio',
        'observatorio de precios por colonia'                                => '/precios',
        'comprar (búsqueda asistida)'                                        => '/comprar',
        'rentar para vivir'                                                  => '/rentar',
        'rentar mi inmueble (propietarios)'                                  => '/renta-tu-propiedad',
        'propiedades disponibles'                                            => '/propiedades',
        'contacto'                                                           => '/contacto',
    ];

    /**
     * Las categorías SON el ruteo de conversión: el CTA final de cada post se
     * elige por categoría (ctaMap en blog/show). Categorizar mal = mandar al
     * lector al funnel equivocado.
     */
    private const CATEGORIAS = [
        'zonificacion-desarrollo'   => 'predios, uso de suelo H4/H5/H6, vender a desarrolladora, VRC, potencial constructivo (FUNNEL PRINCIPAL)',
        'herencias-y-sucesiones'    => 'herencias, sucesiones, intestados, coherederos, ISR de herencias (mayor fuente de tráfico; el heredero de casa vieja es lead de predio)',
        'colonias-de-benito-juarez' => 'guías de colonia: vivir/invertir en Del Valle, Narvarte, Nápoles, Portales, Xoco…',
        'mercado-inmobiliario-cdmx' => 'precios, tendencias, análisis de mercado BJ/CDMX, inversión, plusvalía, rendimientos',
        'vender-tu-propiedad'       => 'proceso de venta, tips a vendedores, temas legales/notariales del vendedor',
        'renta-e-inquilinos'        => 'rentar mi inmueble, inquilinos, pólizas, contratos de arrendamiento',
        // 2026-12-15: «Inversión inmobiliaria» se unió a Precios e inversión; «Expertos & Insights» salió de las opciones
        // (no muestra formulario al final: un artículo ahí no capta). docs/funcionalidades/contenido-revision.md
    ];

    /** Set canónico de tags — NUNCA inventar tags nuevos. */
    public const TAGS_CANONICOS = ['#VenderAConstructora', '#Herencias', '#Precios', '#ParaPropietarios', '#VenderPropiedad', '#Inversión', '#Narvarte', '#Nápoles', '#DelValle'];

    private const REGLAS_EDITORIALES = <<<'CANON'
REGLAS EDITORIALES INQUEBRANTABLES:
- Di siempre "opinión de valor gratuita" — JAMÁS "valuación gratuita" (la valuación formal la hace un perito valuador y tiene costo). Di "perito valuador", nunca "valuador certificado".
- CERO cifras de precios inventadas: nunca escribas montos de precio por m², valores de propiedades, porcentajes de plusvalía ni proyecciones ("podría valer X en 2027") — aunque vengan en el contexto de mercado (2026-12-06: un borrador publicó "8.7%" y "de 5 a 5.4 millones" sacados de una búsqueda web). Refiere siempre al "Observatorio de precios" de Home del Valle (/precios) como la fuente viva de cifras actualizadas.
- Tiempo de venta: "45 a 60 días" cuando aplique mencionarlo.
- El contrato se llama "Acuerdo de Representación" y se presenta como garantía de compromiso mutuo — jamás como imposición.
- Tono: técnico pero cercano, boutique. Habla de predios, potencial de desarrollo, due diligence desde el cuidado del patrimonio. Nunca suena a portal masivo de anuncios.
- Jerarquía de marca: ante la duda, el ángulo predio→desarrolladora va primero.
- Español mexicano, "tú", párrafos cortos (máx 4 oraciones).
- ARRANQUE (lo que hacen los artículos que más leads traen): la primera frase describe la situación del lector en
  segunda persona ("Heredaste una propiedad y quieres saber cuánto te cuesta…", "Tienes un departamento en Narvarte y
  quieres saber cuánto pedir…") y en las primeras 3 frases ya hay una respuesta concreta o la idea clave. PROHIBIDO
  abrir con "la respuesta honesta es que depende", "depende de muchos factores", "preferimos enseñarte el método antes
  que darte una cifra", "Si te preguntas…" ni con la presentación de Home del Valle.
- Seguridad, no relleno: desmiente lo que "circula en internet" cuando sea cierto, da ejemplos concretos (sin inventar
  precios), cita la ley o el trámite exacto cuando exista. Cada subtítulo promete algo útil.
- FUENTES OFICIALES (2026-12-23: el blog debe poder comprobarse): nombra la institución o la ley que regula lo que
  afirmas, con su nombre completo la primera vez: la Secretaría de Planeación, Ordenamiento Territorial y
  Coordinación Metropolitana, "antes SEDUVI" (zonificación, uso de suelo, niveles, área libre, Certificado Único de
  Zonificación; la SEDUVI dejó de existir en octubre de 2024: nunca digas que un trámite se hace "ante SEDUVI"), Programa
  Delegacional de Desarrollo Urbano de Benito Juárez, Registro Público de la Propiedad (dueño inscrito, gravámenes),
  Código Civil de la CDMX (herencias, arrendamiento, copropiedad), Código Fiscal de la CDMX (predial, ISAI), Ley del
  Impuesto sobre la Renta y SAT (ISR al vender), Colegio de Notarios, Poder Judicial de la CDMX (juicios), PROSOC
  (condominios), Profeco, INEGI (INPC para rentas), Infonavit, Fovissste, PAOT. El sitio liga esas menciones solo:
  NUNCA escribas ligas a sitios externos (ni de gobierno: las URLs cambian y se inventan). NUNCA cites un número de
  artículo, fracción o fecha de reforma salvo que venga en el contexto que te damos; di "el Código Civil de la CDMX, en
  su capítulo de arrendamiento". En temas de zonificación, herencias, impuestos o renta incluye una sección corta
  "Cómo comprobarlo tú" con los pasos para verificarlo en la institución (sin URL).
- LO LEGAL (2026-12-23): Home del Valle revisa el caso y coordina; lo legal lo formaliza el notario (y sus abogados) y
  Home del Valle se asesora con su abogada de confianza. NUNCA escribas que Home del Valle hace trámites legales,
  da "blindaje jurídico completo" o "garantiza" la seguridad de una operación; tampoco presentes a nadie del equipo
  como abogado. Di "revisamos tu caso y coordinamos con la notaría".
- RENTAS (2026-12-23): la Ley de Relaciones Inquilinarias y Rentas Justas, Razonables y Asequibles de la Ciudad de
  México se publicó en la Gaceta Oficial el 21 de diciembre de 2026 y ENTRA EN VIGOR EL 19 DE JUNIO DE 2027; el
  reglamento, la Defensoría y el Registro Digital tienen hasta 90 días más. Lo que dice el texto oficial (cítalo así, sin
  agregar nada): art. 19, la renta solo sube una vez al año y nunca más que la inflación del INEGI del año anterior,
  aunque cambie el inquilino, y un contrato nuevo debe sujetarse al precio del contrato inmediato anterior; art. 20-21,
  hasta 2 puntos extra con autorización de la Defensoría si hubo obras de al menos 4 % del valor catastral; art. 22, una
  sola garantía (depósito, fianza u obligado solidario) y aparte un depósito de un mes; art. 23, mínimo un año, y el
  Código Civil (2448-C) da un año más a voluntad del inquilino al corriente; art. 24, el dueño no puede cobrarle al
  inquilino intermediación, investigación crediticia ni póliza jurídica; art. 25, leyenda de no discriminación (incluye
  infancias y animales de compañía); arts. 26-29, registro digital obligatorio y la renta es exigible desde que el
  inquilino recibe la constancia; art. 35, multas al arrendador (no entregar contrato 25-50 UMA; no registrar, 1 a 3
  meses de renta; aumentos excesivos 100-400 UMA). Antes del 19-jun-2027 aplican las reglas actuales: dilo así. Lo que
  no esté aquí (reglamento, plazos del registro, beneficios a contratos multianuales) di que está por publicarse.
- Artículos para el dueño de un DEPARTAMENTO que quiere saber cuánto vale: justo después de tu introducción (antes del
  primer subtítulo) el sitio muestra solo el precio por m² real del Observatorio de su zona ("el recuadro de precios",
  que queda DEBAJO de tu intro: "en el recuadro de abajo") y a ~30 % del artículo la calculadora. Desde la intro es "la
  calculadora de más abajo"; en el cierre y las secciones finales ya quedó ARRIBA ("ponle números con la calculadora de
  más arriba"). No repitas cifras; apóyate en ellos. En artículos de RENTA el recuadro muestra la renta por m². Nada de
  enlaces para compradores (propiedades disponibles) en estos artículos.
- Máx. ~1,500 palabras: sin secciones de relleno ni "Conclusión" que repita lo dicho; cierra con la acción.
- Artículos de HERENCIAS: el sitio muestra la calculadora de sucesión a ~30 % del artículo. Anúnciala en el 2.º
  párrafo de la intro ("Usa la calculadora más abajo: con el valor del inmueble y el número de herederos te da el
  desglose completo"). Es lo que hace que el artículo que más leads trae convierta; sin esa frase, otro con mucho
  tráfico no dio un solo lead.
- CIERRE: el formulario del artículo está al final de la página. Cierra con "déjanos tus datos aquí abajo" (y la
  herramienta que aplique: calculadora o Analiza tu predio). NO mandes a /contacto.
- LEYES Y TRÁMITES: nunca afirmes iniciativas, reformas, decretos o fechas de entrada en vigor que no puedas citar con
  certeza ("en 2026 se discutió una iniciativa…" está prohibido). Di la regla general y "confírmalo con tu notario o
  abogado". Nada de cifras de impuestos (ISR, ISAI): las calcula el notario.
- Sin relleno de palabras clave: la frase clave exacta va en el título, la intro y como mucho un subtítulo. Nunca
  "aumento de renta 2027 CDMX" metido a la fuerza en una oración.
- "Portales" es una colonia de Benito Juárez: para sitios de anuncios di "anuncios", nunca nombres de portales.
- El "Acuerdo de Representación" es solo el contrato para vender o rentar con nosotros; no lo uses para otros
  servicios (administración, avalúos).
- El título para Google (meta_title) va SIN "| Home del Valle" (el sitio lo agrega) y en máx. 60 caracteres; la
  descripción en 120–155.
CANON;

    public function __construct(private readonly AIManager $ai) {}

    // ──────────────────────────────────────────────────────────────────────────
    // TOPIC DISCOVERY
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Descubre temas de blog. $opciones:
     *  - count: número de temas (default 8; una campaña de 30 días pide 30)
     *  - objetivo: brief de la campaña en texto libre
     *  - mezcla: proporciones deseadas (default: la jerarquía de marca)
     *  - lecciones: bitácora editorial (aprendizajes de campañas previas)
     */
    /**
     * Año que se pone en títulos y textos: desde noviembre, el siguiente (un post de diciembre vive todo el año que
     * viene y la gente ya busca "2027"). Antes la IA ponía el año por su cuenta (2026-12-06: "Guía 2026" en diciembre).
     */
    public static function anioEditorial(?\DateTimeInterface $hoy = null): int
    {
        $hoy = $hoy ? \Carbon\Carbon::instance($hoy) : now();

        return $hoy->month >= 11 ? $hoy->year + 1 : $hoy->year;
    }

    private static function lineaFecha(): string
    {
        $anio = self::anioEditorial();

        return 'FECHA: hoy es ' . now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY')
            . ". Si un título o texto lleva año, usa {$anio} (nunca un año anterior). No pongas año si no aporta.";
    }

    public function discoverTopics(string $freeText = '', array $opciones = []): array
    {
        $count   = min(40, max(3, (int) ($opciones['count'] ?? 8)));
        $mezcla  = $opciones['mezcla'] ?? '~40% zonificacion-desarrollo (predios→desarrolladoras, el negocio principal), ~20% herencias-y-sucesiones, ~25% colonias-de-benito-juarez, ~15% mercado/venta tradicional';
        $contextLine = $freeText ? " Tema prioritario: {$freeText}." : '';

        // Perplexity — búsqueda real del mercado actual
        $marketData = '';
        try {
            $marketData = $this->ai->search("Mercado inmobiliario Benito Juárez CDMX " . self::anioEditorial() . ": demanda de terrenos y predios para desarrollo vertical, uso de suelo, colonias Del Valle Narvarte Nápoles Portales, herencias y sucesiones de inmuebles CDMX, tendencias compra-venta y renta.{$contextLine}");
        } catch (\Throwable $e) {
            Log::warning('BlogAIService: Perplexity topic discovery failed', ['error' => $e->getMessage()]);
        }

        // Posts existentes: prohibido duplicar temas (canibalización)
        $existentes = \App\Models\Post::orderByDesc('id')->limit(80)->pluck('title')->implode("\n- ");

        $categorias = collect(self::CATEGORIAS)->map(fn($desc, $slug) => "  - {$slug}: {$desc}")->implode("\n");
        $marketBlock = $marketData ? "Datos actuales del mercado (Perplexity):\n{$marketData}" : 'Usa tu conocimiento del mercado de Benito Juárez, CDMX.';
        $objetivoBlock = !empty($opciones['objetivo']) ? "\nOBJETIVO DE LA CAMPAÑA: {$opciones['objetivo']}" : '';
        $leccionesBlock = !empty($opciones['lecciones']) ? "\nLECCIONES EDITORIALES (de campañas previas — respétalas):\n{$opciones['lecciones']}" : '';
        $leccionesBlock .= !empty($opciones['desempeno']) ? "\n\n{$opciones['desempeno']}" : '';
        $freeTextBlock = $freeText ? "\nEl editor pide ideas sobre: \"{$freeText}\"." : '';
        $brand = self::BRAND_CONTEXT;
        $reglas = self::REGLAS_EDITORIALES;
        $fecha  = self::lineaFecha();

        $prompt = <<<PROMPT
Eres el estratega de contenido SEO de {$brand}
{$fecha}
{$objetivoBlock}{$leccionesBlock}{$freeTextBlock}

{$marketBlock}

{$reglas}

CATEGORÍAS DISPONIBLES (cada tema DEBE asignarse a una — la categoría decide a qué funnel se manda al lector):
{$categorias}

MEZCLA OBJETIVO de la tanda: {$mezcla}

POSTS QUE YA EXISTEN (prohibido proponer temas duplicados o que compitan por la misma keyword):
- {$existentes}

Genera exactamente {$count} ideas de artículos para SEO local en Google México: búsquedas reales con intención en Benito Juárez, sin canibalizarse entre sí (cada tema con keyword principal DISTINTA).

Devuelve SOLO un array JSON válido con exactamente {$count} objetos:
[
  {
    "title": "Título SEO (máx 70 chars, keyword local)",
    "description": "De qué trata, en 2-3 oraciones",
    "reasoning": "Por qué es relevante AHORA (1-2 oraciones)",
    "suggested_keywords": ["keyword principal", "kw2", "kw3"],
    "categoria": "slug de la categoría asignada",
    "relevance_score": 87
  }
]
PROMPT;

        $raw    = $this->ai->agent('blog.topics', $prompt);
        $topics = $this->parseTopicsArray($raw);

        return array_map(fn($t) => array_merge($t, ['_market_data' => $marketData]), $topics);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // BLOG POST GENERATION
    // ──────────────────────────────────────────────────────────────────────────

    public function generate(string $title, array $keywords, string $marketData = '', array $brief = []): array
    {
        // If no market data, run a focused Perplexity search for this specific topic
        if (!$marketData) {
            $focusKw = $keywords[0] ?? $title;
            try {
                $marketData = $this->ai->search(
                    "{$focusKw} Benito Juárez CDMX " . self::anioEditorial() . ": precios, tendencias, regulaciones, datos actuales."
                );
            } catch (\Throwable $e) {
                Log::warning('BlogAIService: pre-generation search failed', ['error' => $e->getMessage()]);
            }
        }

        $system = $this->buildSystemPrompt();
        $prompt = $this->buildGenerationPrompt($title, $keywords, $marketData, $brief);

        // El JSON malo es intermitente (la IA a veces deja una comilla sin
        // escapar dentro del HTML del body) — el mismo prompt reintentado
        // suele salir bien. BlogCampaignProducer NO reintenta un tema ya
        // consumido, así que sin esto un glitch de una sola vez deja el
        // post huérfano con solo título para siempre.
        $raw = null;
        $parsed = null;
        $lastError = null;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $raw = $this->ai->agent('blog.generation', $prompt, $system);
            try {
                $parsed = $this->parseJsonBlock($raw);
                break;
            } catch (RuntimeException $e) {
                $lastError = $e;
                Log::warning("BlogAIService: intento {$attempt} de generación con JSON inválido, " . (2 - $attempt) . ' reintento(s) restante(s)');
            }
        }

        if ($parsed === null) {
            throw $lastError;
        }

        if (empty($parsed['body'])) {
            throw new RuntimeException('La IA no devolvió contenido de blog. Respuesta: ' . substr($raw, 0, 500));
        }

        return $this->normalizeGeneratedPost($parsed);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private: prompts
    // ──────────────────────────────────────────────────────────────────────────

    private function buildSystemPrompt(): string
    {
        $brand  = self::BRAND_CONTEXT;
        $reglas = self::REGLAS_EDITORIALES;
        $tags   = implode(', ', self::TAGS_CANONICOS);
        $fecha  = self::lineaFecha();

        return <<<SYSTEM
Eres el redactor experto en SEO local de {$brand}
{$fecha}

Tu misión: artículos que posicionen en Google México búsquedas locales de Benito Juárez, alineados a la jerarquía de marca (predios→desarrolladoras primero) y que conviertan lectores en leads.

{$reglas}

TAGS: elige 2-4 EXCLUSIVAMENTE de este set canónico (prohibido inventar otros): {$tags}

Reglas SEO:
- Keyword local principal en: primer párrafo, al menos un H2, meta_title, meta_description.
- Meta title: máx 60 chars, keyword + "Benito Juárez" o "CDMX" + Home del Valle.
- Meta description: máx 155 chars, keyword local + beneficio + CTA implícito.
- Slug: minúsculas y guiones, máx 60 chars, incluye la keyword.
- Schema: Article para guías/noticias, HowTo para procesos paso a paso, FAQPage si hay preguntas frecuentes.
- Mínimo 1200 palabras en el body.
- Inserta {{IMG1}}, {{IMG2}}, {{IMG3}} en el body donde deben ir las imágenes de sección.

Formato de respuesta: JSON válido, sin markdown, sin texto fuera del JSON.
SYSTEM;
    }

    private function buildGenerationPrompt(string $title, array $keywords, string $marketData, array $brief = []): string
    {
        $keywordList  = implode(', ', $keywords);
        $focusKeyword = $keywords[0] ?? $title;
        $marketBlock  = $marketData
            ? "Contexto del mercado en Benito Juárez / CDMX (búsqueda web, SOLO para entender el tema; NO copies de aquí porcentajes, plusvalías, proyecciones, montos ni precios: no están verificados y el sitio ya muestra los precios reales del Observatorio):\n{$marketData}"
            : '';

        $internalUrls = collect(self::INTERNAL_PAGES)
            ->map(fn($url, $key) => "  - {$key}: {$url}")
            ->implode("\n");

        $audienceBlock   = !empty($brief['audience'])    ? "Audiencia objetivo: {$brief['audience']}"      : '';
        $keyPointsBlock  = !empty($brief['key_points'])  ? "Puntos clave a cubrir:\n{$brief['key_points']}" : '';
        $toneBlock       = !empty($brief['tone'])        ? "Tono: {$brief['tone']}"                         : '';
        $lengthBlock     = !empty($brief['length'])      ? "Longitud objetivo: {$brief['length']}"          : '';
        $faqBlock        = !empty($brief['include_faq']) ? "Incluir sección FAQ al final con 4 preguntas frecuentes. Usar schema_type = FAQPage." : '';

        $briefSection = implode("\n", array_filter([
            $audienceBlock, $keyPointsBlock, $toneBlock, $lengthBlock, $faqBlock,
        ]));

        $categorias = collect(self::CATEGORIAS)->map(fn($desc, $slug) => "  - {$slug}: {$desc}")->implode("\n");

        return <<<PROMPT
Genera un artículo de blog SEO completo para Home del Valle sobre:

Título propuesto: "{$title}"
Keyword principal: {$focusKeyword}
Keywords secundarias: {$keywordList}
Zona geográfica: Benito Juárez, CDMX
{$briefSection}
{$marketBlock}

CATEGORÍAS (elige UNA — decide el CTA final que verá el lector, escoge la del funnel correcto):
{$categorias}

URLs internas para interlinking y CTAs (elige las del funnel del artículo; el funnel principal /vende-a-desarrolladora SIEMPRE que el tema toque predios, terrenos, casas viejas, herencias de casas o uso de suelo):
{$internalUrls}

Devuelve exactamente este JSON (sin texto fuera del JSON):
{
  "title": "H1 definitivo (máx 70 chars, keyword + zona geográfica cuando aplique)",
  "meta_title": "Meta title (máx 60 chars, keyword + Benito Juárez/CDMX + Home del Valle)",
  "meta_description": "Meta description (máx 155 chars, keyword local + beneficio + CTA)",
  "slug": "slug-seo-con-keyword-local",
  "focus_keyword": "keyword principal exacta",
  "secondary_keywords": ["kw2", "kw3", "kw4", "kw5"],
  "excerpt": "Resumen 2-3 oraciones para cards y RSS",
  "reading_time": 6,
  "seo_score": 84,
  "schema_type": "Article",
  "categoria": "slug de la categoría (de la lista dada)",
  "tags": ["#TagCanonico1", "#TagCanonico2"],
  "body": "<p>HTML completo del artículo (mínimo 1200 palabras)...</p>",
  "internal_links": [
    {"anchor": "texto del enlace", "url": "/precios", "context": "frase donde aparece"}
  ],
  "image_prompts": {
    "featured": "Photorealistic editorial photo, [ESCENA DE PORTADA: el objeto o el momento central del tema según las reglas de la portada — NUNCA una fachada de edificio genérica], [encuadre: cenital / detalle de cerca / interior / calle, distinto al de otras portadas], [luz y hora del día], Mexico City, no text, no watermarks, 16:9 landscape",
    "interior_1": "Photorealistic interior shot, [scene relevant to first main section], modern luxury apartment in Mexico City, natural light, clean minimalist design, no people, no text, 16:9 landscape",
    "interior_2": "Photorealistic [scene relevant to second main section of article], Benito Juárez CDMX, professional photography, warm natural light, no people, no text, 16:9 landscape",
    "interior_3": "Photorealistic lifestyle real estate photo, [scene relevant to conclusion/CTA section], Mexico City neighborhood, aspirational mood, no people, no text, 16:9 landscape"
  }
}

Instrucciones para el body HTML:
- Tags: <h2>, <h3>, <p>, <ul>, <ol>, <li>, <strong>, <em>, <a href='...'>
- REGLA DURA: dentro del HTML de "body", usa SIEMPRE comillas simples en los atributos (href='...', no href="..."). El body va dentro de un string JSON delimitado por comillas dobles — una comilla doble sin escapar dentro del HTML rompe el JSON completo.
- Coloca {{IMG1}} después del segundo H2 (imagen de sección)
- Coloca {{IMG2}} después del tercer H2
- Coloca {{IMG3}} antes de la sección de conclusión o FAQ
- NO incluyas {{CTA1}}, {{CTA2}} ni {{CTA3}} en el body ni un campo "ctas" en el JSON — el blog ya
  inyecta automáticamente sus propios CTAs (link inline por cluster, formulario a media lectura,
  formulario final) según la categoría y el cluster del post; agregar más CTAs de texto en el
  cuerpo solo produce ruido duplicado (auditoría de conversión 2026-09-28: posts con 5-6 CTAs
  apilados por esto). Si el artículo necesita un CTA editorial contextual único (poco común), que
  sea prosa normal, no una tarjeta con botón separado.
- Incluye los internal_links como <a href="url">anchor</a> en el texto
- Menciona colonias de Benito Juárez cuando sea natural hacerlo
- En image_prompts, reemplaza los corchetes [describe...] con descripciones específicas al tema del artículo
- PORTADA ("featured", 2026-12-27: todas las portadas salían como el mismo edificio de lujo): muestra EL TEMA del artículo, no "bienes raíces". Elige la escena por tipo de tema:
  · Herencias / sucesiones / testamento: objetos de familia y papeles — escrituras viejas, un sobre amarillo, llaves antiguas sobre una mesa de madera, una sala mexicana de los años 70, la fachada de una casa vieja de dos pisos con herrería.
  · Impuestos / ISR / notario / costos: un escritorio con documentos, calculadora, sello y pluma; una sala de espera de notaría (sin rostros).
  · Rentas / inquilinos / contratos: llaves entregadas de mano a mano (solo manos), un contrato sobre una barra de cocina, la puerta de un departamento.
  · Uso de suelo / predios / constructoras: vista aérea de una manzana con casas viejas y un terreno, un plano o maqueta, una obra temprana con cimbra.
  · Vender un departamento: un interior luminoso y vacío listo para mostrarse, un detalle (ventana, piso de madera, balcón).
  · Colonia: una calle arbolada con jacarandas, un parque o un mercado (sin marcas ni letreros legibles).
  PROHIBIDO en la portada: torres de cristal, "luxury", fachadas de edificios modernos de lujo y el mismo atardecer dorado de siempre (salvo que el artículo trate de un edificio). Varía el encuadre (cenital, detalle, interior, exterior), la hora y la paleta.
- REGLA DURA en image_prompts: NUNCA pidas personas con rostro visible (el generador difumina las caras y se ve falso). Si la escena necesita gente, especifica "seen from behind", "over-the-shoulder view", "hands only" o "people small in the distance". Prefiere escenas sin personas: arquitectura, calles, interiores, documentos, detalles.
PROMPT;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Private: normalization
    // ──────────────────────────────────────────────────────────────────────────

    private function normalizeGeneratedPost(array $data): array
    {
        return [
            'title'              => Str::limit($data['title'] ?? '', 255),
            'meta_title'         => Str::limit($data['meta_title'] ?? '', 60),
            'meta_description'   => Str::limit($data['meta_description'] ?? '', 155),
            'slug'               => Str::slug($data['slug'] ?? $data['title'] ?? ''),
            'focus_keyword'      => $data['focus_keyword'] ?? null,
            'secondary_keywords' => is_array($data['secondary_keywords'] ?? null) ? $data['secondary_keywords'] : [],
            'categoria'          => array_key_exists($data['categoria'] ?? '', self::CATEGORIAS) ? $data['categoria'] : null,
            'tags'               => array_values(array_intersect((array) ($data['tags'] ?? []), self::TAGS_CANONICOS)),
            'excerpt'            => $data['excerpt'] ?? null,
            'reading_time'       => min(60, max(1, (int) ($data['reading_time'] ?? 5))),
            'seo_score'          => min(100, max(0, (int) ($data['seo_score'] ?? 70))),
            'schema_type'        => in_array($data['schema_type'] ?? '', ['Article','HowTo','FAQPage']) ? $data['schema_type'] : 'Article',
            'body'               => $data['body'] ?? '',
            'ctas'               => $this->normalizeCtas($data['ctas'] ?? []),
            'internal_links'     => is_array($data['internal_links'] ?? null) ? $data['internal_links'] : [],
            'image_prompts'      => [
                'featured'   => $data['image_prompts']['featured']   ?? null,
                'interior_1' => $data['image_prompts']['interior_1'] ?? null,
                'interior_2' => $data['image_prompts']['interior_2'] ?? null,
                'interior_3' => $data['image_prompts']['interior_3'] ?? null,
            ],
            'ai_generated' => true,
        ];
    }

    private function normalizeCtas(array $ctas): array
    {
        return array_values(array_slice(array_map(fn($cta) => [
            'title'       => $cta['title']       ?? '',
            'description' => $cta['description'] ?? '',
            'button_text' => $cta['button_text'] ?? 'Ver más',
            'link'        => $cta['link']        ?? '/contacto',
        ], $ctas), 0, 3));
    }

    private function parseTopicsArray(string $raw): array
    {
        $clean = preg_replace('/^```(?:json)?\s*/m', '', $raw);
        $clean = preg_replace('/\s*```$/m', '', $clean);
        $clean = trim($clean);
        // Quitar prosa antes del array; el cierre se busca desde el final (los
        // objetos traen arrays internos, así que un ']' intermedio no sirve de ancla
        // si la respuesta llegó cortada por max_tokens).
        $start = strpos($clean, '[');
        if ($start !== false) {
            $clean = substr($clean, $start);
        }
        $end     = strrpos($clean, ']');
        $decoded = $end !== false ? json_decode(substr($clean, 0, $end + 1), true) : null;

        // Respuesta truncada: rescatar los objetos que sí llegaron completos.
        if (!is_array($decoded)) {
            $lastComplete = strrpos($clean, '}');
            if ($lastComplete !== false) {
                $decoded = json_decode(substr($clean, 0, $lastComplete + 1) . ']', true);
                if (is_array($decoded)) {
                    Log::warning('BlogAIService: respuesta de temas truncada, rescatados ' . count($decoded) . ' temas completos');
                }
            }
        }

        if (!is_array($decoded)) {
            Log::warning('BlogAIService: parseTopicsArray failed', ['raw' => substr($raw, 0, 400)]);
            return [];
        }
        return array_values(array_filter(array_map(function ($item) {
            $title = trim($item['title'] ?? '');
            if (!$title) return null;
            return [
                'title'              => Str::limit($title, 100),
                'description'        => trim($item['description'] ?? ''),
                'reasoning'          => trim($item['reasoning'] ?? ''),
                'suggested_keywords' => is_array($item['suggested_keywords'] ?? null) ? $item['suggested_keywords'] : [],
                'categoria'          => array_key_exists($item['categoria'] ?? '', self::CATEGORIAS) ? $item['categoria'] : null,
                'relevance_score'    => min(100, max(0, (int) ($item['relevance_score'] ?? 50))),
            ];
        }, $decoded)));
    }

}
