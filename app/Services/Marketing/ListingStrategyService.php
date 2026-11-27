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
            $raw = $this->ai->agent('marketing.listing', $this->prompt($p, $s->diagnosis ?? [], $s->broker_notes), $this->system(), [
                'json_schema' => self::esquema(),
                'effort'      => 'medium',
                'timeout'     => 280,
            ]);
            $json = json_decode($raw, true);
            if (!is_array($json) || empty($json['titulos'])) {
                throw new \RuntimeException('La respuesta de la IA no vino en el formato esperado.');
            }
            $json['excedidos'] = self::excedidos($json['titulos']);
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

    private function system(): string
    {
        return <<<SYS
Eres el estratega de marketing inmobiliario de Home del Valle, firma boutique de Benito Juárez, CDMX (Del Valle, Narvarte, Nápoles, Portales, Xoco). Llevas 15 años posicionando inmuebles en portales mexicanos (Inmuebles24, EasyBroker, Facebook Marketplace) y en Google.

Tu trabajo: con los HECHOS que te da el CRM, decide a quién va dirigido el inmueble y escribe el anuncio que mejor convierte con ese público.

Reglas no negociables:
- Usa SOLO los datos que te dan. Si un dato no viene (m², estacionamientos, amenidades, cuota, uso de suelo…), NO lo afirmes: agrégalo a "por_confirmar". Nunca inventes cifras, distancias ni amenidades.
- Nunca escribas el número exterior ni la dirección exacta: calle y colonia como máximo.
- Español de México, de "tú" en redes y neutro-profesional en portales. Tono de la marca: técnico pero cercano, preciso, sin exageraciones ni mayúsculas gritonas, sin emojis en portales. Nada de "¡OPORTUNIDAD ÚNICA!" ni "no te lo pierdas".
- Público objetivo: perfiles concretos (quién es, a qué se dedica, cuánto puede pagar, por qué este inmueble y no otro), nunca "personas que buscan un buen hogar". Ordénalos del más probable al menos probable (2 o 3).
- SEO: palabras clave reales de búsqueda local en México (ej. "oficinas en venta Del Valle", "oficina en renta Benito Juárez"), integradas de forma natural en el título del sitio, la meta descripción y el primer párrafo.
- Respeta los límites de caracteres de cada título (cuentan espacios). Título del sitio ≤ 60, meta descripción ≤ 155, Inmuebles24 ≤ 60, EasyBroker ≤ 80, Facebook Marketplace ≤ 100.
- Descripción larga: 900–1,400 caracteres, párrafos cortos: gancho con lo que más le importa al público #1 → espacios y características → ubicación y entorno (solo lo que sea de conocimiento general de la colonia) → condiciones (precio, mantenimiento si viene) → llamada a la acción para agendar visita con Home del Valle.
- Las OBSERVACIONES DEL BROKER son de quien conoce el inmueble en persona: mandan sobre los datos del CRM y sobre la descripción actual. Si contradicen un dato (ej. año de construcción), sigue las observaciones y no menciones el dato contradicho.
- No llames "nuevo", "a estrenar" ni "de reciente construcción" a un inmueble salvo que las observaciones lo digan. Uno con años que se remodeló es "remodelado" (di qué se renovó si lo sabes), nunca "nuevo".
- Si te dan rendimiento bruto o comparación con el mercado, úsalos con cuidado y solo como dato de referencia, sin prometer rentas.
SYS;
    }

    private function prompt(Property $p, array $d, ?string $notas = null): string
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
        ]);
    }
}
