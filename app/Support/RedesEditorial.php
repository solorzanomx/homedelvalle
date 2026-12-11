<?php

namespace App\Support;

use App\Models\FacebookPost;
use App\Models\MarketZone;
use App\Models\MarketZoneSnapshot;
use App\Models\Notification;
use App\Models\Post;
use App\Models\Property;
use App\Models\User;
use App\Services\AI\AIManager;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

/**
 * Redes v3: plan del mes con aprobación + diseño editorial (2026-12-10, docs/funcionalidades/redes-plan-mensual.md).
 * Alejandro: «que se generen al mes para autorizar todo desde antes y desentenderme un mes… estético para Instagram,
 * que no se vea mecánico, orgánico, de buen gusto y que ataque a nuestro público».
 *
 * 1. planearMes(): un post por día (Alejandro eligió 1 al día) con la mezcla de la semana (SEMANA); cada día queda
 *    como «por preparar» (status review, slides null) en segundos.
 * 2. prepararPendientes() (social:preparar-plan, cada 5 min; no hay worker de colas): Claude escribe las láminas y el
 *    texto por red; se renderiza cada lámina (plantilla facebook/templates/editorial).
 * 3. Alejandro revisa el calendario y pulsa «Aprobar todo»: pasan a programados. NADA del plan sale sin aprobar.
 * Investigación (dic-2026): el carrusel es el formato con más interacción en Instagram y se vuelve a mostrar a quien
 * solo vio la portada; la señal más fuerte es que lo manden por mensaje (cierre «guárdalo / mándaselo»); en Facebook
 * los posts con liga casi no se muestran → la liga va en el PRIMER COMENTARIO (PublishToFacebookAction).
 */
class RedesEditorial
{
    public const FORMATOS = [
        'ed-carrusel' => 'Carrusel educativo',
        'ed-mito' => 'Mito / realidad',
        'ed-propiedad' => 'Propiedad en fotos',
        'ed-cerrado' => 'Vendido / rentado',
        'ed-dato' => 'Tu colonia en un dato',
        'ed-fecha' => 'Fecha importante',
    ];

    /** Pilar de aprendizaje de cada formato (RedesPiloto::aprendizaje agrupa por pilar y por template). */
    public const PILAR = ['ed-carrusel' => 'blog', 'ed-mito' => 'blog', 'ed-propiedad' => 'propiedad', 'ed-cerrado' => 'prueba_social', 'ed-dato' => 'dato', 'ed-fecha' => 'fecha'];

    /** La semana (día ISO → formato, hora). «libre» = el formato que mejor ha funcionado (o explorar). */
    public const SEMANA = [
        1 => ['ed-carrusel', 19], 2 => ['ed-propiedad', 19], 3 => ['ed-mito', 19], 4 => ['ed-carrusel', 19],
        5 => ['ed-dato', 19], 6 => ['ed-propiedad', 11], 7 => ['libre', 11],
    ];

    /** Si no hay material para un formato, el siguiente. */
    private const RESPALDO = [
        'ed-propiedad' => ['ed-cerrado', 'ed-carrusel'], 'ed-cerrado' => ['ed-carrusel'], 'ed-dato' => ['ed-mito', 'ed-carrusel'],
        'ed-mito' => ['ed-carrusel'], 'ed-carrusel' => ['ed-mito'],
    ];

    public static function mesActual(): string
    {
        return now()->format('Y-m');
    }

    // ───────────────────────── 1. Plan ─────────────────────────

    /** @return Collection<int, FacebookPost> los días creados (por preparar) */
    public function planearMes(string $mes): Collection
    {
        $m = Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfDay();

        return $this->planearRango($m->copy()->max(now()->addDay()->startOfDay()), $m->copy()->endOfMonth());
    }

    /** Los próximos 7 días (desde mañana), aunque crucen de mes. */
    public function planearSemana(): Collection
    {
        return $this->planearRango(now()->addDay()->startOfDay(), now()->addDays(7)->endOfDay());
    }

