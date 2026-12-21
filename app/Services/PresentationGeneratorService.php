<?php

namespace App\Services;

use App\Models\Captacion;
use App\Models\ContractTemplate;
use App\Models\Document;
use App\Models\Interaction;
use App\Models\MarketColonia;
use App\Models\MarketPriceSnapshot;
use App\Models\MarketZoneSnapshot;
use App\Models\PresentationSend;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;

class PresentationGeneratorService
{
    /**
     * Selecciona el ContractTemplate correcto para el intent de la captación.
     * Fallback a 'general' si no existe template para el intent exacto.
     */
    public function selectTemplate(Captacion $captacion): ?ContractTemplate
    {
        return ContractTemplate::where('type', 'presentation')
            ->where('intent_target', $captacion->intent ?? 'general')
            ->where('is_active', true)
            ->first()
            ?? ContractTemplate::where('type', 'presentation')
                ->where('intent_target', 'general')
                ->where('is_active', true)
                ->first();
    }

    /**
     * Renderiza el HTML de la presentación desde la vista Blade correspondiente.
     * $overrides permite al agente editar precio, comisión y plan en el editor (PR 5).
     */
    public function renderHtml(Captacion $captacion, array $overrides = []): string
    {
        $captacion->loadMissing(['client.assignedUser', 'property', 'createdBy']);

        // El agente que aparece en la presentación es el asesor asignado al
        // cliente (Client.assigned_user_id, editable en /clients/{id}/edit) —
        // no necesariamente quien creó la captación ni quien generó el PDF.
        // Así, si Alejandro genera la presentación de un cliente de Ana Laura,
        // sigue saliendo el nombre de Ana Laura.
        $agent = $captacion->client?->assignedUser ?? $captacion->createdBy ?? User::find(1);

        $vars = $this->buildVars($captacion, $agent, $overrides);

        $intent = $captacion->intent ?? 'general';
        $view   = 'pdf.presentations.' . $intent;

        if (!view()->exists($view)) {
            $view = 'pdf.presentations.general';
        }

        return view($view, array_merge($vars, ['captacion' => $captacion, 'agent' => $agent]))->render();
    }

    /**
     * Genera el PDF con Browsershot y lo guarda en storage/app/presentations/{id}/.
     * Devuelve la ruta absoluta del archivo.
     */
    public function generatePdf(Captacion $captacion, array $overrides = []): string
    {
        // Browsershot + Puppeteer puede tardar 15-45s — necesitamos más que el default de 30s
        set_time_limit(120);

        $html = $this->renderHtml($captacion, $overrides);

        $dir  = storage_path('app/presentations/' . $captacion->id);
        File::ensureDirectoryExists($dir);

        $path = $dir . '/presentacion-' . time() . '.pdf';

        Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->windowSize(816, 1056)   // Letter a 96dpi: 8.5" × 11"
            ->paperSize(215.9, 279.4) // Letter en mm
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->emulateMedia('screen')
            ->timeout(90)
            ->savePdf($path);

        // Guardar el path en la captación para acceso rápido
        $captacion->update(['last_presentation_pdf_path' => $path]);

        // Registrar / actualizar el Document en el perfil del cliente
        $this->registerPdfDocument($captacion, $path);

        return $path;
    }

