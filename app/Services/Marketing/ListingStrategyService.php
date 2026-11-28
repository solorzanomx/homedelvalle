<?php

namespace App\Services\Marketing;

use App\Models\Client;
use App\Models\MarketPriceSnapshot;
use App\Models\Property;
use App\Models\PropertyListingStrategy;
use App\Models\PropertyView;
use App\Services\AI\AIManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Pestaña "Estrategia" de la propiedad (2026-11-27). Ver docs/funcionalidades/estrategia-anuncio.md.
 *
 *  - diagnostico(): lo calcula el CRM con datos reales (precio vs Observatorio, días en mercado, vistas,
 *    interesados, faltantes, uso de suelo). La IA lo recibe como hechos; no lo inventa.
 *  - clientesQueEncajan(): clientes del CRM cuyo interés, presupuesto y tipo coinciden.
 *  - generar(): Claude (agente marketing.listing, Opus 5.5) arma público objetivo, palabras clave,
 *    títulos por canal y descripciones con salida JSON validada por esquema.
 *  - aplicar(): pasa título/descripción elegidos al anuncio, guardando lo anterior.
 *
 * Reglas para la IA: no inventar datos (lo que falte va a "por_confirmar"), nunca el número exterior en el
 * anuncio, tono de marca de docs/posicionamiento-marca.md.
 */
class ListingStrategyService
{
    /** Límites de caracteres por canal (se validan después; la IA los recibe en el prompt). */
    public const LIMITES = [
        'sitio_seo'            => 60,
        'meta_descripcion'     => 155,
        'inmuebles24'          => 60,
        'easybroker'           => 80,
        'facebook_marketplace' => 100,
    ];

    public function __construct(private AIManager $ai) {}

    // ─────────────────────────── Diagnóstico (sin IA) ───────────────────────────

