<?php
/**
 * Datos de la Opinión de Valor que comparten la portada (_pdf_portada) y el cuerpo (pdf.blade.php).
 * Se incluye con include() para que las variables queden en el ámbito de la vista (igual que pdf/_brand_data.php).
 * Rediseño 2026-12-15: el documento se arma en App\Support\OpinionValorPdf (portada + cuerpo con encabezado y pie
 * de página de Chrome). Aquí solo se calculan datos; nada de presentación.
 *
 * Requiere: $valuation (PropertyValuation con property, colonia.zone, adjustments).
 */
// ─── Config ──────────────────────────────────────────────────────────────────
$siteName = 'Home del Valle';
$siteUrl  = 'www.homedelvalle.mx';
$folio    = 'OV-' . str_pad($valuation->id, 5, '0', STR_PAD_LEFT);
$today    = now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
$validity = now()->addDays(90)->locale('es')->isoFormat('D [de] MMMM [de] YYYY');

// Alias a los nombres ya usados en todo este archivo, para no tocar cada
// sitio donde se leen — la identidad de marca (logo/fuente) ahora vive en
// pdf/_brand_data.php, compartida con Presentación y Propuesta de Servicios.
include(resource_path('views/pdf/_brand_data.php'));
$logoSrc      = $brandLogoSrc;
$logoSrcLight = $brandLogoSrcLight;
$b64Inter     = $brandFontB64;

// ─── Contact ──────────────────────────────────────────────────────────────────
$contactPhone = $siteSetting?->contact_phone ?? $siteSetting?->whatsapp_number ?? '';
$contactEmail = $siteSetting?->contact_email ?? '';

// ─── Valuation data ───────────────────────────────────────────────────────────
$colonia    = $valuation->colonia?->name ?? $valuation->input_colonia_raw ?? '—';
$zone       = $valuation->colonia?->zone?->name ?? 'Benito Juárez';
$typeLabel  = $valuation->type_label;
$ageLabel   = match($valuation->age_category) {
    'new'  => 'Nuevo · 0–5 años',
    'mid'  => 'Seminuevo · 6–20 años',
    'old'  => 'Antiguo · +20 años',
    default => $valuation->age_category ?? '—',
};

// Dirección concreta: input_address > property->address > fallback descriptivo
$address = $valuation->input_address
    ?? ($valuation->property?->address
        ? ($valuation->property->address . ($valuation->property->city ? ', ' . $valuation->property->city : ''))
        : null);

// Lo que se muestra grande en el header (siempre hay algo), primera letra mayúscula
$addressDisplay = ucfirst($address ?? ($typeLabel . ' en ' . $colonia . ', ' . $zone . ', CDMX'));
// Subtítulo solo cuando hay dirección real (para no duplicar info)
$addressSubline = $address ? ($typeLabel . '  ·  ' . $colonia . '  ·  ' . $zone . ', Benito Juárez, CDMX') : null;

// Nombre del propietario, si la valuación ya está ligada a un cliente —
// misma frase ("Preparada para...") que ya usa Presentación, para que el
// tono sea el mismo entre los 2 documentos que llegan al propietario.
$propietarioNombre = $valuation->property?->owner?->name ?? null;

$diagLabel  = $valuation->diagnosis_label;
$diagBorder = match($valuation->diagnosis) {
    'on_market'    => '#93C5FD',
    'above_market' => '#FDE047',
    'opportunity'  => '#86EFAC',
    default        => '#D1D5DB',
};

$n    = $valuation->ai_narrative ?? [];
$low  = (float)($valuation->total_value_low  ?? 0);
$mid  = (float)($valuation->total_value_mid  ?? 0);
$high = (float)($valuation->total_value_high ?? 0);
// Precio de presentación AUTORIZADO manda sobre el calculado (2026-12-17, OV-00033: se autorizaba un precio y el PDF seguía con el del sistema)
$sug  = (float)($valuation->final_price ?? $valuation->suggested_list_price ?? 0);
$autorizado = $valuation->price_override && $valuation->price_override_authorized;
if ($autorizado) {
    $sist = '$' . number_format((float) $valuation->suggested_list_price);
    // La recomendación de la IA se escribió con el precio del sistema: se cambia por la del asesor
    $n['recommendation'] = trim((string) $valuation->price_override_notes) !== ''
        ? 'Publicar en $' . number_format($sug) . '. ' . trim((string) $valuation->price_override_notes)
        : 'Publicar en $' . number_format($sug) . ' para quedar frente a la mayor cantidad de compradores de la zona desde el primer día.';
    if (! empty($n['key_factors']) && is_array($n['key_factors'])) {
        $n['key_factors'] = array_values(array_filter($n['key_factors'], fn ($f) => ! str_contains((string) $f, $sist)));
    }
}

$rangeMin  = $low  * 0.97;
$rangeMax  = $high * 1.03;
$rangeSpan = $rangeMax - $rangeMin;
$pLow  = $rangeSpan > 0 ? round(($low - $rangeMin) / $rangeSpan * 100) : 25;
$pMid  = $rangeSpan > 0 ? round(($mid - $rangeMin) / $rangeSpan * 100) : 55;
$pHigh = 96; // leave 4% margin so the last dot isn't clipped
$pSug  = $rangeSpan > 0 ? min(94, round(($sug - $rangeMin) / $rangeSpan * 100)) : 72;