    /** @return Collection<int, FacebookPost> */
    public function planearRango(Carbon $desde, Carbon $hasta): Collection
    {
        $dia = $desde->copy()->startOfDay();
        $fin = $hasta->copy();
        $apr = RedesPiloto::aprendizaje();
        $usados = collect();
        $creados = collect();
        $admin = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->value('id');
        $canales = RedesPublicador::cuentaInstagram() ? ['facebook', 'instagram'] : ['facebook'];

        for (; $dia->lte($fin); $dia->addDay()) {
            $fecha = FechasRedes::paraDia($dia);
            if ($fecha) {
                // Una fecha importante reemplaza el post AUTOMÁTICO de ese día (plan o piloto) que no haya salido;
                // nunca uno hecho a mano ni uno ya publicado. Así se agregan fechas a un mes ya armado (2026-12-10).
                FacebookPost::whereDate('scheduled_at', $dia->toDateString())->whereIn('status', ['review', 'scheduled'])
                    ->where(fn ($q) => $q->whereNotNull('plan_mes')->orWhere('piloto', true))->where('template', '!=', 'ed-fecha')
                    ->get()->each(function ($p) {
                        Storage::disk('public')->deleteDirectory("facebook/{$p->id}");
                        $p->delete();
                    });
            }
            if (FacebookPost::whereDate('scheduled_at', $dia->toDateString())->whereNotIn('status', ['failed', 'draft'])->exists()) {
                continue;   // ese día ya tiene post (del piloto, a mano o de un plan anterior)
            }
            // Fecha importante (FechasRedes: Día de las Madres, 19 de septiembre, predial…): ese día sale el post de la fecha
            if ($fecha) {
                $creados->push(FacebookPost::create([
                    'user_id' => $admin, 'title' => $fecha['nombre'], 'source_type' => 'fecha', 'source_id' => null,
                    'template' => 'ed-fecha', 'formato' => '4x5', 'pilar' => 'fecha', 'piloto' => true,
                    'plan_mes' => $dia->format('Y-m'), 'status' => 'review', 'render_status' => 'pending',
                    'scheduled_at' => $dia->copy()->setTime($fecha['hora'] ?? 10, 0), 'canales' => $canales,
                ]));
                continue;
            }
            [$formato, $hora] = self::SEMANA[$dia->isoWeekday()];
            if ($formato === 'libre') {
                $formato = RedesPiloto::elegir(['ed-carrusel', 'ed-mito', 'ed-cerrado'], array_intersect_key($apr['diseno'], array_flip(['ed-carrusel', 'ed-mito', 'ed-cerrado'])));
            }
            $cand = null;
            foreach (array_merge([$formato], self::RESPALDO[$formato] ?? []) as $f) {
                if ($cand = self::candidato($f, $usados)) {
                    $formato = $f;
                    break;
                }
            }
            if (! $cand) {
                continue;
            }
            $usados->push($cand['source_type'] . ':' . $cand['source_id']);
            $creados->push(FacebookPost::create([
                'user_id' => $admin, 'title' => $cand['title'], 'source_type' => $cand['source_type'], 'source_id' => $cand['source_id'],
                'template' => $formato, 'formato' => '4x5', 'pilar' => self::PILAR[$formato], 'piloto' => true,
                'plan_mes' => $dia->format('Y-m'), 'status' => 'review', 'render_status' => 'pending',
                'scheduled_at' => $dia->copy()->setTime($hora, 0), 'canales' => $canales,
            ]));
        }

        return $creados;
    }

    /** Material para un formato que no se haya usado en este plan ni hace poco. @return array{source_type,source_id,title}|null */
    public static function candidato(string $formato, Collection $usados): ?array
    {
        $libre = fn (string $tipo, $id) => ! $usados->contains($tipo . ':' . $id);
        $recientes = fn (string $tipo, int $dias) => FacebookPost::where('source_type', $tipo)->where('created_at', '>=', now()->subDays($dias))
            ->whereNotNull('slides')->pluck('source_id')->all();

        switch ($formato) {
            case 'ed-carrusel':
            case 'ed-mito':
                $hechos = $recientes('blog_post', 120);
                // Alterna lo nuevo con lo que mejor ha funcionado (leads, Google) para no gastar solo lo de la semana
                $nuevos = Post::where('status', 'published')->where('published_at', '<=', now())->whereNotIn('id', $hechos)
                    ->latest('published_at')->take(40)->get(['id', 'title']);
                $mejores = collect();
                try {
                    $top = BlogDesempeno::porPost()->pluck('id')->take(40)->all();
                    $mejores = Post::whereIn('id', $top)->whereNotIn('id', $hechos)->get(['id', 'title'])->sortBy(fn ($p) => array_search($p->id, $top));
                } catch (\Throwable) {
                }
                $pool = $usados->count() % 2 === 0 ? $nuevos->merge($mejores) : $mejores->merge($nuevos);
                $b = $pool->first(fn ($p) => $libre('blog_post', $p->id));

                return $b ? ['source_type' => 'blog_post', 'source_id' => $b->id, 'title' => $b->title] : null;

            case 'ed-propiedad':
                $p = Property::where('status', 'available')->has('photos', '>=', 4)->whereNotIn('id', $recientes('property', 30))
                    ->orderByDesc('is_featured')->orderByDesc('updated_at')->get(['id', 'title'])->first(fn ($p) => $libre('property', $p->id));

                return $p ? ['source_type' => 'property', 'source_id' => $p->id, 'title' => $p->title] : null;

            case 'ed-cerrado':
                $hechos = FacebookPost::where('pilar', 'prueba_social')->pluck('source_id')->all();
                $p = Property::whereIn('status', ['reserved', 'sold', 'rented'])->whereHas('photos')->where('updated_at', '>=', now()->subDays(60))
                    ->whereNotIn('id', $hechos)->latest('updated_at')->get(['id', 'title'])->first(fn ($p) => $libre('property', $p->id));

                return $p ? ['source_type' => 'property', 'source_id' => $p->id, 'title' => $p->title] : null;

            case 'ed-dato':
                $ultimo = FacebookPost::where('source_type', 'market_zone')->selectRaw('source_id, MAX(created_at) as m')->groupBy('source_id')->pluck('m', 'source_id');
                $z = MarketZone::orderBy('id')->get()->filter(fn ($z) => $libre('market_zone', $z->id) && self::datoZona($z))
                    ->sortBy(fn ($z) => (string) ($ultimo[$z->id] ?? ''))->first();

                return $z ? ['source_type' => 'market_zone', 'source_id' => $z->id, 'title' => 'Precio por m² en ' . $z->name] : null;
        }

        return null;
    }