    public function diagnostico(Property $p): array
    {
        $p->loadMissing(['photos', 'developmentProfile', 'linkedProperty', 'marketColonia']);
        $renta = in_array($p->operation_type, ['rental', 'temporary_rental'], true);
        $m2 = (float) ($p->construction_area ?: $p->area ?: 0) ?: null;
        $precio = (float) $p->price ?: null;
        $precioM2 = ($precio && $m2) ? round($precio / $m2) : null;

        // Observatorio (precio/m² de la colonia, misma operación y tipo comparable)
        $tipoMercado = match ($p->property_type) {
            'House', 'CondoHouse' => 'house',
            'Apartment'           => 'apartment',
            default               => null,
        };
        $mercado = null;
        if ($p->market_colonia_id && $tipoMercado) {
            $snap = MarketPriceSnapshot::where('market_colonia_id', $p->market_colonia_id)
                ->where('operation_type', $renta ? 'rent' : 'sale')
                ->where('property_type', $tipoMercado)
                ->latest('period')->first();
            if ($snap && $snap->price_m2_avg > 0) {
                $mercado = [
                    'bajo' => (float) $snap->price_m2_low, 'promedio' => (float) $snap->price_m2_avg,
                    'alto' => (float) $snap->price_m2_high, 'periodo' => (string) $snap->period,
                ];
            }
        }
        $semaforo = null;
        if ($precioM2 && $mercado) {
            $r = $precioM2 / $mercado['promedio'];
            $semaforo = match (true) {
                $r < 0.85  => ['nivel' => 'bajo', 'texto' => 'Por debajo del mercado (' . round(($r - 1) * 100) . '%): ¿estamos dejando dinero en la mesa?'],
                $r <= 1.05 => ['nivel' => 'verde', 'texto' => 'En precio de mercado (' . sprintf('%+d', round(($r - 1) * 100)) . '%).'],
                $r <= 1.15 => ['nivel' => 'amarillo', 'texto' => 'Arriba del mercado (+' . round(($r - 1) * 100) . '%): necesita argumentos fuertes o ajuste.'],
                default    => ['nivel' => 'rojo', 'texto' => 'Muy arriba del mercado (+' . round(($r - 1) * 100) . '%): se va a estancar sin ajuste.'],
            };
        }

        // Rendimiento bruto si existe la misma propiedad en la otra operación
        $rendimiento = null;
        $hermana = $p->linkedProperty;
        if ($hermana && $hermana->price > 0 && $precio) {
            [$venta, $rentaMes] = $renta ? [(float) $hermana->price, $precio] : [$precio, (float) $hermana->price];
            if ($venta > 0 && $rentaMes > 0) {
                $rendimiento = round($rentaMes * 12 / $venta * 100, 1);
            }
        }

        // Faltantes según el tipo
        $campos = [
            'construction_area' => 'm² de construcción', 'bathrooms' => 'baños', 'parking' => 'estacionamientos',
            'year_built' => 'año de construcción',
        ];
        if (in_array($p->property_type, ['House', 'CondoHouse', 'Apartment'], true)) $campos['bedrooms'] = 'recámaras';
        if (in_array($p->property_type, ['House', 'CondoHouse', 'Land'], true)) $campos['lot_area'] = 'm² de terreno';
        if (in_array($p->property_type, ['CondoHouse', 'Apartment', 'Office'], true)) $campos['maintenance_fee'] = 'cuota de mantenimiento';
        $faltan = [];
        foreach ($campos as $c => $label) {
            if ($p->{$c} === null || $p->{$c} === '' || (is_numeric($p->{$c}) && (float) $p->{$c} == 0 && $c !== 'parking')) {
                $faltan[] = $label;
            }
        }
        $fotos = $p->photos->count();
        if ($fotos < 8) $faltan[] = "más fotos (tiene {$fotos}; mínimo recomendado 8–12)";
        if (mb_strlen(strip_tags((string) $p->description)) < 400) $faltan[] = 'descripción completa (hoy es muy corta)';
        if (!$p->latitude) $faltan[] = 'ubicación en mapa (liga de Google Maps)';

        // Uso de suelo (SEDUVI) — clave en oficinas/locales
        $sd = $p->developmentProfile?->seduvi_data;
        $uso = ($sd['encontrado'] ?? false) ? ($sd['ficha']['uso'] ?? null) : null;
        $alertas = [];
        if ($uso && in_array($p->property_type, ['Office', 'Commercial'], true) && stripos($uso, 'Habitacional') === 0 && stripos($uso, 'Oficinas') === false && stripos($uso, 'Comercio') === false) {
            $alertas[] = "Uso de suelo «{$uso}»: el comprador/inquilino necesita licencia para oficina. Confirma certificado de uso de suelo o derechos adquiridos antes de prometerlo.";
        }
        if (!$uso && in_array($p->property_type, ['Office', 'Commercial'], true)) {
            $alertas[] = 'Sin uso de suelo consultado: tráelo en la tarjeta "SEDUVI y catastro" (es lo primero que pregunta una empresa).';
        }

        $vistas30 = PropertyView::where('property_id', $p->id)->where('viewed_at', '>=', now()->subDays(30))->count();

        return [
            'operacion'       => $renta ? 'renta' : 'venta',
            'precio'          => $precio,
            'm2'              => $m2,
            'precio_m2'       => $precioM2,
            'mercado'         => $mercado,
            'semaforo'        => $semaforo,
            'rendimiento_bruto' => $rendimiento,
            'dias_en_mercado' => (int) $p->created_at?->diffInDays(now()),
            'vistas_30d'      => $vistas30,
            'vistas_total'    => PropertyView::where('property_id', $p->id)->count(),
            'interesados'     => $p->deals()->count(),
            'fotos'           => $fotos,
            'faltan'          => $faltan,
            'alertas'         => $alertas,
            'uso_suelo'       => $uso,
            'hermana'         => $hermana ? ['id' => $hermana->id, 'operacion' => $hermana->operation_label, 'precio' => (float) $hermana->price, 'status' => $hermana->status] : null,
        ];
    }

    // ─────────────────────────── Clientes que encajan ───────────────────────────