    /**
     * Crea o actualiza el registro Document vinculado al cliente,
     * para que aparezca en la pestaña Documentos del perfil.
     */
    private function registerPdfDocument(Captacion $captacion, string $path): void
    {
        try {
            $captacion->loadMissing('client');

            Document::updateOrCreate(
                [
                    'captacion_id' => $captacion->id,
                    'category'     => 'presentation_pdf',
                ],
                [
                    'client_id'   => $captacion->client_id,
                    'label'       => 'Presentación inicial — ' . ($captacion->intent_label ?? 'Captación'),
                    'file_path'   => $path,            // ruta absoluta en storage/app/presentations/
                    'file_name'   => 'HDV-Presentacion-' . Str::slug($captacion->client->name ?? 'propietario') . '.pdf',
                    'mime_type'   => 'application/pdf',
                    'file_size'   => file_exists($path) ? filesize($path) : null,
                    'status'      => 'verified',
                    'uploaded_by' => Auth::id(),
                ]
            );
        } catch (\Throwable $e) {
            // No romper el flujo de generación si el registro falla
            \Illuminate\Support\Facades\Log::warning('PresentationGeneratorService: no se pudo registrar Document', [
                'captacion_id' => $captacion->id,
                'error'        => $e->getMessage(),
            ]);
        }
    }

    // ─── Envío ────────────────────────────────────────────────────────────────

    public function sendByEmail(Captacion $captacion, string $email, User $agent, array $overrides = []): PresentationSend
    {
        set_time_limit(120);

        $pdfPath = $this->generatePdf($captacion, $overrides);
        $captacion->loadMissing(['client', 'property']);

        $send = PresentationSend::create([
            'captacion_id'    => $captacion->id,
            'channel'         => 'email',
            'sent_by_user_id' => $agent->id,
            'recipient_email' => $email,
            'tracking_token'  => Str::random(48),
            'sent_at'         => now(),
        ]);

        $pdfFileName = 'HDV-Presentacion-' . Str::slug($captacion->client->name ?? 'propietario') . '.pdf';

        // Renombrar adjunto con nombre amigable
        $friendlyPath = dirname($pdfPath) . '/' . $pdfFileName;

        if (!file_exists($pdfPath)) {
            \Illuminate\Support\Facades\Log::error('PresentationGeneratorService: PDF no encontrado en ' . $pdfPath);
        }
        copy($pdfPath, $friendlyPath);

        app(EmailService::class)->sendTemplate(
            templateName: 'presentation_initial',
            to:           $email,
            variables: [
                'NombrePropietario' => $captacion->client->name ?? '',
                'NombreInmueble'    => $captacion->property_address_display,
                'NombreAgente'      => $agent->nombre_corto,
                'TrackingPixel'     => route('presentation.email.tracking', $send->tracking_token),
                'PresentationUrl'   => route('presentation.public', $send->tracking_token),
            ],
            toName:      $captacion->client->name ?? null,
            sender:      $agent,
            attachments: [$friendlyPath],
        );

        // Registrar en historial del cliente
        $this->logInteraction(
            $captacion,
            $agent,
            'presentation_email',
            "Presentación inicial enviada por email a {$email} · " . $captacion->property_address_display
        );

        return $send;
    }

    public function sendByWhatsApp(Captacion $captacion, string $phone, User $agent, array $overrides = []): array
    {
        set_time_limit(120);

        $this->generatePdf($captacion, $overrides);
        $captacion->loadMissing(['client', 'property']);

        $send = PresentationSend::create([
            'captacion_id'     => $captacion->id,
            'channel'          => 'whatsapp',
            'sent_by_user_id'  => $agent->id,
            'recipient_phone'  => $phone,
            'tracking_token'   => Str::random(48),
            'sent_at'          => now(),
        ]);

        $publicUrl = route('presentation.public', $send->tracking_token);

        $message = sprintf(
            "Hola %s, soy %s de Home del Valle. Te comparto la presentación inicial para tu inmueble en %s.\n\nPuedes verla aquí: %s\n\nQuedo atento a tus comentarios.",
            $captacion->client->name ?? 'estimado/a',
            $agent->nombre_corto,
            $captacion->property_address_display,
            $publicUrl,
        );

        $phoneClean = preg_replace('/\D+/', '', $phone);
        if (!str_starts_with($phoneClean, '52')) {
            $phoneClean = '52' . $phoneClean;
        }

        // Registrar en historial del cliente
        $this->logInteraction(
            $captacion,
            $agent,
            'presentation_whatsapp',
            "Presentación inicial enviada por WhatsApp al {$phone} · " . $captacion->property_address_display
        );

        return [
            'send_id'    => $send->id,
            'wa_me_url'  => 'https://wa.me/' . $phoneClean . '?text=' . urlencode($message),
            'public_url' => $publicUrl,
        ];
    }