    /** El número oficial publicado de la zona (departamento en venta), el mismo de /precios. Nunca un promedio de meses. */
    public static function datoZona(MarketZone $z): ?array
    {
        $o = MarketZoneSnapshot::oficialesDeZona($z->id, 4)['sale']['apartment'] ?? [];
        $snap = collect($o)->sortByDesc(fn ($s) => [$s->sample_size, (string) $s->period])->first(fn ($s) => (float) $s->price_m2_avg > 0 && $s->es_anuncios_reales);
        if (! $snap) {
            return null;
        }
        $mes = Carbon::parse($snap->period)->locale('es')->isoFormat('MMMM YYYY');

        return [
            'cifra' => '$' . number_format(round((float) $snap->price_m2_avg / 100) * 100),
            'bajo' => (float) $snap->price_m2_low > 0 ? '$' . number_format(round((float) $snap->price_m2_low / 100) * 100) : null,
            'alto' => (float) $snap->price_m2_high > 0 ? '$' . number_format(round((float) $snap->price_m2_high / 100) * 100) : null,
            'n' => (int) $snap->sample_size, 'mes' => $mes,
            'antiguedad' => ['new' => 'de obra nueva', 'mid' => 'de 6 a 20 años', 'old' => 'de más de 20 años'][$snap->age_category] ?? null,
        ];
    }

    // ───────────────────────── 2. Preparar (Claude + render) ─────────────────────────

    /** Prepara hasta $n días pendientes (los más próximos primero). @return int preparados */
    public function prepararPendientes(int $n = 4): int
    {
        $hechos = 0;
        $pend = FacebookPost::whereNotNull('plan_mes')->whereNull('slides')->whereIn('status', ['review', 'scheduled'])
            ->where(fn ($q) => $q->whereNull('publish_error')->orWhere('publish_attempts', '<', 2))
            ->orderBy('scheduled_at')->take($n)->get();
        foreach ($pend as $post) {
            try {
                $this->preparar($post);
                $hechos++;
            } catch (\Throwable $e) {
                $post->update(['publish_error' => 'No se pudo preparar: ' . mb_substr($e->getMessage(), 0, 300), 'publish_attempts' => $post->publish_attempts + 1]);
                Log::error('RedesEditorial: no se pudo preparar', ['post_id' => $post->id, 'error' => $e->getMessage()]);
            }
        }

        return $hechos;
    }

    public function preparar(FacebookPost $post): FacebookPost
    {
        $fotos = $this->fotos($post);
        [$contexto, $extra] = $this->contexto($post);
        $j = $this->escribir($post, $contexto, count($fotos));
        $slides = $this->armar($post, $j, $fotos, $extra);
        if (! $slides) {
            throw new \RuntimeException('Claude no devolvió las láminas.');
        }
        $hashtags = array_values(array_slice(array_intersect(
            array_map(fn ($h) => ltrim(trim((string) $h), '#'), (array) ($j['hashtags'] ?? [])), FacebookPost::HASHTAGS), 0, 5))
            ?: ['HomeDelValle', 'BenitoJuarez', 'BienesRaicesCDMX'];
        $post->update([
            'slides' => $slides, 'caption' => trim((string) ($j['caption_instagram'] ?? '')), 'caption_fb' => trim((string) ($j['caption_facebook'] ?? '')),
            'hashtags' => $hashtags, 'headline' => mb_substr(trim(($slides[0]['titulo'] ?? $slides[0]['mito'] ?? $slides[0]['zona'] ?? $post->title) . ' ' . ($slides[0]['resalte'] ?? '')), 0, 250),
            'publish_error' => null, 'publish_attempts' => 0,
        ]);
        // Imágenes que faltan para cubrir el tema (RedesImagen): fechas y carruseles del blog sin foto. Nunca en
        // propiedades (solo sus fotos reales). Si no se puede generar, la lámina sale sin foto y queda el motivo.
        foreach (self::faltaImagen($post->fresh()) as $i) {
            RedesImagen::generar($post->fresh(), null, $i);
        }
        $this->render($post->fresh());

        return $post->fresh();
    }