    public function clientesQueEncajan(Property $p, int $max = 12)
    {
        $renta = in_array($p->operation_type, ['rental', 'temporary_rental'], true);
        $interes = $renta ? 'renta_inquilino' : 'compra';
        $precio = (float) $p->price;
        $tipos = match ($p->property_type) {
            'House'      => ['house'],
            'CondoHouse' => ['house', 'condo'],
            'Apartment'  => ['apartment', 'condo'],
            'Land'       => ['land'],
            default      => [],
        };

        $q = Client::query()->whereKeyNot($p->client_id ?? 0);
        if ($precio > 0) {
            $q->where(fn ($w) => $w->whereNull('budget_max')->orWhere('budget_max', 0)->orWhere('budget_max', '>=', $precio * 0.85))
              ->where(fn ($w) => $w->whereNull('budget_min')->orWhere('budget_min', '<=', $precio * 1.1));
        }
        $q->where(fn ($w) => $w->whereNull('property_type')->orWhere('property_type', '')->when($tipos, fn ($x) => $x->orWhereIn('property_type', $tipos)));

        return $q->latest('id')->limit(400)->get()
            ->filter(fn ($c) => in_array($interes, (array) ($c->interest_types ?? []), true))
            ->sortByDesc(fn ($c) => [
                ['caliente' => 3, 'tibio' => 2, 'frio' => 1][$c->lead_temperature] ?? 0,
                $c->budget_max > 0 ? 1 : 0,
            ])
            ->take($max)->values();
    }

    // ─────────────────────────── Generación con IA ───────────────────────────

    public function iniciar(Property $p, ?int $userId): PropertyListingStrategy
    {
        return PropertyListingStrategy::create([
            'property_id'  => $p->id,
            'version'      => (int) PropertyListingStrategy::where('property_id', $p->id)->max('version') + 1,
            'status'       => 'generating',
            'diagnosis'    => $this->diagnostico($p),
            'broker_notes' => trim((string) $p->strategy_notes) ?: null,
            'generated_by' => $userId,
        ]);
    }