    private function logInteraction(Captacion $captacion, User $agent, string $type, string $description): void
    {
        try {
            Interaction::create([
                'client_id'   => $captacion->client_id,
                'user_id'     => $agent->id,
                'type'        => $type,
                'description' => $description,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('PresentationGeneratorService: no se pudo registrar Interaction', [
                'captacion_id' => $captacion->id,
                'error'        => $e->getMessage(),
            ]);
        }
    }

    // ─── Privados ─────────────────────────────────────────────────────────────

    // ─── Datos de mercado ────────────────────────────────────────────────────

    /**
     * Busca el snapshot de precio de mercado más relevante para la captación.
     * - Venta → operation_type = 'sale'
     * - Renta → operation_type = 'rent'
     * Mapea el intent al property_type correcto para el observatorio.
     */
    public function getMarketSnapshot(Captacion $captacion): ?MarketZoneSnapshot
    {
        // Valuación v3 (2026-12-02): el dato PUBLICADO de la zona (el mismo de /precios), con la antigüedad del
        // inmueble. Antes leía la tabla vieja por colonia (MarketPriceSnapshot), que contradecía el sitio.
        $property = $captacion->property;
        $operationType = str_starts_with($captacion->intent ?? 'general', 'renta_') ? 'rent' : 'sale';
        $propertyType = match (strtolower($property?->property_type ?? '')) {
            'house', 'condohouse' => 'house',
            'land' => 'land',
            'office', 'commercial', 'warehouse' => 'office',
            default => 'apartment',
        };
        $colonia = $property?->market_colonia_id ? MarketColonia::find($property->market_colonia_id) : null;
        if (! $colonia && ($nombre = trim((string) ($property?->colony ?? ''))) !== '') {
            $colonia = MarketColonia::whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($nombre) . '%'])->first();
        }
        if (! $colonia?->market_zone_id) {
            return null;
        }
        $edad = \App\Services\Market\PrecioMercado::categoria($property?->year_built ? max(0, now()->year - (int) $property->year_built) : null);

        return \App\Services\Market\PrecioMercado::oficial($colonia->market_zone_id, $operationType, $propertyType, $propertyType === 'land' ? 'all' : $edad);
    }

    /**
     * Datos reales del Observatorio de Precios para la ZONA del inmueble —
     * 3 categorías de edad (nuevo/seminuevo/antiguo), misma fuente que usa el
     * sitio público (MarketZoneSnapshot::summaryForZone) y Opinión de Valor.
     * A diferencia de getMarketSnapshot() (colonia exacta, sistema legacy),
     * esto es lo que alimenta la página "El mercado en tu zona" de la
     * Presentación — devuelve null si no se puede resolver la zona real del
     * inmueble o no hay ningún dato para su tipo de operación/inmueble, para
     * no inventar cifras de una colonia que no es la del cliente.
     */
    public function getZoneMarketData(Captacion $captacion): ?array
    {
        $property = $captacion->property;
        $intent   = $captacion->intent ?? 'general';

        $operationType = str_starts_with($intent, 'renta_') ? 'rent' : 'sale';
        $propertyType  = match(strtolower($property?->property_type ?? '')) {
            'house', 'condohouse' => 'house',
            'office', 'commercial', 'warehouse' => 'office',
            default => 'apartment',
        };

        // Resolver colonia: FK exacto primero (Property.market_colonia_id),
        // match difuso por nombre solo como fallback para captaciones viejas
        // sin vincular.
        $colonia = null;
        if ($property?->market_colonia_id) {
            $colonia = MarketColonia::find($property->market_colonia_id);
        }
        if (!$colonia) {
            $colony = $property?->colony ?? $captacion->property_address ?? '';
            if (!empty($colony)) {
                $colonia = MarketColonia::whereRaw('LOWER(name) LIKE ?', ['%' . strtolower(trim($colony)) . '%'])->first();
            }
        }
        if (!$colonia?->market_zone_id) return null;

        $summary = MarketZoneSnapshot::summaryForZone($colonia->market_zone_id);
        $byAge   = $summary[$operationType][$propertyType] ?? null;
        if (!$byAge) return null;

        $nuevo     = $byAge['new'] ?? null;
        $seminuevo = $byAge['mid'] ?? null;
        $antiguo   = $byAge['old'] ?? null;
        if (!$nuevo && !$seminuevo && !$antiguo) return null;

        return [
            'zona'      => $colonia->zone?->name ?? $colonia->name,
            'nuevo'     => $nuevo,
            'seminuevo' => $seminuevo,
            'antiguo'   => $antiguo,
        ];
    }