    /** Fotos del post, ya cortadas a 4:5 en el disco público: [portada, ...]. */
    private function fotos(FacebookPost $post): array
    {
        $src = [];
        if ($post->source_type === 'blog_post' && ($b = Post::find($post->source_id))) {
            $src = array_merge([$b->featured_image], RedesFotos::candidatas($post));
        } elseif ($p = $post->propiedad()) {
            $src = $p->photos()->orderBy('sort_order')->get()->map(fn ($f) => $f->url())->all();
        }
        $out = [];
        foreach (array_slice(array_values(array_filter($src)), 0, 8) as $i => $s) {
            if ($bytes = RedesFotos::bytes($s)) {
                try {
                    $out[] = RedesFotos::guardar($post, $bytes, 'f-' . $i);
                } catch (\Throwable) {
                }
            }
        }

        return $out;
    }

    /** Lo que Claude lee, y datos que pone PHP (nunca la IA): cifras del Observatorio, nombres de los espacios. */
    private function contexto(FacebookPost $post): array
    {
        if ($post->source_type === 'blog_post') {
            return [RedesFotos::textoArticulo(Post::findOrFail($post->source_id)), []];
        }
        if ($post->source_type === 'fecha') {
            $f = FechasRedes::paraDia($post->scheduled_at) ?? throw new \RuntimeException('Ese día ya no es una fecha del calendario.');

            return ["Fecha: {$f['nombre']} ({$f['fecha']}). Tono: {$f['tono']}. Idea: {$f['idea']}", ['fecha' => $f]];
        }
        if ($post->source_type === 'market_zone') {
            $z = MarketZone::findOrFail($post->source_id);
            $d = self::datoZona($z) ?? throw new \RuntimeException('La zona ya no tiene dato publicado.');

            return ["Zona: {$z->name} (Benito Juárez). Precio por m² de departamento en venta: {$d['cifra']} (la mitad de los anuncios entre {$d['bajo']} y {$d['alto']}), {$d['n']} anuncios, {$d['mes']}. Estos números ya van en la imagen: tú NO pongas cifras.", ['zona' => $z, 'dato' => $d]];
        }
        $p = $post->propiedad() ?? throw new \RuntimeException('La propiedad ya no existe.');
        $t = RedesFotos::textoPropiedad($p);
        $espacios = $p->photos()->orderBy('sort_order')->take(8)->get()
            ->map(fn ($f) => \App\Models\PropertyPhoto::ESPACIOS[$f->espacio] ?? null)->all();

        return [$t['contenido'], ['prop' => $p, 'texto' => $t, 'espacios' => $espacios]];
    }