    public function generar(PropertyListingStrategy $s): PropertyListingStrategy
    {
        $p = $s->property()->with(['photos', 'developmentProfile', 'linkedProperty', 'marketColonia'])->first();
        try {
            $evidencia = $this->evidenciaCrm($p);
            $inv = $this->investigar($p, $s->diagnosis ?? [], $s->broker_notes, $evidencia);

            $prompt = $this->prompt($p, $s->diagnosis ?? [], $s->broker_notes, $evidencia, $inv['texto'] ?? null);
            $raw = $this->ai->agent('marketing.listing', $prompt, $this->system(), [
                'json_schema' => self::esquema(),
                'effort'      => 'medium',
                'timeout'     => 420, // reel + video de YouTube: respuesta larga
            ]);
            $json = json_decode($raw, true);
            if (!is_array($json) || empty($json['titulos'])) {
                throw new \RuntimeException('La respuesta de la IA no vino en el formato esperado.');
            }
            $json['excedidos'] = self::excedidos($json['titulos']);
            $json['investigacion'] = $inv;
            $s->update([
                'status' => 'ready', 'result' => $json, 'error' => null, 'generated_at' => now(),
                'model'  => \App\Models\AiAgentConfig::where('key', 'marketing.listing')->value('model'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ListingStrategyService: fallo', ['property_id' => $p?->id, 'error' => $e->getMessage()]);
            $s->update(['status' => 'error', 'error' => Str::limit($e->getMessage(), 500)]);
        }
        return $s->fresh();
    }

    /** Títulos que pasan del límite de su canal (la IA a veces se pasa por pocos caracteres). */
    public static function excedidos(array $titulos): array
    {
        $out = [];
        foreach (self::LIMITES as $k => $lim) {
            if (isset($titulos[$k]) && mb_strlen($titulos[$k]) > $lim) {
                $out[$k] = mb_strlen($titulos[$k]) . '/' . $lim;
            }
        }
        return $out;
    }

    // ─────────────────────────── Aplicar al anuncio ───────────────────────────

    /** @param string|null $tituloKey llave de result.titulos a usar como título del anuncio */
    public function aplicar(PropertyListingStrategy $s, ?string $tituloKey, bool $descripcion, ?int $userId): array
    {
        $p = $s->property;
        $r = $s->result ?? [];
        $cambios = [];
        if ($tituloKey && !empty($r['titulos'][$tituloKey])) {
            $cambios['title'] = Str::limit($r['titulos'][$tituloKey], 250, '');
        }
        if ($descripcion && !empty($r['descripcion_larga'])) {
            $cambios['description'] = $r['descripcion_larga'];
        }
        if (!$cambios) {
            return [];
        }
        $s->update([
            'status' => 'applied', 'applied_at' => now(), 'applied_by' => $userId,
            'applied_previous' => ['title' => $p->title, 'description' => $p->description],
        ]);
        $p->update($cambios);
        return $cambios;
    }

    // ─────────────────────────── Prompt ───────────────────────────

    /**
     * Quién ha llegado de verdad a este inmueble y a su colonia: visitas (con la reacción y el comentario
     * del visitante), tratos y su perfil. Sin nombres ni contactos — solo lo que sirve para el perfil.
     */
    public function evidenciaCrm(Property $p): string
    {
        $perfil = function ($c) {
            if (!$c) return 'sin cliente ligado';
            $bits = array_filter([
                $c->nationality ? 'nacionalidad: ' . $c->nationality : null,
                $c->occupation ? 'ocupación: ' . $c->occupation : null,
                $c->budget_max > 0 ? 'presupuesto hasta $' . number_format((float) $c->budget_max) : null,
                $c->lead_source ? 'llegó por: ' . $c->lead_source : null,
                $c->is_company ? 'empresa' : null,
            ]);
            return $bits ? implode(', ', $bits) : 'perfil no capturado';
        };
        $lineas = [];
        try {
            $visitas = \App\Models\Interaction::with('client')->where('property_id', $p->id)->where('type', 'visit')
                ->latest('scheduled_at')->limit(25)->get();
            foreach ($visitas as $v) {
                $lineas[] = '- Visita ' . ($v->scheduled_at?->format('Y-m') ?? '') . ': ' . $perfil($v->client)
                    . ($v->visitor_reaction ? '; reacción: ' . $v->visitor_reaction : '')
                    . ($v->price_perception ? '; percepción de precio: ' . $v->price_perception : '')
                    . ($v->visitor_comment ? '; comentó: "' . Str::limit(strip_tags($v->visitor_comment), 160) . '"' : '')
                    . ($v->description ? '; nota del asesor: "' . Str::limit(strip_tags($v->description), 160) . '"' : '');
            }
            $tratos = \App\Models\Deal::with('client')->where('property_id', $p->id)->latest()->limit(15)->get();
            foreach ($tratos as $t) {
                $lineas[] = '- Interesado (trato, etapa ' . $t->stage . '): ' . $perfil($t->client);
            }
            // La colonia en el último año: nacionalidades de quien visitó otros inmuebles ahí
            if ($p->colony) {
                $nac = \App\Models\Interaction::query()->where('interactions.type', 'visit')
                    ->where('interactions.scheduled_at', '>=', now()->subYear())
                    ->where('interactions.property_id', '!=', $p->id)
                    ->join('properties', 'properties.id', '=', 'interactions.property_id')
                    ->where('properties.colony', $p->colony)
                    ->join('clients', 'clients.id', '=', 'interactions.client_id')
                    ->selectRaw("COALESCE(NULLIF(clients.nationality, ''), 'sin dato') as n, count(*) as c")
                    ->groupBy('n')->orderByDesc('c')->get();
                if ($nac->isNotEmpty()) {
                    $lineas[] = '- Visitas a otros inmuebles de ' . $p->colony . ' en el último año, por nacionalidad: '
                        . $nac->map(fn ($r) => "{$r->n} ({$r->c})")->implode(', ');
                }
            }
        } catch (\Throwable $e) {
            Log::info('ListingStrategyService: evidencia CRM incompleta', ['error' => $e->getMessage()]);
        }
        return $lineas
            ? implode("\n", $lineas) . "\n(Ojo: la nacionalidad viene \"mexicana\" por omisión en el alta; si las observaciones del broker dicen otra cosa, mandan ellas.)"
            : 'Todavía no hay visitas ni interesados registrados para este inmueble.';
    }

    /**
     * Investigación de mercado con búsqueda web real (Claude + web_search): quién compra/renta en la
     * colonia hoy (incl. extranjeros), dónde busca, oferta y precios publicados. Si falla, la estrategia
     * sigue sin ella. Devuelve ['texto', 'fuentes', 'busquedas'] o ['error'].
     */
    public function investigar(Property $p, array $d, ?string $notas, string $evidencia): array
    {
        $colonia = $p->colony ?: $p->marketColonia?->name ?: 'la colonia';
        $op = ($d['operacion'] ?? '') ?: $p->operation_label;
        $precio = $p->price ? '$' . number_format((float) $p->price) . ' ' . ($p->currency ?: 'MXN') : 'sin precio';
        $m2 = $p->construction_area ? (float) $p->construction_area . ' m² de construcción' : 'm² no capturados';
        $notas = trim((string) $notas) ?: 'ninguna';

        $system = 'Eres analista de mercado inmobiliario residencial y comercial de la Ciudad de México. Investigas con búsqueda web y reportas solo lo que encuentras, con cifras y fecha cuando existan. Español de México, directo, sin relleno.';
        $prompt = <<<TXT
Investiga el mercado para este inmueble antes de que armemos su anuncio:
- {$p->property_type_label} en {$op} en la colonia {$colonia}, CDMX. {$m2}. Precio: {$precio}.
- Observaciones del broker: {$notas}
- Quién ha llegado en el CRM:
{$evidencia}

Busca en la web (portales inmobiliarios, notas de prensa, estudios de mercado recientes) y responde:
1. Quién compra o renta este tipo de inmueble HOY en {$colonia}: perfiles con su peso aproximado. Incluye explícitamente demanda extranjera (expats, nómadas digitales, compradores de EE. UU./Canadá/Europa/Latinoamérica, inversionistas de renta corta o larga) si existe, y qué buscan.
2. Dónde y en qué idioma buscan esos perfiles (portales, grupos, redes) y qué palabras usan.
3. Oferta comparable publicada ahora: rangos de precio y precio por m² que encuentres, y qué destacan los anuncios que compiten.
4. Factores de la colonia que pesan en la decisión (y cualquier regla vigente que afecte, p. ej. renta corta en CDMX), solo si los encuentras.
5. Tres conclusiones accionables para el anuncio.
Máximo 600 palabras. No inventes cifras: si no encuentras algo, dilo.
TXT;
        try {
            $cfg = \App\Models\AiAgentConfig::optionsFor('marketing.listing');
            $prov = new \App\Services\AI\Providers\AnthropicProvider();
            $texto = $prov->complete($prompt, $system, [
                'model'      => $cfg['model'] ?? 'claude-opus-5-5',
                'max_tokens' => 12000,
                'effort'     => 'medium',
                'timeout'    => 240,
                '_service'   => 'marketing.listing.research',
                'web_search' => [
                    'max_uses'      => 6,
                    'user_location' => ['type' => 'approximate', 'city' => 'Mexico City', 'country' => 'MX', 'timezone' => 'America/Mexico_City'],
                ],
            ]);
            if (trim($texto) === '') {
                throw new \RuntimeException('La investigación vino vacía.');
            }
            return ['texto' => trim($texto), 'fuentes' => array_slice($prov->ultimasFuentes, 0, 15), 'busquedas' => $prov->ultimasBusquedas];
        } catch (\Throwable $e) {
            Log::warning('ListingStrategyService: investigación web falló', ['property_id' => $p->id, 'error' => $e->getMessage()]);
            return ['error' => Str::limit($e->getMessage(), 300)];
        }
    }

    private function system(): string
    {
        return <<<SYS
Eres el estratega de marketing inmobiliario de Home del Valle, firma boutique de CDMX con base en Benito Juárez (Del Valle, Narvarte, Nápoles, Portales, Xoco) que también opera en colonias vecinas como Roma, Condesa, Escandón o Coyoacán. Llevas 15 años posicionando inmuebles en portales mexicanos (Inmuebles24, EasyBroker, Facebook Marketplace) y en Google.

Tu trabajo: con los HECHOS que te da el CRM, decide a quién va dirigido el inmueble y escribe el anuncio que mejor convierte con ese público.

Reglas no negociables:
- Usa SOLO los datos que te dan. Si un dato no viene (m², estacionamientos, amenidades, cuota, uso de suelo…), NO lo afirmes: agrégalo a "por_confirmar". Nunca inventes cifras, distancias ni amenidades.
- Nunca escribas el número exterior ni la dirección exacta: calle y colonia como máximo.
- Español de México, de "tú" en redes y neutro-profesional en portales. Tono de la marca: técnico pero cercano, preciso, sin exageraciones ni mayúsculas gritonas, sin emojis en portales. Nada de "¡OPORTUNIDAD ÚNICA!" ni "no te lo pierdas".
- El público objetivo sale de la EVIDENCIA, no de un estereotipo de la colonia: pesa primero quién ha visitado y preguntado por este inmueble (CRM) y las observaciones del broker, luego la investigación de mercado. Si hay demanda extranjera (expats, nómadas digitales, compradores de EE. UU./Canadá/Europa, inversionistas de renta), inclúyela como perfil y di en qué te basas; en ese caso el anuncio en inglés aplica.
- anuncio_ingles: si algún perfil es extranjero, "aplica" = true y escribe título (≤ 80) y descripción en inglés natural de EE. UU. para ese público (no traducción literal; explica lo que un extranjero no sabe: colonia, seguridad, a qué distancia de qué, cómo comprar siendo extranjero si es venta — solo hechos generales, sin asesoría legal). Si no aplica, false y cadenas vacías.
- VIDEO (reel vertical 9:16 de 45–60 s para Instagram/Facebook/TikTok y YouTube Shorts): misma campaña que el anuncio — mismo público #1, mismo posicionamiento y mismo mensaje clave, para que toda la promoción sea congruente. Gancho en los primeros 3 segundos con lo que más le importa al público #1. Escenas en orden de recorrido: en "toma" di qué filmar y cómo (plano, movimiento), solo espacios y detalles que existan según los hechos y las observaciones; "voz_en_off" es lo que se dice en esa escena; "texto_en_pantalla" ≤ 6 palabras. Ritmo de locución ~2.3 palabras por segundo: la voz en off completa debe caber en la duración. Sin número exterior. Cierre con invitación a agendar visita con Home del Valle. "musica": estilo sugerido (sin nombrar canciones con derechos). "caption": texto para publicar el video con 3–5 hashtags locales. Si anuncio_ingles aplica, "voz_en_off_ingles" es la locución en inglés para el mismo video; si no, cadena vacía.
- VIDEO_YOUTUBE (horizontal 16:9, 90–180 s, recorrido completo para YouTube): la versión larga de la MISMA campaña — mismo público #1, mismo concepto y mensaje clave que el reel, pero con tiempo para contar: llegada a la zona (calle, ambiente de la colonia, sin número exterior), recorrido completo en orden lógico, detalles que el reel no alcanza (materiales, luz, distribución, lo que dicen las observaciones del broker), la zona y su estilo de vida, precio y cierre con invitación a agendar visita con Home del Valle. Gancho en los primeros 10 s (en YouTube se decide ahí si se queda). Tomas pensadas para horizontal: planos abiertos, travellings lentos, gimbal; drone solo como opcional ("si hay drone"). Mismo ritmo de locución ~2.3 palabras/s: la voz en off completa debe caber en la duración. "titulo_youtube" ≤ 100 caracteres con la búsqueda principal (tipo de inmueble + operación + colonia). "descripcion_youtube": 2–3 párrafos para la descripción del video con la palabra clave al inicio, capítulos con marcas de tiempo (00:00 …) que coincidan con las escenas, y llamada a la acción con Home del Valle. "miniatura": idea de la miniatura (qué imagen y texto ≤ 4 palabras). "etiquetas": 8–12 etiquetas de búsqueda. Si anuncio_ingles aplica, "voz_en_off_ingles" es la locución en inglés de este video; si no, cadena vacía.
- Público objetivo: perfiles concretos (quién es, a qué se dedica, cuánto puede pagar, por qué este inmueble y no otro), nunca "personas que buscan un buen hogar". Ordénalos del más probable al menos probable (2 o 3).
- SEO: palabras clave reales de búsqueda local en México (ej. "oficinas en venta Del Valle", "oficina en renta Benito Juárez"), integradas de forma natural en el título del sitio, la meta descripción y el primer párrafo.
- Respeta los límites de caracteres de cada título (cuentan espacios). Título del sitio ≤ 60, meta descripción ≤ 155, Inmuebles24 ≤ 60, EasyBroker ≤ 80, Facebook Marketplace ≤ 100.
- Descripción larga: 900–1,400 caracteres, párrafos cortos: gancho con lo que más le importa al público #1 → espacios y características → ubicación y entorno (solo lo que sea de conocimiento general de la colonia) → condiciones (precio, mantenimiento si viene) → llamada a la acción para agendar visita con Home del Valle.
- Las OBSERVACIONES DEL BROKER son de quien conoce el inmueble en persona: mandan sobre los datos del CRM y sobre la descripción actual. Si contradicen un dato (ej. año de construcción), sigue las observaciones y no menciones el dato contradicho.
- Nunca presentes como obra nueva, "a estrenar", preventa ni "de reciente construcción" un inmueble con años: uno antiguo remodelado o restaurado se vende como lo que es (casa antigua restaurada, remodelada al 100%), y su carácter original (techos altos, arquitectura de época) es un atributo, no un defecto. "Quedó como nueva" solo si el broker lo dice así; di qué se renovó (estructura, cimentación, instalaciones, cocina…) con lo que te den.
- Potencial de ampliación (otro nivel, techar una terraza): preséntalo como posibilidad. Si viene el uso de suelo de SEDUVI, usa sus niveles permitidos; siempre "sujeto a licencia de construcción", sin prometer.
- Si te dan rendimiento bruto o comparación con el mercado, úsalos con cuidado y solo como dato de referencia, sin prometer rentas.
SYS;
    }

    private function prompt(Property $p, array $d, ?string $notas = null, string $evidencia = '', ?string $investigacion = null): string
    {
        $fmt = fn ($v) => $v !== null && $v !== '' ? $v : 'no capturado';
        $amen = collect((array) ($p->amenities ?? []))->filter()->implode(', ');
        $sd = $p->developmentProfile?->seduvi_data;
        $f = ($sd['encontrado'] ?? false) ? $sd['ficha'] : null;
        $calle = \App\Support\FichaPredioData::calleSinNumero($p->address);

        $hechos = [
            'Operación'           => $d['operacion'] ?? $p->operation_label,
            'Tipo'                => $p->property_type_label,
            'Precio'              => $p->price ? '$' . number_format((float) $p->price) . ' ' . ($p->currency ?: 'MXN') . (($d['operacion'] ?? '') === 'renta' ? ' al mes' : '') : 'no capturado',
            'Calle y colonia'     => trim(($calle ?: '') . ', ' . ($p->colony ?: $p->marketColonia?->name ?: '')),
            'm² de construcción'  => $fmt($p->construction_area ? (float) $p->construction_area : null),
            'm² totales'          => $fmt($p->area ? (float) $p->area : null),
            'm² de terreno'       => $fmt($p->lot_area ? (float) $p->lot_area : null),
            'Recámaras'           => $fmt($p->bedrooms),
            'Baños / medios baños' => $fmt($p->bathrooms) . ' / ' . $fmt($p->half_bathrooms),
            'Estacionamientos'    => $fmt($p->parking),
            'Niveles'             => $fmt($p->floors),
            'Año de construcción' => $fmt($p->year_built),
            'Mantenimiento mensual' => $p->maintenance_fee ? '$' . number_format((float) $p->maintenance_fee) : 'no capturado',
            'Amueblado'           => $fmt($p->furnished),
            'Amenidades'          => $amen ?: 'no capturadas',
            'Uso de suelo (SEDUVI)' => $f ? trim(($f['uso'] ?? '') . ' ' . ($f['niveles'] ? $f['niveles'] . ' niveles' : '')) : 'no consultado',
            'Fotos disponibles'   => (string) ($d['fotos'] ?? 0),
        ];
        $mercado = !empty($d['mercado'])
            ? "Observatorio HDV de la colonia ({$d['mercado']['periodo']}): \$" . number_format($d['mercado']['bajo']) . '–$' . number_format($d['mercado']['alto']) . '/m², promedio $' . number_format($d['mercado']['promedio']) . '/m². Este inmueble: $' . number_format((float) $d['precio_m2']) . '/m². ' . ($d['semaforo']['texto'] ?? '')
            : 'Sin dato del Observatorio para este tipo de inmueble en la colonia.';
        $hermana = !empty($d['hermana'])
            ? "El mismo inmueble también se ofrece en {$d['hermana']['operacion']} a \$" . number_format($d['hermana']['precio']) . '.' . (!empty($d['rendimiento_bruto']) ? " Rendimiento bruto anual (renta × 12 / precio de venta): {$d['rendimiento_bruto']}%." : '')
            : 'Solo se ofrece en esta operación.';

        $lineas = collect($hechos)->map(fn ($v, $k) => "- {$k}: {$v}")->implode("\n");
        $desc = trim(strip_tags((string) $p->description));

        $inv = trim((string) $investigacion) ?: 'No disponible (la búsqueda web falló o no se hizo): usa tu conocimiento general de la colonia, con cautela.';
        $notas = trim((string) $notas);
        $obs = $notas !== ''
            ? "OBSERVACIONES DEL BROKER (prioridad sobre todo lo demás):\n\"\"\"{$notas}\"\"\"\n\n"
            : '';

        return <<<TXT
{$obs}HECHOS DEL INMUEBLE (del CRM):
{$lineas}

MERCADO: {$mercado}
OTRA OPERACIÓN: {$hermana}
DESEMPEÑO: {$d['dias_en_mercado']} días en el CRM, {$d['vistas_30d']} vistas en el sitio en 30 días, {$d['interesados']} interesados registrados.

QUIÉN HA LLEGADO A ESTE INMUEBLE Y A LA COLONIA (CRM de Home del Valle, datos reales):
{$evidencia}

INVESTIGACIÓN DE MERCADO (búsqueda web hecha hace un momento para este inmueble):
{$inv}

DESCRIPCIÓN ACTUAL DEL ANUNCIO (puede tener datos útiles; corrige errores y no copies exageraciones):
"""{$desc}"""

Entrega la estrategia completa en el formato JSON pedido.
TXT;
    }

    public static function esquema(): array
    {
        $str = ['type' => 'string'];
        $lista = ['type' => 'array', 'items' => $str];
        $obj = fn (array $props) => ['type' => 'object', 'properties' => $props, 'required' => array_keys($props), 'additionalProperties' => false];

        return $obj([
            'posicionamiento' => $str,
            'personas' => ['type' => 'array', 'items' => $obj([
                'nombre'        => $str,
                'perfil'        => $str,
                'por_que_este'  => $str,
                'presupuesto'   => $str,
                'objeciones'    => ['type' => 'array', 'items' => $obj(['objecion' => $str, 'respuesta' => $str])],
                'canales'       => $lista,
                'mensaje_clave' => $str,
            ])],
            'palabras_clave' => $lista,
            'titulos' => $obj([
                'sitio_seo' => $str, 'meta_descripcion' => $str, 'inmuebles24' => $str,
                'easybroker' => $str, 'facebook_marketplace' => $str,
            ]),
            'descripcion_larga' => $str,
            'descripcion_corta' => $str,
            'puntos_clave'      => $lista,
            'llamada_accion'    => $str,
            'comentario_precio' => $str,
            'por_confirmar'     => $lista,
            'anuncio_ingles'    => $obj(['aplica' => ['type' => 'boolean'], 'titulo' => $str, 'descripcion' => $str]),
            'video'             => $obj([
                'concepto'            => $str,
                'formato'             => $str,
                'duracion_segundos'   => ['type' => 'integer'],
                'escenas'             => ['type' => 'array', 'items' => $obj([
                    'segundos' => $str, 'toma' => $str, 'voz_en_off' => $str, 'texto_en_pantalla' => $str,
                ])],
                'voz_en_off_completa' => $str,
                'musica'              => $str,
                'voz_en_off_ingles'   => $str,
                'caption'             => $str,
            ]),
            'video_youtube'     => $obj([
                'concepto'            => $str,
                'duracion_segundos'   => ['type' => 'integer'],
                'escenas'             => ['type' => 'array', 'items' => $obj([
                    'segundos' => $str, 'toma' => $str, 'voz_en_off' => $str, 'texto_en_pantalla' => $str,
                ])],
                'voz_en_off_completa' => $str,
                'musica'              => $str,
                'voz_en_off_ingles'   => $str,
                'titulo_youtube'      => $str,
                'descripcion_youtube' => $str,
                'miniatura'           => $str,
                'etiquetas'           => $lista,
            ]),
        ]);
    }
}