    /**
     * Formatea el valor de comisión según el intent.
     * Venta: "X%" — Renta: "X mes(es) de renta"
     */
    public static function formatCommission(float|string $value, string $intent): string
    {
        if (str_starts_with($intent, 'renta_')) {
            $months = (float) $value;
            if ($months == 1) return '1 mes de renta';
            if ($months == 0.5) return 'Medio mes de renta';
            return rtrim(rtrim(number_format($months, 1, '.', ''), '0'), '.') . ' meses de renta';
        }
        // Venta
        $pct = rtrim(rtrim(number_format((float)$value, 1, '.', ''), '0'), '.');
        return "{$pct}%";
    }

    /**
     * m² del inmueble × precio/m² — el estimado real y personalizado para ESTE
     * inmueble, no el rango genérico de la zona.
     *
     * Prioriza el snapshot EXACTO de la colonia ($marketSnapshot, el mismo dato
     * que ya se muestra en el badge "Observatorio HDV · [colonia]" de la página
     * de mercado) sobre el bracket de edad de la ZONA ($zonaMercado, que agrupa
     * varias colonias) — si usáramos el bracket de zona aquí, el estimado podía
     * salir más bajo que el número de colonia mostrado un renglón arriba, una
     * contradicción visible en la misma página. Solo caemos al bracket de zona
     * (nuevo/seminuevo/antiguo) cuando no hay snapshot de colonia.
     */
    /**
     * La Opinión de Valor del inmueble = la fuente de verdad del valor en VENTA (2026-12-15). Antes la Presentación
     * calculaba aparte (m² × rango p25–p75 de toda la zona) y salía muy distinta a la valuación del mismo inmueble.
     * Orden: la valuación de la captación → la más reciente del inmueble (finalizada/entregada primero). Sin archivadas.
     */
    public function valuacionDe(Captacion $captacion): ?\App\Models\PropertyValuation
    {
        if (str_starts_with($captacion->intent ?? '', 'renta_')) {
            return null;   // la Opinión de Valor es de venta
        }
        $v = $captacion->valuation;
        if ($v && ! $v->archived_at && $v->suggested_list_price) {
            return $v;
        }

        return $captacion->property?->valuations()->whereNull('archived_at')->whereNotNull('suggested_list_price')->reorder()
            ->orderByRaw("case when status in ('final','delivered') then 0 else 1 end")->latest('updated_at')->first();
    }