    private function escribir(FacebookPost $post, string $contexto, int $nFotos): array
    {
        $formato = $post->template;
        $cerrado = in_array($post->propiedad()?->status, ['reserved', 'sold', 'rented'], true);
        $fechaTono = $formato === 'ed-fecha' ? (FechasRedes::paraDia($post->scheduled_at)['tono'] ?? 'celebra') : null;
        $publico = match (true) {
            $formato === 'ed-fecha' => 'a la gente de Benito Juárez que nos sigue (vecinos, dueños, familias). Hoy es una fecha especial: ' . match ($fechaTono) {
                'solemne' => 'tono de respeto y cuidado; PROHIBIDO vender, ofrecer servicios o invitar a contactarnos',
                'util' => 'un recordatorio práctico y breve; al final puedes invitar con suavidad a escribirnos',
                default => 'tono cálido y sobrio, como una felicitación de un vecino; PROHIBIDO vender u ofrecer servicios',
            },
            $formato === 'ed-propiedad' => 'a quien busca comprar o rentar en Benito Juárez',
            $formato === 'ed-cerrado' || $cerrado => 'al DUEÑO de la zona que piensa vender o rentar el suyo',
            default => 'al DUEÑO de un inmueble en Benito Juárez (casa, departamento o predio) o a quien heredó uno',
        };
        $laminas = match ($formato) {
            'ed-carrusel' => '"portada": {"etiqueta": "TEMA · ZONA en 2-4 palabras (ej. Herencias · Benito Juárez)", "titulo": "frase 1, máx. 6 palabras, la situación del lector", "resalte": "frase 2, máx. 7 palabras, la promesa o la intriga"},
  "puntos": [de 3 a 5 objetos {"titulo": "una idea concreta del artículo, máx. 9 palabras", "texto": "explicación de 1-2 frases, máx. 30 palabras, con el dato o el trámite exacto"}],
  "cierre": {"titulo": "¿Te sirvió?", "resalte": "Guárdalo", "resto": "o mándaselo a … (alguien concreto que tenga ESTE mismo problema, según el tema del artículo; máx. 6 palabras)", "texto": "la acción en el sitio, 1 frase, ej. «Calcula tu caso en homedelvalle.mx, sin registro.»"},
  "prompt_portada": "foto de portada en inglés, 1-2 frases: una escena concreta del tema en Benito Juárez (fachada, interior, patio, calle, escritorio con papeles…), sin rostros, sin texto",
  "prompt_interior": "otra foto distinta en inglés, 1-2 frases, para ilustrar una de las ideas; sin rostros, sin texto"',
            'ed-mito' => '"mito": {"mito": "la creencia equivocada, en primera persona, entre 6 y 12 palabras, sin comillas", "realidad": "la realidad en 1-2 frases, máx. 32 palabras; marca con **dobles asteriscos** la frase clave (máx. 4 palabras)"}',
            'ed-propiedad' => '"propiedad": {"titulo": "máx. 5 palabras, lo que hace especial al inmueble (ej. «Luz todo el día en Narvarte»)", "cierre_titulo": "pregunta corta que haga imaginarse ahí", "cierre_texto": "1 frase: cómo agendar visita (mándanos mensaje)"}',
            'ed-cerrado' => '"cerrado": {"titulo": "máx. 7 palabras, celebra sin presumir (ej. «Otro hogar que encontró dueño en Narvarte»)", "texto": "1 frase, máx. 20 palabras, sobre cómo trabajamos (preparar el inmueble, precio con datos de la zona); NO afirmes detalles de este caso que no vengan en el contenido", "cierre_titulo": "pregunta al dueño de la zona, máx. 7 palabras", "cierre_resalte": "máx. 4 palabras, ej. «Pide tu opinión de valor»", "cierre_texto": "1 frase: es gratuita y sin compromiso"}',
            'ed-fecha' => '"fecha": {"titulo": "frase 1, máx. 6 palabras (sin «¡Feliz…!» genérico; algo con imagen concreta de casa o colonia)", "resalte": "frase 2, máx. 6 palabras", "texto": "1-2 frases, máx. 28 palabras"}, "prompt_imagen": "la foto de fondo, en inglés, 1-2 frases: una escena concreta y bonita del tema en una casa, patio, edificio o calle de Benito Juárez (ej. posadas: piñata colgada en un patio de edificio art déco al anochecer, luces cálidas, ponche en una mesa); sin rostros, sin texto, sin marcas"'
                . ($fechaTono === 'util' ? ', "cierre": {"titulo": "pregunta corta", "resalte": "máx. 4 palabras", "texto": "1 frase: escríbenos, te orientamos sin costo"}' : ''),
            'ed-dato' => '"dato": {"texto": "1 frase, máx. 25 palabras, qué significa para quien tiene un departamento ahí, SIN NÚMEROS", "cierre_titulo": "¿Y el tuyo?", "cierre_resalte": "máx. 5 palabras, ej. «Calcula cuánto vale»", "cierre_texto": "1 frase: en homedelvalle.mx, en un minuto"}',
            default => '',
        };
        $ejemplos = RedesPiloto::ejemplos();
        $aprendido = $ejemplos !== '' ? "\nTextos nuestros que mejor han funcionado (imita su manera de enganchar, sin copiarlos):\n{$ejemplos}\n" : '';
        $permitidos = implode(', ', FacebookPost::HASHTAGS);

        $system = <<<SYS
Eres el editor de las redes de Home del Valle, inmobiliaria boutique de Benito Juárez, CDMX. Escribes como una revista
de ciudad y arquitectura, no como un volante: frases cortas, concretas, humanas. Le hablas {$publico}.
Reglas de la marca (obligatorias):
- Siempre de «tú». Nada de «¡increíble oportunidad!», «no te lo pierdas», «contáctanos ya», mayúsculas gritonas ni signos de admiración en serie. Máximo 1 emoji en todo el texto (o ninguno).
- «opinión de valor» (gratuita); nunca «valuación gratuita» ni «avalúo gratis». Comisión 5%. Venta en 45 a 60 días.
- CERO cifras, porcentajes, plusvalías o precios inventados: solo los que vienen en el contenido, tal cual.
- Nunca nombres portales inmobiliarios. Impuestos (ISR, ISAI) sin montos: «lo calcula tu notario».
- Nunca la dirección exacta de un inmueble.
Responde SOLO con JSON válido, sin markdown.
SYS;
        $user = <<<USR
Contenido:
---
{$contexto}
---
{$aprendido}
Devuelve este JSON:
{
  {$laminas},
  "caption_instagram": "Texto de Instagram: la PRIMERA LÍNEA es un gancho que se entiende solo (máx. 12 palabras); luego 2-4 párrafos cortos con valor real (lo que el lector aprende o ve); cierra invitando a guardarlo o mandárselo a alguien. Entre 350 y 900 caracteres. Sin liga y sin hashtags.",
  "caption_facebook": "Texto de Facebook: más conversacional, 2-4 líneas (200-450 caracteres); termina con UNA pregunta que invite a comentar. Sin liga (va en el primer comentario) y sin hashtags.",
  "hashtags": ["de 3 a 5, SOLO de esta lista: {$permitidos}"]
}
USR;
        $raw = app(AIManager::class)->agent('redes.editorial', $user, $system);
        $raw = preg_replace(['/^```(?:json)?\s*/i', '/\s*```$/'], '', trim($raw));
        if (! preg_match('/\{.*\}/s', $raw, $m) || ! is_array($j = json_decode($m[0], true))) {
            throw new \RuntimeException('Claude no devolvió JSON válido.');
        }

        return $j;
    }