$adjTotal  = $valuation->adjustments->isNotEmpty()
    ? round((($valuation->adjusted_price_m2 - $valuation->base_price_m2) / $valuation->base_price_m2) * 100, 1)
    : 0;
$condLabel   = $valuation->condition_label;
$confidLabel = ['high'=>'Alta','medium'=>'Media','low'=>'Baja'][$valuation->confidence] ?? '—';

// ─── Mapa estático ────────────────────────────────────────────────────────────
$mapKey    = config('services.google_maps.key');
// Mismo punto que se muestra en el header del PDF
$mapCenter = $address
    ? urlencode($address . ', Benito Juárez, Ciudad de México, Mexico')
    : urlencode($colonia . ', Benito Juárez, Ciudad de México, Mexico');
$mapZoom   = $address ? 16 : 15;
$mapUrl    = $mapKey
    ? "https://maps.googleapis.com/maps/api/staticmap?center={$mapCenter}&zoom={$mapZoom}&size=560x260&scale=2&maptype=roadmap"
      . "&style=feature:all|element:geometry|color:0xf2f2f2"
      . "&style=feature:road|element:geometry|color:0xffffff"
      . "&style=feature:road.arterial|element:geometry|color:0xe8e8e8"
      . "&style=feature:poi|visibility:off"
      . "&style=feature:transit|visibility:off"
      . "&style=feature:water|element:geometry|color:0xd0e4f7"
      . "&markers=color:0x2563A0|size:mid|{$mapCenter}"
      . "&key={$mapKey}"
    : null;

// ─── Consideraciones clave ────────────────────────────────────────────────────
$considerations = [];
$diagTexts = [
    'on_market'    => 'Precio alineado con el mercado de ' . $colonia . '. Alta competitividad desde el primer día de oferta.',
    'above_market' => 'El inmueble supera el promedio de zona. Considerar un margen de negociación del 3–5%.',
    'opportunity'  => 'Ventaja de precio frente al mercado activo. Alta probabilidad de cierre en el corto plazo.',
];
if (isset($diagTexts[$valuation->diagnosis])) $considerations[] = $diagTexts[$valuation->diagnosis];
if ($valuation->confidence === 'low')
    $considerations[] = 'Confianza estadística baja. Se recomienda validar con recorridos comparativos en la zona.';
elseif ($valuation->confidence === 'high')
    $considerations[] = 'Alta confianza en la muestra de mercado. Estimación sólida y respaldada.';
if ($adjTotal < -15)
    $considerations[] = 'Los ajustes negativos son significativos. El estado de conservación es el principal factor de descuento.';
elseif ($adjTotal > 10)
    $considerations[] = 'Atributos diferenciales elevan el valor por encima del precio base de la zona.';
$considerations[] = 'Vigencia 90 días — vence el ' . $validity . '. Opinión de valor con homologación de comparables; no sustituye un avalúo de perito con cédula.';

// ─── Rediseño 2026-12-15 ─────────────────────────────────────────────────────
// Colores institucionales (azul marino de la carpeta de marca + azul rey), solo en este documento por ahora;
// Presentación y Propuesta de Servicios siguen con $brandNavy de _brand_data.php hasta revisar su muestra.
$navy   = '#0d1d35';
$navy2  = '#172b4d';
$acento = '#2563eb';
$brandCssVars = ":root { --hdv-navy: {$navy}; --hdv-navy-2: {$navy2}; --hdv-accent: {$acento}; }";

// Teléfono legible: +5215514571062 → 55 1457 1062
$telFmt = function ($t) {
    $d = preg_replace('/\D/', '', (string) $t);
    if (strlen($d) < 10) return (string) $t;
    $d = substr($d, -10);
    return substr($d, 0, 2) . ' ' . substr($d, 2, 4) . ' ' . substr($d, 6);
};

// Asesor que firma: el responsable del inmueble, si no quien hizo la valuación.
$asesorUser = $valuation->property?->assignedUser ?? $valuation->creator;
$asesor = [
    'nombre' => $asesorUser?->name ?: $siteName,
    'tel'    => $telFmt($asesorUser?->whatsapp ?? $asesorUser?->phone ?? $contactPhone),
    'email'  => $asesorUser?->email ?: $contactEmail,
];

// Foto de portada del inmueble (si tiene), reducida para que el PDF no pese.
$fotoPortada = null;
if ($valuation->property) {
    $valuation->property->loadMissing('photos');
    $fp = $valuation->property->photos->sortBy('sort_order')->first();   // la primera de la galería es la portada
    $ruta = $fp?->path ?? $valuation->property->photo;
    $abs = $ruta ? \Illuminate\Support\Facades\Storage::disk('public')->path($ruta) : null;
    if ($abs && is_file($abs) && function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string) file_get_contents($abs));
        if ($img) {
            $w = imagesx($img);
            if ($w > 1400) { $img = imagescale($img, 1400); }
            ob_start(); imagejpeg($img, null, 80); $fotoPortada = 'data:image/jpeg;base64,' . base64_encode(ob_get_clean());
            imagedestroy($img);
        }
    }
}

$diagColor = match ($valuation->diagnosis) {
    'on_market'    => ['#dbeafe', '#1d4ed8'],
    'above_market' => ['#fef3c7', '#b45309'],
    'opportunity'  => ['#d1fae5', '#047857'],
    default        => ['#e2e8f0', '#334155'],
};
$fmt = fn ($x) => '$' . number_format((float) $x);