    /**
     * Valor en venta para la Presentación: [m2, low, high, texto, label]. Con Opinión de Valor, SUS cifras (precio de salida
     * y rango). Sin ella, el mismo motor (EstimadorValor: comparables homologados) como estimado preliminar. null en renta.
     */
    public function valorVenta(Captacion $captacion): ?array
    {
        if (str_starts_with($captacion->intent ?? '', 'renta_')) {
            return null;
        }
        if ($v = $this->valuacionDe($captacion)) {
            $folio = 'OV-' . str_pad((string) $v->id, 5, '0', STR_PAD_LEFT);

            // El precio AUTORIZADO con el dueño si lo hay (final_price); si no, el sugerido (2026-12-20)
            $autorizado = $v->price_override_authorized && $v->price_override;

            return ['m2' => (float) $v->effective_m2, 'low' => (float) $v->total_value_low, 'high' => (float) $v->total_value_high,
                'texto' => '$' . number_format((float) ($v->final_price ?? $v->suggested_list_price)) . ' MXN',
                'label' => ($autorizado ? 'Precio de salida acordado' : 'Precio de salida recomendado') . ' · Opinión de Valor ' . $folio, 'fuente' => 'valuacion'];
        }

        $p = $captacion->property;
        if (! $p) {
            return null;
        }
        $col = $p->market_colonia_id ? MarketColonia::find($p->market_colonia_id) : null;
        if (! $col && ($nombre = trim((string) $p->colony)) !== '') {
            $col = MarketColonia::whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($nombre) . '%'])->first();
        }
        $tipo = match (strtolower((string) $p->property_type)) {
            'house' => 'house', 'condohouse' => 'condo_house', 'apartment' => 'apartment', default => null,
        };
        $m2 = (float) ($p->construction_area ?: $p->area);
        if (! $col || ! $tipo || $m2 <= 0) {
            return null;
        }
        $edad = $p->year_built ? max(0, now()->year - (int) $p->year_built) : 15;
        $e = \App\Support\EstimadorValor::estimar($col->id, $tipo, $m2, $edad, $p->bedrooms, $p->bathrooms, $p->parking);
        if (! $e) {
            return null;
        }

        return ['m2' => $m2, 'low' => (float) $e['min'], 'high' => (float) $e['max'],
            'texto' => '$' . number_format($e['min']) . ' – $' . number_format($e['max']) . ' MXN',
            'label' => 'Estimado preliminar · mismo método de nuestra Opinión de Valor', 'fuente' => 'estimado'];
    }

    private function computeEstimadoInmueble(?Property $property, ?MarketZoneSnapshot $marketSnapshot, ?array $zonaMercado): ?array
    {
        $m2 = (float) ($property?->area ?? 0);
        if ($m2 <= 0) return null;

        if ($marketSnapshot) {
            return [
                'm2'   => $m2,
                'low'  => round($m2 * (float) $marketSnapshot->price_m2_low),
                'high' => round($m2 * (float) $marketSnapshot->price_m2_high),
            ];
        }

        if ($zonaMercado) {
            $ageYears = $property?->year_built ? (now()->year - (int) $property->year_built) : null;
            // Misma clasificación que el Observatorio (0–5 / 6–20 / +20); antes 0–10 / 11–30
            $bracket  = ['new' => 'nuevo', 'mid' => 'seminuevo', 'old' => 'antiguo'][\App\Services\Market\PrecioMercado::categoria($ageYears) ?? 'mid'];
            $snap     = $zonaMercado[$bracket] ?? null;
            if ($snap) {
                return [
                    'm2'   => $m2,
                    'low'  => round($m2 * (float) $snap->price_m2_low),
                    'high' => round($m2 * (float) $snap->price_m2_high),
                ];
            }
        }

        return null;
    }

    /**
     * Precio sugerido formateado para prellenar el campo del editor de
     * presentación — misma fuente de verdad (Observatorio, vía
     * computeEstimadoInmueble) que usa buildVars(), para que el broker vea de
     * entrada el estimado real y no un Property.price capturado a mano.
     */
    public function formatEstimatedPrice(Captacion $captacion): ?string
    {
        if ($vv = $this->valorVenta($captacion)) {
            return $vv['texto'];   // venta: la Opinión de Valor (o el mismo motor), nunca el rango de toda la zona
        }
        $property       = $captacion->property;
        $marketSnapshot = $this->getMarketSnapshot($captacion);
        $zonaMercado    = $this->getZoneMarketData($captacion);
        $estimado       = $this->computeEstimadoInmueble($property, $marketSnapshot, $zonaMercado);

        if ($estimado) {
            $unit = str_starts_with($captacion->intent ?? '', 'renta_') ? '/mes' : '';
            return '$' . number_format($estimado['low']) . ' – $' . number_format($estimado['high']) . ' MXN' . $unit;
        }

        return $property?->price > 0 ? '$' . number_format($property->price, 0) . ' MXN' : null;
    }

    private function buildVars(Captacion $captacion, ?User $agent, array $overrides): array
    {
        $client   = $captacion->client;
        $property = $captacion->property;

        $photoUrl = null;
        try {
            $media = $captacion->getMedia('property_photos')->first();
            if ($media) {
                $photoUrl = $media->getFullUrl();
            }
        } catch (\Throwable $e) {
            // Media Library no disponible o esquema distinto en este entorno — continuar sin foto
            \Illuminate\Support\Facades\Log::warning('PresentationGeneratorService: no se pudo obtener foto', [
                'captacion_id' => $captacion->id,
                'error'        => $e->getMessage(),
            ]);
        }

        // Fallback: Street View de fachada cuando no hay foto subida pero sí hay dirección
        if (! $photoUrl && config('services.google_maps.key')) {
            $svParts = array_filter([
                $property?->address,
                $property?->colony,
                $property?->city ?: 'Benito Juárez, CDMX',
                'México',
            ]);
            if (count($svParts) >= 2) {
                $photoUrl = 'https://maps.googleapis.com/maps/api/streetview?' . http_build_query([
                    'size'              => '800x450',
                    'location'         => implode(', ', $svParts),
                    'fov'              => '90',
                    'pitch'            => '5',
                    'key'              => config('services.google_maps.key'),
                    'return_error_code' => 'true',
                ]);
            }
        }

        // Logos desde SiteSetting (claro para fondo blanco, oscuro para fondo navy)
        $logoUrl     = null;
        $logoDarkUrl = null;
        $siteSettings = \App\Models\SiteSetting::first();
        if ($siteSettings?->logo_path) {
            $logoUrl = url('storage/' . $siteSettings->logo_path);
        }
        if ($siteSettings?->logo_path_dark) {
            $logoDarkUrl = url('storage/' . $siteSettings->logo_path_dark);
        } elseif ($logoUrl) {
            $logoDarkUrl = $logoUrl; // fallback al logo normal
        }

        // Comisión — valor numérico y etiqueta según intent
        $intent   = $captacion->intent ?? 'general';
        $comision = $overrides['commission_pct'] ?? $captacion->commission_pct ?? 5;
        $comisionFormatted = self::formatCommission((float)$comision, $intent);

        // Datos de mercado del observatorio
        $marketSnapshot = $this->getMarketSnapshot($captacion);
        $marketPriceText = null;
        $marketConfidence = null;
        if ($marketSnapshot) {
            $isRent = $marketSnapshot->operation_type === 'rent';
            $unit   = $isRent ? '/m²/mes' : '/m²';
            $marketPriceText = '$' . number_format($marketSnapshot->price_m2_low, 0) . '–$' . number_format($marketSnapshot->price_m2_high, 0) . ' ' . $unit;
            $marketConfidence = $marketSnapshot->confidence;
        }

        $zonaMercado = $this->getZoneMarketData($captacion);

        // Estimado personalizado para ESTE inmueble — ver computeEstimadoInmueble()
        // (prioriza el snapshot exacto de la colonia sobre el bracket de zona).
        $estimadoInmueble = $this->computeEstimadoInmueble($property, $marketSnapshot, $zonaMercado);
        // Venta: la Opinión de Valor manda (2026-12-15)
        $valorVenta = $this->valorVenta($captacion);
        if ($valorVenta) {
            $estimadoInmueble = ['m2' => $valorVenta['m2'], 'low' => $valorVenta['low'], 'high' => $valorVenta['high']];
        }

        // Saludo — resolver Estimado/Estimada si el cliente tiene género capturado
        // (Client.gender: 'H'|'M'), neutro si no lo tenemos.
        $saludo = match ($client?->gender) {
            'H'     => 'Estimado',
            'M'     => 'Estimada',
            default => null,
        };

        // Precio sugerido — antes mostraba Property.price (lo que sea que se haya
        // capturado a mano) etiquetado como "HDV Observatorio de Precios", lo cual
        // podía contradecir el estimado real del Observatorio en la misma
        // presentación. Ahora, si tenemos $estimadoInmueble (real, del Observatorio),
        // es la fuente de verdad; Property.price solo se usa de último recurso y
        // con una etiqueta honesta que no le atribuye origen al Observatorio.
        $precioSugeridoLabel = 'Precio de referencia sugerido · HDV Observatorio de Precios';
        // El precio que el asesor fijó en el editor se GUARDA y manda siempre que no venga otro (2026-12-20: antes se usaba solo
        // al generar y al rehacerse la Presentación volvía al de la Opinión de Valor)
        if (! isset($overrides['price_suggested']) && trim((string) ($captacion->presentacion_precio ?? '')) !== '') {
            $overrides['price_suggested'] = $captacion->presentacion_precio;
        }
        if (isset($overrides['price_suggested'])) {
            $precioSugerido = $overrides['price_suggested'];
            if ($valorVenta && trim($precioSugerido) === $valorVenta['texto']) {
                $precioSugeridoLabel = $valorVenta['label'];
            } elseif ($valorVenta) {
                $precioSugeridoLabel = 'Precio de referencia sugerido';   // lo cambió el asesor: no se atribuye a la valuación
            }
        } elseif ($valorVenta) {
            $precioSugerido = $valorVenta['texto'];
            $precioSugeridoLabel = $valorVenta['label'];
        } elseif ($estimadoInmueble) {
            $unit = str_starts_with($intent, 'renta_') ? '/mes' : '';
            $precioSugerido = '$' . number_format($estimadoInmueble['low']) . ' – $' . number_format($estimadoInmueble['high']) . ' MXN' . $unit;
        } elseif ($property?->price && $property->price > 0) {
            $precioSugerido = '$' . number_format($property->price, 0) . ' MXN';
            $precioSugeridoLabel = 'Precio esperado por el propietario';
        } else {
            $precioSugerido = null;
        }
        // (formatEstimatedPrice() reproduce esta misma lógica para prellenar el
        // campo del editor de presentación — ver PresentationEditor::mount())

        return [
            'nombrePropietario'  => $client?->name ?? '',
            'saludoPropietario'  => $saludo, // null => usar saludo neutro "Hola" en la vista
            'inmuebleTipo'       => $property ? ($property->property_type_label ?? $property->property_type) : '',
            // Nombre del catálogo («Del Valle Centro»), no como lo capturaron («valle») — 2026-12-17
            'inmuebleColonia'    => $property?->marketColonia?->name ?: ($property?->colony ? mb_convert_case(mb_strtolower($property->colony), MB_CASE_TITLE) : ($captacion->property_address ?? '')),
            'zonaMercado'        => $zonaMercado,                    // ['zona', 'nuevo', 'seminuevo', 'antiguo'] o null
            'zonaNombre'         => $zonaMercado['zona'] ?? null,    // ej. "Narvarte & Vértiz" — null si no se pudo resolver
            'estimadoInmueble'   => $estimadoInmueble,               // ['m2','low','high'] o null
            'comisionLabel'      => $comisionFormatted,  // ej. "5%" o "1 mes de renta"
            'comisionPct'        => $comisionFormatted,  // alias para compatibilidad con templates existentes
            'esRenta'            => str_starts_with($intent, 'renta_'),
            'precioSugerido'     => $precioSugerido,
            'precioSugeridoLabel' => $precioSugeridoLabel,
            'planMarketing'      => $overrides['marketing_plan'] ?? $captacion->marketing_plan ?? '',
            'nombreAgente'       => $agent?->nombre_corto ?: 'Home del Valle',
            'puestoAgente'       => $agent?->title ?: 'Agente',
            'telefonoAgente'     => $agent?->phone ?? '',
            'emailAgente'        => $agent?->email ?? '',
            'fechaPresentacion'  => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'sloganHDV'          => 'Pocos inmuebles. Más control. Mejores resultados.',
            'photoUrl'           => $overrides['photo_url'] ?? $photoUrl,
            'photoIsStreetView'  => ! isset($overrides['photo_url'])
                                    && $photoUrl !== null
                                    && str_contains($photoUrl, 'maps.googleapis.com/maps/api/streetview'),
            'logoUrl'            => $logoUrl,
            'logoDarkUrl'        => $logoDarkUrl,
            // Datos de mercado del observatorio
            'precioMercadoZona'  => $marketPriceText,    // ej. "$180–$240 /m²/mes"
            'mercadoConfianza'   => $marketConfidence,   // 'high'|'medium'|'low'|null
        ];
    }

    /**
     * El PDF vigente de la Presentación (2026-12-20). Antes se servía el primero que se generó y una captación vieja
     * seguía mostrando la presentación anterior a las mejoras hasta que alguien pulsaba «Regenerar». Ahora se rehace solo
     * si falta o si cualquier plantilla/dato que lo arma es más nuevo que el archivo.
     */
    public function pdfVigente(Captacion $captacion): string
    {
        $path = $captacion->last_presentation_pdf_path;
        if (! $path || ! is_file($path) || filemtime($path) < self::versionPlantillas()) {
            $path = $this->generatePdf($captacion);
        }

        return $path;
    }

    /** La fecha más reciente de lo que arma la Presentación (plantillas, datos y este servicio). */
    public static function versionPlantillas(): int
    {
        $archivos = array_merge(
            glob(resource_path('views/pdf/presentations/*.blade.php')) ?: [],
            [resource_path('views/pdf/_brand_data.php'), resource_path('views/pdf/_requisitos-compradores.blade.php'),
                app_path('Support/PresentacionDatos.php'), __FILE__],
        );

        return (int) max(array_map(fn ($f) => is_file($f) ? filemtime($f) : 0, $archivos) ?: [0]);
    }

    /**
     * Marca hecho el paso «Enviar Presentación de Home del Valle» de la captación (2026-12-20: antes había que marcarlo a mano
     * aunque se hubiera enviado). No hace nada si ya estaba hecho o la captación no tiene operación.
     */
    public function marcarPasoEnviada(?Captacion $captacion, ?User $user): void
    {
        if (! $captacion?->operation_id) {
            return;
        }
        rescue(function () use ($captacion, $user) {
            $tpl = \App\Models\StageChecklistTemplate::where('operation_type', 'captacion')->where('title', 'like', 'Enviar Presentación%')->first(['id', 'stage']);
            if ($tpl) {
                $item = \App\Models\OperationChecklistItem::firstOrNew(['operation_id' => $captacion->operation_id, 'stage_checklist_template_id' => $tpl->id]);
                if (! $item->is_completed) {   // si aún no existía el paso, se crea ya hecho
                    $item->fill(['stage' => $item->stage ?? $tpl->stage, 'is_completed' => true, 'completed_by' => $user?->id, 'completed_at' => now(), 'notes' => 'Se marcó al enviarla'])->save();
                }
            }
        }, null, true);
    }
}