    /** Convierte la respuesta en láminas con su foto. Las cifras del dato las pone PHP. */
    private function armar(FacebookPost $post, array $j, array $fotos, array $extra): array
    {
        $txt = fn ($v, int $max = 220) => mb_substr(trim(strip_tags((string) $v)), 0, $max);
        $s = [];
        switch ($post->template) {
            case 'ed-carrusel':
                $pt = $j['portada'] ?? [];
                $s[] = ['tipo' => 'portada', 'etiqueta' => $txt($pt['etiqueta'] ?? '', 40), 'titulo' => $txt($pt['titulo'] ?? $post->title, 80), 'resalte' => $txt($pt['resalte'] ?? '', 80),
                    'foto' => $fotos[0] ?? null, 'prompt_imagen' => $txt($j['prompt_portada'] ?? '', 600)];
                $interiores = array_slice($fotos, 1);
                $sinFotos = ! $interiores;
                foreach (array_slice((array) ($j['puntos'] ?? []), 0, 5) as $i => $p) {
                    // Alterna lámina de texto y lámina con foto. Si el artículo no trae fotos interiores, la 2.ª idea
                    // lleva una foto generada del tema (RedesImagen) para que el carrusel no sea solo texto.
                    $conFoto = $i % 2 === 1 && ($interiores || ($sinFotos && $i === 1));
                    $s[] = ['tipo' => $conFoto ? 'foto_texto' : 'punto', 'num' => $i + 1, 'titulo' => $txt($p['titulo'] ?? '', 90), 'texto' => $txt($p['texto'] ?? '', 230),
                        'foto' => $conFoto ? array_shift($interiores) : null]
                        + ($conFoto && $sinFotos ? ['prompt_imagen' => $txt($j['prompt_interior'] ?? '', 600)] : []);
                }
                $c = $j['cierre'] ?? [];
                $s[] = ['tipo' => 'cierre', 'titulo' => $txt($c['titulo'] ?? '¿Te sirvió?', 40), 'resalte' => $txt($c['resalte'] ?? 'Guárdalo', 30), 'resto' => $txt($c['resto'] ?? '', 60), 'texto' => $txt($c['texto'] ?? '', 160)];
                break;

            case 'ed-mito':
                $mi = $j['mito'] ?? [];
                $s[] = ['tipo' => 'mito', 'mito' => $txt($mi['mito'] ?? '', 110), 'realidad' => $txt($mi['realidad'] ?? '', 260)];
                break;

            case 'ed-propiedad':
                $pr = $j['propiedad'] ?? [];
                $t = $extra['texto'];
                $s[] = ['tipo' => 'foto', 'titulo' => $txt($pr['titulo'] ?? $t['headline'], 60), 'texto' => $txt(($extra['prop']->colony ?: 'Benito Juárez') . ' · ' . $t['subheadline'], 120), 'foto' => $fotos[0] ?? null];
                // Pie de cada foto = el espacio que ya trae la galería (la IA no ve las fotos: antes ponía «La cocina» en la calle)
                $vistos = [];
                foreach (array_slice($fotos, 1) as $i => $f) {
                    $esp = $extra['espacios'][$i + 1] ?? null;
                    $pie = $esp && $esp !== 'Otro' && ! in_array($esp, $vistos, true) ? $esp : '';
                    $vistos[] = $esp;
                    $s[] = ['tipo' => 'foto', 'titulo' => '', 'texto' => $pie, 'foto' => $f];
                }
                $s[] = ['tipo' => 'cierre', 'titulo' => $txt($pr['cierre_titulo'] ?? '¿Te imaginas aquí?', 70), 'resalte' => '', 'texto' => $txt($pr['cierre_texto'] ?? 'Agenda tu visita: mándanos mensaje.', 160)];
                break;

            case 'ed-cerrado':
                $ce = $j['cerrado'] ?? [];
                $estado = ['reserved' => 'Reservado', 'sold' => 'Vendido', 'rented' => 'Rentado'][$post->propiedad()?->status] ?? 'Cerrado';
                $s[] = ['tipo' => 'estado', 'estado' => $estado, 'titulo' => $txt($ce['titulo'] ?? '', 80), 'texto' => $txt($ce['texto'] ?? '', 160), 'foto' => $fotos[0] ?? null];
                $s[] = ['tipo' => 'cierre', 'titulo' => $txt($ce['cierre_titulo'] ?? '¿Tienes uno en la zona?', 70), 'resalte' => $txt($ce['cierre_resalte'] ?? 'Pide tu opinión de valor', 40), 'texto' => $txt($ce['cierre_texto'] ?? 'Es gratuita y sin compromiso.', 160)];
                break;

            case 'ed-fecha':
                $fe = $j['fecha'] ?? [];
                $f = $extra['fecha'];
                $s[] = ['tipo' => 'fecha', 'etiqueta' => $f['fecha'], 'tono' => $f['tono'], 'titulo' => $txt($fe['titulo'] ?? $f['nombre'], 80),
                    'resalte' => $txt($fe['resalte'] ?? '', 70), 'texto' => $txt($fe['texto'] ?? '', 220),
                    'prompt_imagen' => $txt($j['prompt_imagen'] ?? '', 600), 'foto' => null];
                if ($f['tono'] === 'util' && ! empty($j['cierre'])) {
                    $s[] = ['tipo' => 'cierre', 'titulo' => $txt($j['cierre']['titulo'] ?? '', 60), 'resalte' => $txt($j['cierre']['resalte'] ?? '', 40), 'texto' => $txt($j['cierre']['texto'] ?? '', 160)];
                }
                break;

            case 'ed-dato':
                $da = $j['dato'] ?? [];
                $d = $extra['dato'];
                $s[] = ['tipo' => 'dato', 'etiqueta' => 'Tu colonia en un dato', 'zona' => $extra['zona']->name,
                    'antes' => 'Departamento en venta' . ($d['antiguedad'] ? ' ' . $d['antiguedad'] : '') . ', precio por m²', 'cifra' => $d['cifra'],
                    'rango' => $d['bajo'] && $d['alto'] ? "La mitad de los anuncios, entre {$d['bajo']} y {$d['alto']}" : null,
                    'texto' => $txt(preg_replace('/\$?\d[\d,.]*\s*%?/', '', (string) ($da['texto'] ?? '')), 200),
                    'fuente' => "Observatorio de precios Home del Valle · {$d['n']} anuncios · {$d['mes']}"];
                $s[] = ['tipo' => 'cierre', 'titulo' => $txt($da['cierre_titulo'] ?? '¿Y el tuyo?', 40), 'resalte' => $txt($da['cierre_resalte'] ?? 'Calcula cuánto vale', 40), 'texto' => $txt($da['cierre_texto'] ?? 'En homedelvalle.mx, en un minuto.', 160)];
                break;
        }

        return array_values(array_filter($s, fn ($x) => collect(['titulo', 'mito', 'cifra', 'foto'])->contains(fn ($k) => ! empty($x[$k]))));
    }

