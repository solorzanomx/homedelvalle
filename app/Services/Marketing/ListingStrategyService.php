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
            // Valuación v3: el dato publicado de su zona (antes la tabla vieja por colonia, que contradecía /precios)
            $zid = \App\Models\MarketColonia::whereKey($p->market_colonia_id)->value('market_zone_id');
            $snap = $zid ? \App\Services\Market\PrecioMercado::oficial($zid, $renta ? 'rent' : 'sale', $tipoMercado,
                \App\Services\Market\PrecioMercado::categoria($p->year_built ? max(0, now()->year - (int) $p->year_built) : null)) : null;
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
            'desarrollo'      => $this->potencialDesarrollo($p),
            'hermana'         => $hermana ? ['id' => $hermana->id, 'operacion' => $hermana->operation_label, 'precio' => (float) $hermana->price, 'status' => $hermana->status] : null,
        ];
    }

    // ─────────────────────── Potencial para constructoras ───────────────────────

    /** Tipos que pueden venderse como predio a una constructora (un solo dueño del terreno). */
    public const TIPOS_PREDIO = ['House', 'Land', 'Building', 'Warehouse'];

    /**
     * ¿Sirve para constructora? Usa los mismos números que la ficha técnica (FichaPredioData):
     * zonificación, viviendas por Norma 11, construcción máxima contra la existente, incidencia.
     * null = no aplica (depto, casa en condominio, unidad de un condominio).
     */
    public function potencialDesarrollo(Property $p): ?array
    {
        if (!in_array($p->property_type, self::TIPOS_PREDIO, true)) {
            return null;
        }
        $sd = $p->developmentProfile?->seduvi_data;
        if (!($sd['encontrado'] ?? false)) {
            return ['nivel' => 'sin_datos', 'texto' => 'Sin uso de suelo consultado: trae SEDUVI en la tarjeta "SEDUVI y catastro" o en Perfil técnico para saber si le sirve a una constructora (zonificación, viviendas permitidas, construcción máxima).'];
        }
        if (!empty($sd['unidad']) || (!empty($sd['unidades']) && $p->property_type !== 'Building')) {
            return null; // es una unidad dentro de un condominio: el predio no es de un solo dueño
        }
        try {
            $f = \App\Support\FichaPredioData::build($p);
        } catch (\Throwable $e) {
            Log::warning('ListingStrategyService: ficha de predio falló', ['property_id' => $p->id, 'error' => $e->getMessage()]);
            return null;
        }
        return self::evaluarPotencial($f, $p->property_type);
    }

    /** Clasifica el potencial con los números de FichaPredioData (puro, para poder probarlo). */
    public static function evaluarPotencial(array $f, string $tipo): array
    {
        $viv = (int) ($f['viviendas'] ?? 0);
        $max = (float) ($f['construible'] ?? 0);
        $hoy = (float) ($f['construccion_existente'] ?? 0);
        $multiplo = ($max > 0 && $hoy > 0) ? round($max / $hoy, 1) : null;

        $nivel = match (true) {
            $tipo === 'Land' && ($viv >= 2 || $max > 0) => 'alto',
            $viv >= 4 || ($multiplo !== null && $multiplo >= 1.8) => 'alto',
            $viv >= 2 || ($multiplo !== null && $multiplo >= 1.3) => 'medio',
            default => 'bajo',
        };
        $n = fn ($v) => number_format((float) $v);
        $partes = array_filter([
            $f['clave'] ?? null,
            $viv ? "{$viv} viviendas permitidas" : null,
            $max ? 'hasta ' . $n($max) . ' m² de construcción' : null,
            $hoy ? 'hoy ' . $n($hoy) . ' m²' . ($multiplo ? " ({$multiplo}×)" : '') : null,
        ]);
        $texto = match ($nivel) {
            'alto'  => 'Potencial alto para constructora: ',
            'medio' => 'Potencial medio para constructora: ',
            default => 'Poco potencial para constructora: ',
        } . implode(' · ', $partes) . '.';

        return [
            'nivel'      => $nivel,
            'texto'      => $texto,
            'clave'      => $f['clave'] ?? null,
            'terreno'    => $f['terreno'] ?? null,
            'frente'     => $f['frente'] ?? null,
            'fondo'      => $f['fondo'] ?? null,
            'viviendas'  => $viv ?: null,
            'construible' => $max ?: null,
            'vendibles'  => $f['vendibles'] ?? null,
            'm2_por_unidad' => $f['m2_por_unidad'] ?? null,
            'existente'  => $hoy ?: null,
            'anio'       => $f['anio_existente'] ?? null,
            'multiplo'   => $multiplo,
            'precio_m2_terreno' => $f['precio_m2_terreno'] ?? null,
            'incidencia' => $f['incidencia'] ?? null,
            'incidencia_pct' => $f['incidencia_pct'] ?? null,
            'precio_venta_m2' => $f['precio_venta_m2'] ?? null,
            'precio_venta_fuente' => $f['precio_venta_fuente'] ?? null,
            'esquemas'   => $f['esquemas'] ?? [],
        ];
    }

    /** Bloque del prompt con los números del predio. Sin nombres ni dirección. */
    public static function bloqueDesarrollo(?array $dv, int $constructoras = 0): string
    {
        if (!$dv) {
            return 'No aplica (no es un predio de un solo dueño: departamento, casa en condominio o unidad de condominio).';
        }
        if ($dv['nivel'] === 'sin_datos') {
            return 'Uso de suelo NO consultado. Si las observaciones del broker dicen que es para constructores o desarrollo, enfoca así, pero no afirmes zonificación, niveles ni viviendas: van a "por_confirmar".';
        }
        $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : 'no capturado';
        $l = [
            "- Evaluación de Home del Valle: {$dv['texto']}",
            '- Zonificación SEDUVI: ' . ($dv['clave'] ?: 'no disponible'),
            '- Terreno: ' . $n($dv['terreno']) . ' m²; frente: ' . ($dv['frente'] ? $dv['frente'] . ' m' : 'no capturado') . '; fondo: ' . ($dv['fondo'] ? $dv['fondo'] . ' m' : 'no capturado'),
            '- Viviendas permitidas (Norma 11): ' . ($dv['viviendas'] ?: 'no calculado') . '; construcción máxima: ' . $n($dv['construible']) . ' m²; vendibles aprox.: ' . $n($dv['vendibles']) . ' m²' . ($dv['m2_por_unidad'] ? " (~{$dv['m2_por_unidad']} m² por vivienda)" : ''),
            '- Construcción existente: ' . $n($dv['existente']) . ' m²' . ($dv['anio'] ? " (año {$dv['anio']})" : ''),
            '- Precio por m² de terreno: $' . $n($dv['precio_m2_terreno']) . '; incidencia: $' . $n($dv['incidencia']) . ' por m² vendible'
                . ($dv['incidencia_pct'] ? " ({$dv['incidencia_pct']}% del precio de venta de obra nueva de \$" . $n($dv['precio_venta_m2']) . "/m², fuente: {$dv['precio_venta_fuente']})" : ''),
            '- Esquemas que acepta el dueño: ' . ($dv['esquemas'] ? implode(', ', $dv['esquemas']) : 'no capturados'),
            "- Contactos de constructoras/desarrolladoras en la cartera de Home del Valle que buscan en esta zona y presupuesto: {$constructoras}",
        ];
        return implode("\n", $l);
    }

    /**
     * Contactos de la cartera de constructoras (DeveloperContact) activos cuya zona de interés
     * incluye la colonia (o la alcaldía, o no tiene zona) y cuyo presupuesto alcanza.
     */
    public function constructorasQueEncajan(Property $p, int $max = 15)
    {
        if (!in_array($p->property_type, self::TIPOS_PREDIO, true) || !\Illuminate\Support\Facades\Schema::hasTable('developer_contacts')) {
            return collect();
        }
        $norm = fn ($t) => Str::lower(Str::ascii(trim((string) $t)));
        $colonia = $norm($p->colony ?: $p->marketColonia?->name);
        $precio = (float) $p->price;

        return \App\Models\DeveloperContact::with('developerCompany')
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('developer_company_id')->orWhereHas('developerCompany', fn ($c) => $c->where('status', 'active')))
            ->when($precio > 0, fn ($q) => $q
                ->where(fn ($w) => $w->whereNull('budget_max')->orWhere('budget_max', 0)->orWhere('budget_max', '>=', $precio * 0.85))
                ->where(fn ($w) => $w->whereNull('budget_min')->orWhere('budget_min', '<=', $precio * 1.15)))
            ->latest('id')->limit(300)->get()
            ->filter(function ($c) use ($norm, $colonia) {
                $zonas = array_filter(array_map($norm, (array) ($c->interest_zones ?? [])));
                if (!$zonas) return true;
                foreach ($zonas as $z) {
                    if (in_array($z, ['benito juarez', 'bj', 'cdmx', 'todas', 'cualquiera'], true)) return true;
                    if ($colonia && (str_contains($colonia, $z) || str_contains($z, $colonia))) return true;
                }
                return false;
            })
            ->take($max)->values();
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

            $bloqueDesarrollo = self::bloqueDesarrollo($this->potencialDesarrollo($p), $this->constructorasQueEncajan($p)->count());
            $prompt = $this->prompt($p, $s->diagnosis ?? [], $s->broker_notes, $evidencia, $inv['texto'] ?? null, $bloqueDesarrollo);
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
            $enf = Str::lower(trim((string) ($json['desarrollo']['enfoque'] ?? '')));
            $json['desarrollo']['enfoque'] = in_array($enf, ['constructores', 'ambos', 'usuario_final'], true) ? $enf : (!empty($json['desarrollo']['aplica']) ? 'ambos' : 'usuario_final');
            if (!empty($json['desarrollo']['aplica'])) {
                try {
                    $json['desarrollo'] += $this->paqueteConstructoras($p, $json, $bloqueDesarrollo, $s->broker_notes, $inv['texto'] ?? null);
                } catch (\Throwable $e) {
                    Log::warning('ListingStrategyService: paquete constructoras falló', ['property_id' => $p->id, 'error' => $e->getMessage()]);
                    $json['desarrollo']['error'] = Str::limit($e->getMessage(), 300);
                }
            }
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

        // Si el predio le puede servir a una constructora, investigar también ese mercado
        $dv = $d['desarrollo'] ?? null;
        $extraDesarrollo = '';
        $palabras = 600;
        if (in_array($dv['nivel'] ?? null, ['alto', 'medio'], true)) {
            $palabras = 800;
            $m2 .= ($dv['terreno'] ?? null) ? ', ' . number_format((float) $dv['terreno'], 2) . ' m² de terreno' : '';
            $m2 .= ($dv['clave'] ?? null) ? ", zonificación {$dv['clave']}" : '';
            $m2 .= ($dv['frente'] ?? null) ? ", frente {$dv['frente']} m" : '';
            $extraDesarrollo = "\n6. El predio tiene potencial para constructora ({$dv['texto']}). Investiga ese mercado en {$colonia}: proyectos de vivienda nueva recientes o en preventa (cuántas unidades, tamaño, precio por m²), terrenos o casas para demoler en venta y su precio por m² de terreno, qué tipo de desarrolladores están activos en la zona (boutique, medianos, fondos) y qué buscan en un predio. Sin datos de contacto de personas.";
        }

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
5. Tres conclusiones accionables para el anuncio.{$extraDesarrollo}
Máximo {$palabras} palabras. No inventes cifras: si no encuentras algo, dilo.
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
- VIDEO (reel vertical 9:16 de 45–60 s para Instagram/Facebook/TikTok y YouTube Shorts): misma campaña que el anuncio — mismo público #1, mismo posicionamiento y mismo mensaje clave, para que toda la promoción sea congruente. Gancho en los primeros 3 segundos con lo que más le importa al público #1 (si el enfoque es "constructores", el potencial del predio). Escenas en orden de recorrido: en "toma" di qué filmar y cómo (plano, movimiento), solo espacios y detalles que existan según los hechos y las observaciones; "voz_en_off" es lo que se dice en esa escena; "texto_en_pantalla" ≤ 6 palabras. Ritmo de locución ~2.3 palabras por segundo: la voz en off completa debe caber en la duración. Sin número exterior. Cierre con invitación a agendar visita con Home del Valle. "musica": estilo sugerido (sin nombrar canciones con derechos). "caption": texto para publicar el video con 3–5 hashtags locales. Si anuncio_ingles aplica, "voz_en_off_ingles" es la locución en inglés para el mismo video; si no, cadena vacía.
- VIDEO_YOUTUBE (horizontal 16:9, 90–180 s, recorrido completo para YouTube): la versión larga de la MISMA campaña — mismo público #1, mismo concepto y mensaje clave que el reel, pero con tiempo para contar: llegada a la zona (calle, ambiente de la colonia, sin número exterior), recorrido completo en orden lógico, detalles que el reel no alcanza (materiales, luz, distribución, lo que dicen las observaciones del broker), la zona y su estilo de vida, precio y cierre con invitación a agendar visita con Home del Valle. Gancho en los primeros 10 s (en YouTube se decide ahí si se queda). Tomas pensadas para horizontal: planos abiertos, travellings lentos, gimbal; drone solo como opcional ("si hay drone"). Mismo ritmo de locución ~2.3 palabras/s: la voz en off completa debe caber en la duración. "titulo_youtube" ≤ 100 caracteres con la búsqueda principal (tipo de inmueble + operación + colonia). "descripcion_youtube": 2–3 párrafos para la descripción del video con la palabra clave al inicio, capítulos con marcas de tiempo (00:00 …) que coincidan con las escenas, y llamada a la acción con Home del Valle. "miniatura": idea de la miniatura (qué imagen y texto ≤ 4 palabras). "etiquetas": 8–12 etiquetas de búsqueda. Si anuncio_ingles aplica, "voz_en_off_ingles" es la locución en inglés de este video; si no, cadena vacía.
- DESARROLLO (el negocio #1 de Home del Valle es vender predios a su cartera de constructoras y desarrolladoras): decide primero "desarrollo" con el bloque POTENCIAL PARA CONSTRUCTORA, las observaciones y la investigación. "enfoque":
  · "constructores": el valor está en el terreno, no en la construcción (terreno; potencial alto; casa antigua cuyo valor como casa queda por debajo de su valor como predio; o el broker dice que es para constructores). Entonces los perfiles (personas) son tipos de desarrollador (ej. desarrollador boutique de 5–15 departamentos en Benito Juárez, constructora mediana, inversionista que aporta el terreno en permuta) con sus objeciones reales (precio por m² de terreno, frente, demolición, trámites, tiempos). Títulos y descripción presentan el PREDIO ("casa para desarrollo", "terreno en venta con uso H 4/20, hasta 7 viviendas"): normativa, m², viviendas, ubicación; los acabados casi no importan. El reel y el video de YouTube enseñan el terreno y su potencial: frente y calle, fondo, entorno y edificios nuevos alrededor, altura permitida (si hay drone, toma aérea) y los números en pantalla (zonificación, m² de terreno, viviendas, construcción máxima); nada de recorrido por recámaras. anuncio_ingles solo si hay evidencia de inversionista extranjero.
  · "ambos": se puede vender a usuario final pero también tiene potencial. El anuncio va para el público #1 según la evidencia; el paquete para constructoras se hace aparte.
  · "usuario_final": sin potencial relevante.
  "aplica" = true con "constructores" o "ambos". "por_que": en qué números y evidencia te basas (2–3 frases).
  · Con enfoque "constructores", los textos siguen las reglas de la ficha técnica: NUNCA ROI, utilidad, valor residual, veredicto ni precio de oferta sugerido (es análisis interno; el constructor hace sus números). Normativa siempre "según SEDUVI, sujeto a certificado de zonificación y licencias"; no inventes normas.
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

    private function systemConstructoras(): string
    {
        return <<<SYS
Eres el broker de predios de Home del Valle (Benito Juárez, CDMX). Su negocio #1 es vender casas y terrenos a su cartera de constructoras y desarrolladoras. Escribes el paquete con el que el broker ofrece este predio a esa cartera, congruente con la estrategia del anuncio que ya se decidió (mismo posicionamiento y números).

Reglas no negociables:
- Usa SOLO los números que te dan (SEDUVI, catastro, precio, cálculos de Home del Valle). Lo que no venga, no lo afirmes.
- Como la ficha técnica para constructoras: NUNCA ROI, utilidad, valor residual, veredicto ni precio de oferta sugerido (es análisis interno; el constructor hace sus números). Sí: zonificación, terreno, frente, viviendas permitidas, construcción máxima, precio, precio por m² de terreno e incidencia por m² vendible.
- Nunca número exterior ni dirección exacta: calle y colonia como máximo ("ubicación exacta en la visita").
- Normativa: "según SEDUVI, sujeto a certificado único de zonificación y licencias". No inventes normas ni trámites.
- Tono: profesional y directo, de usted, sin exageraciones ni mayúsculas gritonas.

Entrega:
- producto_sugerido: qué se podría construir con los datos (viviendas y m² aproximados por vivienda, niveles); sin cifras de venta ni utilidad.
- argumentos: 3–6, con números (ubicación, normativa, frente, incidencia, demanda de la zona según la investigación).
- objeciones: 3–5 que pondría una constructora (precio por m² de terreno, frente, demolición, inquilinos/ocupación, sucesión o escrituras, tiempos) con la respuesta del broker; si un dato no se conoce, la respuesta es confirmarlo.
- titulo_predio: ≤ 60 caracteres, para publicarlo como terreno en Inmuebles24/EasyBroker.
- descripcion_predio: 700–1,100 caracteres para portales y para acompañar la ficha.
- mensaje_whatsapp: ≤ 600 caracteres, para mandar a un contacto de la cartera junto con la ficha técnica en PDF.
- correo_asunto y correo_cuerpo: para enviar la ficha técnica por correo.
- siguientes_pasos: 3–6 acciones concretas en el CRM (completar frente/fondo en Perfil técnico, generar y enviar la Ficha técnica, pedir certificado único de zonificación, confirmar con el dueño los esquemas contado/permuta/asociación, revisar escrituras/predial…), solo las que falten según los datos.
SYS;
    }

    /** 2.ª llamada: paquete para constructoras, a partir de lo que ya decidió la estrategia. */
    public function paqueteConstructoras(Property $p, array $json, string $bloque, ?string $notas, ?string $investigacion): array
    {
        $personas = collect($json['personas'] ?? [])->map(fn ($x) => "- {$x['nombre']}: {$x['mensaje_clave']}")->implode("\n");
        $notas = trim((string) $notas) ?: 'ninguna';
        $inv = trim((string) $investigacion) ?: 'No disponible.';
        $colonia = $p->colony ?: $p->marketColonia?->name;
        $calle = \App\Support\FichaPredioData::calleSinNumero($p->address);
        $prompt = <<<TXT
PREDIO: {$p->property_type_label} en {$calle}, {$colonia}. Precio: \${$this->miles($p->price)} {$p->currency}.

POTENCIAL PARA CONSTRUCTORA (SEDUVI + catastro, cálculo de Home del Valle):
{$bloque}

OBSERVACIONES DEL BROKER: {$notas}

ESTRATEGIA YA DECIDIDA (sé congruente):
- Enfoque: {$json['desarrollo']['enfoque']} — {$json['desarrollo']['por_que']}
- Posicionamiento: {$json['posicionamiento']}
- Perfiles:
{$personas}

INVESTIGACIÓN DE MERCADO:
{$inv}

Entrega el paquete para constructoras en el formato JSON pedido.
TXT;
        $raw = $this->ai->agent('marketing.listing', $prompt, $this->systemConstructoras(), [
            'json_schema' => self::esquemaConstructoras(),
            'effort'      => 'medium',
            'timeout'     => 200,
        ]);
        $out = json_decode($raw, true);
        if (!is_array($out) || !isset($out['mensaje_whatsapp'])) {
            throw new \RuntimeException('El paquete para constructoras no vino en el formato esperado.');
        }
        return $out;
    }

    private function miles($v): string
    {
        return $v ? number_format((float) $v) : 'no capturado';
    }

    private function prompt(Property $p, array $d, ?string $notas = null, string $evidencia = '', ?string $investigacion = null, string $desarrollo = ''): string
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

POTENCIAL PARA CONSTRUCTORA (SEDUVI + catastro, cálculo de Home del Valle):
{$desarrollo}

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
        // Estructuras repetidas como $defs compartidos (reduce la gramática compilada).
        $objeciones = ['type' => 'array', 'items' => ['$ref' => '#/$defs/objecion']];
        $escenas = ['type' => 'array', 'items' => ['$ref' => '#/$defs/escena']];

        // OJO: este esquema está en el límite de tamaño de gramática de structured outputs (400 "compiled grammar
        // is too large", 2026-11-27): ni un enum cabe. Lo de constructoras va en una 2.ª llamada
        // (esquemaConstructoras). Antes de agregar campos aquí, pruébalo contra la API.
        $schema = $obj([
            // Primero: decide el enfoque (constructores / ambos / usuario final) antes de escribir lo demás
            'desarrollo' => $obj([
                'aplica'  => ['type' => 'boolean'],
                'enfoque' => $str, // constructores | ambos | usuario_final (sin enum: no cabe en la gramática; se normaliza en generar())
                'por_que' => $str,
            ]),
            'posicionamiento' => $str,
            'personas' => ['type' => 'array', 'items' => $obj([
                'nombre'        => $str,
                'perfil'        => $str,
                'por_que_este'  => $str,
                'presupuesto'   => $str,
                'objeciones'    => $objeciones,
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
                'escenas'             => $escenas,
                'voz_en_off_completa' => $str,
                'musica'              => $str,
                'voz_en_off_ingles'   => $str,
                'caption'             => $str,
            ]),
            'video_youtube'     => $obj([
                'concepto'            => $str,
                'duracion_segundos'   => ['type' => 'integer'],
                'escenas'             => $escenas,
                'voz_en_off_completa' => $str,
                'musica'              => $str,
                'voz_en_off_ingles'   => $str,
                'titulo_youtube'      => $str,
                'descripcion_youtube' => $str,
                'miniatura'           => $str,
                'etiquetas'           => $lista,
            ]),
        ]);
        $schema['$defs'] = [
            'objecion' => $obj(['objecion' => $str, 'respuesta' => $str]),
            'escena'   => $obj(['segundos' => $str, 'toma' => $str, 'voz_en_off' => $str, 'texto_en_pantalla' => $str]),
        ];
        return $schema;
    }

    /** 2.ª llamada (solo si desarrollo.aplica): paquete para la cartera de constructoras. */
    public static function esquemaConstructoras(): array
    {
        $str = ['type' => 'string'];
        $lista = ['type' => 'array', 'items' => $str];
        $obj = fn (array $props) => ['type' => 'object', 'properties' => $props, 'required' => array_keys($props), 'additionalProperties' => false];

        return $obj([
            'producto_sugerido'  => $str,
            'argumentos'         => $lista,
            'objeciones'         => ['type' => 'array', 'items' => $obj(['objecion' => $str, 'respuesta' => $str])],
            'titulo_predio'      => $str,
            'descripcion_predio' => $str,
            'mensaje_whatsapp'   => $str,
            'correo_asunto'      => $str,
            'correo_cuerpo'      => $str,
            'siguientes_pasos'   => $lista,
        ]);
    }
}