    /** Láminas a las que les falta su foto y se puede generar (máx. 2 por post). Nunca en posts de propiedades. */
    public static function faltaImagen(FacebookPost $post): array
    {
        if ($post->source_type === 'property') {
            return [];
        }
        $idx = [];
        foreach ((array) $post->slides as $i => $sl) {
            if (in_array($sl['tipo'] ?? '', ['portada', 'foto_texto', 'fecha'], true) && empty($sl['foto']) && array_key_exists('prompt_imagen', $sl)) {
                $idx[] = $i;
            }
        }

        return array_slice($idx, 0, 2);
    }

    /** ¿Se le puede poner/generar foto a esta lámina? (para la pantalla de láminas) */
    public static function admiteImagen(FacebookPost $post, array $sl): bool
    {
        return $post->source_type !== 'property' && in_array($sl['tipo'] ?? '', ['portada', 'foto_texto', 'fecha'], true);
    }

    /** **frase** → <b>frase</b> (lámina de mito). */
    public static function negritas(string $t): string
    {
        return preg_replace('/\*\*(.+?)\*\*/u', '<b style="color:#1E3A5F">$1</b>', e($t));
    }

    // ───────────────────────── Render ─────────────────────────

    public function render(FacebookPost $post): void
    {
        $slides = (array) $post->slides;
        $disk = Storage::disk('public');
        $dir = "facebook/{$post->id}";
        $disk->makeDirectory($dir);
        $v = now()->format('His');
        $font = is_file($f = resource_path('fonts/inter-latin.woff2')) ? 'data:font/woff2;base64,' . base64_encode(file_get_contents($f)) : null;
        $s = \App\Models\SiteSetting::first();
        $logo = fn (?string $rel) => $rel && $disk->exists($rel) ? 'data:' . ($disk->mimeType($rel) ?: 'image/png') . ';base64,' . base64_encode($disk->get($rel)) : null;
        $logoAzul = $logo($s?->logo_path);
        $logoBlanco = $logo($s?->logo_path_dark) ?? $logoAzul;

        $post->update(['render_status' => 'rendering', 'render_error' => null]);
        try {
            $rutas = [];
            foreach ($slides as $i => $sl) {
                $foto = ! empty($sl['foto']) && $disk->exists($sl['foto']) ? 'data:image/jpeg;base64,' . base64_encode($disk->get($sl['foto'])) : null;
                $html = view('facebook.templates.editorial', ['s' => $sl, 'n' => $i + 1, 'total' => count($slides), 'foto' => $foto,
                    'logoAzul' => $logoAzul, 'logoBlanco' => $logoBlanco, 'font' => $font])->render();
                $rel = "{$dir}/lamina-{$i}-{$v}.png";
                Browsershot::html($html)->windowSize(1080, 1350)
                    ->setChromePath(config('browsershot.chrome_path'))->setNodeBinary(config('browsershot.node_path'))->setNpmBinary(config('browsershot.npm_path'))
                    ->addChromiumArguments(['no-sandbox', 'disable-setuid-sandbox', 'disable-dev-shm-usage'])
                    ->save($disk->path($rel));
                $rutas[] = $rel;
            }
            foreach (array_merge([$post->rendered_image_path], (array) $post->extra_images) as $viejo) {
                if ($viejo && str_contains($viejo, '/lamina-') && ! in_array($viejo, $rutas, true)) {
                    $disk->delete($viejo);
                }
            }
            $post->update(['rendered_image_path' => $rutas[0] ?? null, 'extra_images' => array_slice($rutas, 1) ?: null, 'render_status' => 'done']);
        } catch (\Throwable $e) {
            $post->update(['render_status' => 'failed', 'render_error' => mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        }
    }

    // ───────────────────────── 3. Aprobar y avisar ─────────────────────────

    /** Aprueba los días listos del mes (con imagen). @return int programados */
    public static function aprobarMes(string $mes): int
    {
        $n = 0;
        foreach (FacebookPost::where('plan_mes', $mes)->where('status', 'review')->whereNotNull('slides')->where('render_status', 'done')->get() as $p) {
            if ($p->scheduled_at && $p->scheduled_at->isFuture()) {
                $p->update(['status' => 'scheduled', 'publish_error' => null, 'publish_attempts' => 0]);
                $n++;
            }
        }

        return $n;
    }

    /** Estado del mes para la pantalla. */
    public static function resumenMes(string $mes): array
    {
        $posts = FacebookPost::where('plan_mes', $mes)->get();

        return [
            'total' => $posts->count(),
            'preparando' => $posts->whereNull('slides')->whereIn('status', ['review', 'scheduled'])->count(),
            'por_aprobar' => $posts->where('status', 'review')->whereNotNull('slides')->count(),
            'programados' => $posts->where('status', 'scheduled')->count(),
            'publicados' => $posts->where('status', 'published')->count(),
            'imagenes' => $posts->sum(fn ($p) => collect((array) $p->slides)->filter(fn ($sl) => ! empty($sl['prompt_imagen']) && ! empty($sl['foto']))->count()),
            'sin_imagen' => $posts->filter(fn ($p) => collect((array) $p->slides)->contains(fn ($sl) => ! empty($sl['imagen_error']) && empty($sl['foto'])))->count(),
        ];
    }

    /** El día 22 en adelante: si el mes siguiente no tiene plan, avisa una vez para armarlo con calma. */
    public static function recordarSiguienteMes(): bool
    {
        if (now()->day < 22) {
            return false;
        }
        $mes = now()->addMonthNoOverflow()->format('Y-m');
        if (FacebookPost::where('plan_mes', $mes)->exists() || Notification::where('type', 'redes')->where('title', 'like', '%' . $mes . '%')->exists()) {
            return false;
        }
        $nombre = Carbon::createFromFormat('Y-m-d', $mes . '-01')->locale('es')->isoFormat('MMMM');
        $titulo = "📅 Arma las redes de {$nombre} ({$mes})";
        $url = route('admin.facebook.plan', ['mes' => $mes]);
        $admins = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get();
        foreach ($admins as $u) {
            Notification::create(['user_id' => $u->id, 'type' => 'redes', 'title' => $titulo,
                'body' => 'Pulsa «Planear el mes»: en una hora tienes los 30 posts listos para revisar y aprobar de una vez.', 'data' => ['url' => $url]]);
        }
        try {
            AvisosPush::enviar($admins, 'redes', $titulo, 'Toca para planear el mes y aprobarlo de una vez.', route('admin.facebook.plan', ['mes' => $mes], false));
        } catch (\Throwable) {
        }

        return true;
    }
}
