<?php

namespace App\Http\Controllers;

use App\Actions\Property\FetchStreetViewPhotoAction;
use App\Models\Broker;
use App\Models\Client;
use App\Models\ClientEmail;
use App\Models\MarketColonia;
use App\Models\Property;
use App\Models\PropertyPortalReport;
use App\Models\PropertyView;
use App\Services\EasyBrokerService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $query = Property::with('photos', 'owner', 'marketColonia', 'assignedUser');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('colony', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  // 2026-12-03: también por propietario
                  ->orWhereHas('owner', fn ($o) => $o->where('name', 'like', "%{$search}%"));
            });
        }

        if ($type = $request->input('property_type')) {
            $query->where('property_type', $type);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($operation = $request->input('operation_type')) {
            $query->where('operation_type', $operation);
        }
        if ($request->filled('price_min')) {
            $query->where('price', '>=', $request->input('price_min'));
        }
        if ($request->filled('price_max')) {
            $query->where('price', '<=', $request->input('price_max'));
        }
        if ($uid = $request->input('responsable')) {
            $query->where('assigned_user_id', $uid);
        }

        $properties = $query->latest()->paginate(18)->withQueryString();
        $equipo = \App\Models\User::asignables()->orderBy('name')->get(['id', 'name']);

        $stats = [
            'total'     => Property::count(),
            'captacion' => Property::where('status', 'captacion')->count(),
            'available' => Property::where('status', 'available')->count(),
            'reserved'  => Property::where('status', 'reserved')->count(),
            'sold'      => Property::where('status', 'sold')->count(),
            'rented'    => Property::where('status', 'rented')->count(),
            'archived'  => Property::where('status', 'archived')->count(),
            'inactive'  => Property::where('status', 'inactive')->count(),
        ];
        $lista = \App\Support\PropiedadLista::para($properties->getCollection());

        if ($request->ajax()) {
            return view('properties._grid', compact('properties', 'lista'))->render();
        }

        return view('properties.index', compact('properties', 'equipo', 'stats', 'lista'));
    }

    public function create()
    {
        $equipo = \App\Models\User::asignables()->orderBy('name')->get(['id', 'name']);
        $clients = Client::orderBy('name')->select('id', 'name', 'email')->get();
        $colonias = MarketColonia::with('zone')->published()->orderBy('name')->get()->groupBy('zone.name');
        return view('properties.create', compact('equipo', 'clients', 'colonias'));
    }

    public function show(Property $property)
    {
        $property->load('photos', 'assignedUser', 'owner');

        // Deals (pipeline) with client and broker
        $deals = $property->deals()->with('client', 'broker')->latest()->get();

        // Operations linked to this property
        $operations = $property->operations()->with('client', 'secondaryClient', 'user')->latest()->get();

        // Interactions related to this property
        $interactions = $property->interactions()->with('client', 'user')->latest()->limit(20)->get();

        // Emails that included this property
        $emails = ClientEmail::whereJsonContains('property_ids', $property->id)
            ->with('client', 'user')
            ->latest()
            ->get();

        // Unique interested clients from deals + operations + interactions
        $interestedClients = collect()
            ->merge($deals->pluck('client'))
            ->merge($operations->pluck('client'))
            ->merge($interactions->pluck('client'))
            ->merge($emails->pluck('client'))
            ->filter()
            ->unique('id')
            ->values();

        // Opiniones de valor vinculadas a esta propiedad
        $valuations = $property->valuations()->with('creator', 'colonia')->latest()->get();

        $clients = Client::orderBy('name')->select('id', 'name', 'email')->get();
        $users = \App\Models\User::asignables()->select('id', 'name', 'email', 'phone')->get();

        // Analítica de vistas del sitio público — ver App\Models\PropertyView::record()
        $viewsTotal  = $property->views()->count();
        $viewsUnique = $property->views()->distinct('visitor_key')->count('visitor_key');
        $views7d     = $property->views()->where('viewed_at', '>=', now()->subDays(7))->count();
        $views30d    = $property->views()->where('viewed_at', '>=', now()->subDays(30))->count();

        $viewsByDay = $property->views()
            ->where('viewed_at', '>=', now()->subDays(29)->startOfDay())
            ->get(['viewed_at'])
            ->groupBy(fn ($v) => $v->viewed_at->format('Y-m-d'))
            ->map->count();

        $viewsChartData = collect(range(29, 0))->map(fn ($daysAgo) => [
            'date'  => now()->subDays($daysAgo)->format('Y-m-d'),
            'count' => $viewsByDay->get(now()->subDays($daysAgo)->format('Y-m-d'), 0),
        ])->values();

        // Rendimiento en portales externos (Inmuebles24, sin API — se carga
        // manual). Agrupado por portal por si en el futuro hay mas de uno.
        $portalReports = $property->portalReports()->orderBy('week_start')->get()->groupBy('portal');

        // Expediente legal del vendedor — checklist real de la notaría
        // (2026-07-07). Solo lectura aquí: la carga real ya pasa por
        // CaptacionAdminController::uploadDocument() (captación en curso) o
        // RentalDocumentController::storeForOperation() (venta en curso) o
        // el Portal del cliente — este widget solo consolida el estado.
        $sellerChecklist = $property->owner
            ? \App\Support\SellerDocumentChecklist::clientFacing($property->owner) + \App\Support\SellerDocumentChecklist::NOTARIAL
            : [];
        $sellerDocuments = $property->owner
            ? \App\Support\SellerDocumentChecklist::conIdentificacion(
                \App\Models\Document::where('property_id', $property->id)->orWhere('client_id', $property->client_id)->get()->groupBy('category'))
            : collect();
        $sellerCaptacion = $property->owner
            ? \App\Models\Captacion::where('property_id', $property->id)->latest()->first()
            : null;

        // "En qué va y qué le falta" (docs/funcionalidades/ficha-propiedad-resumen.md)
        $resumen = \App\Support\PropiedadResumen::para($property, $operations, $interactions, $sellerChecklist, $sellerDocuments);

        return view('properties.show', compact(
            'property', 'deals', 'operations', 'interactions', 'emails', 'interestedClients', 'valuations', 'clients', 'users', 'resumen',
            'viewsTotal', 'viewsUnique', 'views7d', 'views30d', 'viewsChartData', 'portalReports',
            'sellerChecklist', 'sellerDocuments', 'sellerCaptacion'
        ));
    }

    public function uploadPortalReport(Request $request, Property $property)
    {
        $validated = $request->validate([
            'portal' => 'required|in:' . implode(',', array_keys(\App\Models\PropertyPortalReport::PORTALS)),
            'file' => 'required|file|extensions:xlsx|max:5120',   // Inmuebles24 sale como application/zip
        ]);

        $result = app(\App\Services\PropertyPortalReportImportService::class)->import(
            $property,
            $validated['portal'],
            $request->file('file'),
            \Illuminate\Support\Facades\Auth::user()
        );

        return back()->with('success', "Reporte importado: {$result['created']} semana(s) nueva(s), {$result['updated']} actualizada(s).");
    }

    /** Dashboard de reporte de analítica de vistas (ranking general, o drill-down de una propiedad vía ?property=). */
    public function analytics(Request $request)
    {
        $rangeDays = in_array((int) $request->input('range', 30), [7, 30, 90]) ? (int) $request->input('range', 30) : 30;
        $since = now()->subDays($rangeDays)->startOfDay();

        // Drill-down: analítica enfocada en una sola propiedad
        if ($request->filled('property')) {
            $property = Property::findOrFail($request->input('property'));

            $propertyViewsTotal  = $property->views()->where('viewed_at', '>=', $since)->count();
            $propertyViewsUnique = $property->views()->where('viewed_at', '>=', $since)->distinct('visitor_key')->count('visitor_key');
            $recentViews = $property->views()->where('viewed_at', '>=', $since)->latest('viewed_at')->limit(100)->get();
            $trendData = $this->dailyViewSeries($property->views(), $since, $rangeDays);

            // Rendimiento en portales externos (Inmuebles24, carga manual) en el mismo rango
            $propertyPortalReports = $property->portalReports()
                ->where('week_start', '>=', $since)
                ->orderBy('week_start')
                ->get();

            return view('properties.analytics', compact(
                'property', 'rangeDays', 'propertyViewsTotal', 'propertyViewsUnique', 'recentViews', 'trendData',
                'propertyPortalReports'
            ));
        }

        // Ranking general: propiedades con más vistas en el rango
        $ranking = Property::query()
            ->select('properties.id', 'properties.title', 'properties.colony', 'properties.city', 'properties.operation_type', 'properties.property_type')
            ->selectSub(fn ($q) => $q->from('property_views')
                ->selectRaw('count(*)')
                ->whereColumn('property_views.property_id', 'properties.id')
                ->where('viewed_at', '>=', $since), 'views_count')
            ->selectSub(fn ($q) => $q->from('property_views')
                ->selectRaw('count(distinct visitor_key)')
                ->whereColumn('property_views.property_id', 'properties.id')
                ->where('viewed_at', '>=', $since), 'unique_count')
            ->whereExists(fn ($q) => $q->from('property_views')
                ->whereColumn('property_views.property_id', 'properties.id')
                ->where('viewed_at', '>=', $since))
            ->orderByDesc('views_count')
            ->limit(50)
            ->get();

        $viewsTotal  = PropertyView::where('viewed_at', '>=', $since)->count();
        $viewsUnique = PropertyView::where('viewed_at', '>=', $since)->distinct('visitor_key')->count('visitor_key');
        $topProperty = $ranking->first();
        $avgPerProperty = $ranking->count() > 0 ? round($viewsTotal / $ranking->count(), 1) : 0;
        $trendData = $this->dailyViewSeries(PropertyView::query(), $since, $rangeDays);

        // Ranking de rendimiento en portales externos (Inmuebles24, carga
        // manual) — agregado por propiedad en el mismo rango de fechas.
        $portalRanking = PropertyPortalReport::query()
            ->join('properties', 'properties.id', '=', 'property_portal_reports.property_id')
            ->where('property_portal_reports.week_start', '>=', $since)
            ->selectRaw('properties.id, properties.title, properties.colony, properties.city,
                SUM(property_portal_reports.exposicion) as exposicion_total,
                SUM(property_portal_reports.visualizaciones) as visualizaciones_total,
                SUM(property_portal_reports.consultas_recibidas) as consultas_total')
            ->groupBy('properties.id', 'properties.title', 'properties.colony', 'properties.city')
            ->orderByDesc('visualizaciones_total')
            ->limit(50)
            ->get();

        $portalViewsTotal = PropertyPortalReport::where('week_start', '>=', $since)->sum('visualizaciones');
        $portalConsultasTotal = PropertyPortalReport::where('week_start', '>=', $since)->sum('consultas_recibidas');
        $topPortalProperty = $portalRanking->first();

        return view('properties.analytics', compact(
            'rangeDays', 'ranking', 'viewsTotal', 'viewsUnique', 'topProperty', 'avgPerProperty', 'trendData',
            'portalRanking', 'portalViewsTotal', 'portalConsultasTotal', 'topPortalProperty'
        ));
    }

    /** Serie diaria de vistas (fecha => conteo) para los últimos $days días, incluyendo días en cero. */
    private function dailyViewSeries($query, \Illuminate\Support\Carbon $since, int $days)
    {
        $byDay = $query->where('viewed_at', '>=', $since)
            ->get(['viewed_at'])
            ->groupBy(fn ($v) => $v->viewed_at->format('Y-m-d'))
            ->map->count();

        return collect(range($days - 1, 0))->map(fn ($daysAgo) => [
            'date'  => now()->subDays($daysAgo)->format('Y-m-d'),
            'count' => $byDay->get(now()->subDays($daysAgo)->format('Y-m-d'), 0),
        ])->values();
    }

    public function store(Request $request)
    {
        $request->merge([
            'client_id' => $request->input('client_id') ?: null,
            'assigned_user_id' => $request->input('assigned_user_id') ?: null,
        ]);

        $validated = $request->validate($this->reglas());

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('properties', 'public');
        }

        $validated['status'] = $validated['status'] ?? 'captacion';
        $validated['assigned_user_id'] = $validated['assigned_user_id'] ?? auth()->id();
        $this->aplicarMapa($validated);
        $this->normalizar($validated);

        unset($validated['photos']);
        $property = Property::create($validated);

        // Handle multiple photos
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $i => $file) {
                $path = $file->store('properties/photos', 'public');
                $property->photos()->create([
                    'path' => $path,
                    'is_primary' => $i === 0,
                    'sort_order' => $i + 1,
                ]);
                if ($i === 0) {
                    $property->update(['photo' => $path]);
                }
            }
        }

        // Alta en 3 pasos (2026-12-03): al llegar a "Fotos" se guarda lo básico por AJAX y la galería se activa;
        // el último paso actualiza esta misma propiedad. Sin fachada de Street View: van a subir las suyas.
        if ($request->expectsJson()) {
            return response()->json(['id' => $property->id, 'title' => $property->title,
                'update_url' => route('properties.update', $property), 'photos_url' => url('properties/' . $property->id . '/photos'),
                'show_url' => route('properties.show', $property)]);
        }

        // Auto-fetch Street View if no photo was provided
        if (!$request->hasFile('photo') && !$request->hasFile('photos') && $property->address) {
            try {
                app(\App\Actions\Property\FetchStreetViewPhotoAction::class)->execute($property);
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Auto Street View fetch failed for property ' . $property->id . ': ' . $e->getMessage());
            }
        }

        return redirect()->route('properties.edit', $property)->with('success', 'Propiedad creada exitosamente.');
    }

    public function edit(Property $property)
    {
        $equipo = \App\Models\User::asignables()->orderBy('name')->get(['id', 'name']);
        $clients = Client::orderBy('name')->select('id', 'name', 'email')->get();
        $colonias = MarketColonia::with('zone')->published()->orderBy('name')->get()->groupBy('zone.name');
        $property->load('photos', 'owner', 'linkedProperty');

        // Pestaña "Estrategia" (2026-11-27)
        $svc = app(\App\Services\Marketing\ListingStrategyService::class);
        $estrategia = $property->listingStrategies()->first();
        $versiones = $property->listingStrategies()->count();
        $diag = $svc->diagnostico($property);
        $clientesMatch = $svc->clientesQueEncajan($property);
        $constructoras = $svc->constructorasQueEncajan($property);

        return view('properties.edit', compact('property', 'equipo', 'clients', 'colonias', 'estrategia', 'versiones', 'diag', 'clientesMatch', 'constructoras'));
    }

    public function update(Request $request, Property $property)
    {
        $request->merge([
            'client_id' => $request->input('client_id') ?: null,
            'assigned_user_id' => $request->input('assigned_user_id') ?: null,
        ]);

        $validated = $request->validate($this->reglas($property));

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('properties', 'public');
        }

        // Ensure nullable FK fields are explicitly set (even as null) so they get saved
        if (!array_key_exists('client_id', $validated)) {
            $validated['client_id'] = null;
        }
        $this->aplicarMapa($validated, $property);
        $this->normalizar($validated);
        $property->update($validated);

        if ($request->ajax()) {
            return response()->json(['success' => true]);
        }

        if ($request->boolean('desde_alta')) {
            return redirect()->route('properties.show', $property)->with('success', 'Propiedad creada.');
        }

        return redirect()->route('properties.edit', $property)->with('success', 'Propiedad actualizada exitosamente');
    }

    /**
     * Reglas del alta y la edición (una sola lista: antes eran dos copias que ya se habían separado).
     * 2026-12-03 "capturar una vez": inmueble (piso, elevador, interior, m² exteriores, conservación, vista, bodega),
     * renta, situación legal y responsable del equipo. docs/funcionalidades/propiedades-captura.md
     */
    private function reglas(?Property $property = null): array
    {
        $id = $property?->id;

        return [
            // En el alta el título es opcional: si no se escribe se arma con tipo, operación y colonia
            'title' => [$property ? 'required' : 'nullable', 'string', 'max:255'],
            // Ganchos para concretar la cita (2026-12-04): hasta 3, con vigencia opcional
            'ganchos' => 'nullable|array|max:3',
            'ganchos.*.texto' => 'nullable|string|max:180',
            'ganchos.*.tipo' => 'nullable|in:' . implode(',', array_keys(Property::GANCHO_TIPOS)),
            'ganchos.*.hasta' => 'nullable|date',
            'price' => 'required|numeric|min:0',
            'address' => 'nullable|string|max:500',
            'interior_number' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100',
            'colony' => 'nullable|string|max:100',
            'zipcode' => 'nullable|string|max:10',
            'bedrooms' => 'nullable|integer|min:0',
            'bathrooms' => 'nullable|integer|min:0',
            'half_bathrooms' => 'nullable|integer|min:0',
            'area' => 'nullable|numeric|min:0',
            'construction_area' => 'nullable|numeric|min:0',
            'lot_area' => 'nullable|numeric|min:0',
            'exterior_area' => 'nullable|numeric|min:0',
            'parking' => 'nullable|integer|min:0',
            'floors' => 'nullable|integer|min:0',
            'floor_number' => 'nullable|integer|min:1|max:80',
            'has_elevator' => 'nullable|boolean',
            'has_storage' => 'nullable|boolean',
            'condition' => ['nullable', Rule::in(array_keys(Property::CONDITIONS))],
            'unit_position' => ['nullable', Rule::in(array_keys(Property::UNIT_POSITIONS))],
            'views' => ['nullable', Rule::in(array_keys(Property::VIEWS))],
            'year_built' => 'nullable|integer|min:1900|max:' . (date('Y') + 3),   // preventa: entrega en los próximos años
            'maintenance_fee' => 'nullable|numeric|min:0',
            'furnished' => 'nullable|string|in:sin_amueblar,semi_amueblado,amueblado',
            'amenities' => 'nullable|array',
            'amenities.*' => 'string',
            'status' => ['nullable', Rule::in(array_keys(Property::STATUSES))],
            'property_type' => ['nullable', 'string', Rule::in(array_keys(Property::PROPERTY_TYPES))],
            'operation_type' => ['nullable', 'string', Rule::in(array_keys(Property::OPERATION_TYPES))],
            'currency' => 'nullable|string|in:MXN,USD',
            'description' => 'nullable|string',
            'assigned_user_id' => 'nullable|exists:users,id',
            'client_id' => 'nullable|exists:clients,id',
            'market_colonia_id' => 'nullable|exists:market_colonias,id',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            // Las fotos se comprimen en el navegador (≤ ~1 MB); 15 MB por si un navegador no puede (igual que la edición)
            'photos' => 'nullable|array|max:20',
            'photos.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:15360',
            'google_maps_url' => ['nullable', 'string', 'max:1000', function ($a, $v, $fail) {
                if ($v && !\App\Services\GoogleMapsLinkService::esLigaValida($v)) $fail('La liga debe ser de Google Maps (maps.app.goo.gl/… o google.com/maps/…).');
            }],
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'owner_relation' => ['nullable', Rule::in(array_keys(Property::OWNER_RELATIONS))],
            'youtube_url' => 'nullable|url|max:500',
            'inmuebles24_ad_code' => 'nullable|string|max:50|unique:properties,inmuebles24_ad_code' . ($id ? ",{$id}" : ''),
            'easybroker_id' => 'nullable|string|max:50|unique:properties,easybroker_id' . ($id ? ",{$id}" : ''),
            // Renta
            'monthly_rent_price' => 'nullable|integer|min:0',
            'allows_pets' => 'nullable|boolean',
            'minimum_lease_months' => 'nullable|integer|min:1|max:60',
            'included_services' => 'nullable|array',
            'included_services.*' => ['string', Rule::in(array_keys(Property::SERVICIOS_RENTA))],
            'available_from' => 'nullable|date',
            // Legal
            'legal_status' => ['nullable', Rule::in(array_keys(Property::LEGAL_STATUSES))],
            'folio_real' => 'nullable|string|max:80',
            'escritura_numero' => 'nullable|string|max:60',
            'escritura_fecha' => 'nullable|date',
            'notario_nombre' => 'nullable|string|max:150',
            'notario_numero' => 'nullable|string|max:20',
            'notario_plaza' => 'nullable|string|max:100',
        ];
    }

    /**
     * Colonia y ciudad consistentes (antes se escribían a mano y no coincidían con el catálogo): con colonia del
     * catálogo, `colony` = su nombre; ciudad por default Ciudad de México. Título armado si viene vacío.
     */
    private function normalizar(array &$v): void
    {
        // Ganchos: sin renglones vacíos; si no queda ninguno, null
        if (array_key_exists('ganchos', $v)) {
            $g = collect($v['ganchos'] ?? [])->filter(fn ($x) => trim((string) ($x['texto'] ?? '')) !== '')
                ->map(fn ($x) => ['texto' => trim($x['texto']), 'tipo' => $x['tipo'] ?? null, 'hasta' => $x['hasta'] ?? null])->values()->all();
            $v['ganchos'] = $g ?: null;
        }

        $col = !empty($v['market_colonia_id']) ? MarketColonia::find($v['market_colonia_id']) : null;
        if ($col) {
            $v['colony'] = $col->name;
        }
        $v['city'] = trim((string) ($v['city'] ?? '')) ?: 'Ciudad de México';
        if (empty($v['title'])) {
            $tipo = mb_strtolower(Property::PROPERTY_TYPES[$v['property_type'] ?? 'House'] ?? 'Inmueble');
            $op = ($v['operation_type'] ?? 'sale') === 'sale' ? 'en venta' : 'en renta';
            $v['title'] = \Illuminate\Support\Str::ucfirst(trim("{$tipo} {$op}" . (($v['colony'] ?? null) ? " en {$v['colony']}" : '')));
        }
    }

    public function destroy(Property $property)
    {
        $property->delete();
        return redirect()->route('properties.index')->with('success', 'Propiedad eliminada exitosamente');
    }

    /**
     * Liga de Google Maps → coordenadas (2026-11-27). Si el navegador ya resolvió la liga (botón
     * "Autollenar"), llegan lat/lng; si no, se resuelve aquí. Borrar la liga borra las coordenadas.
     */
    private function aplicarMapa(array &$validated, ?Property $property = null): void
    {
        if (!array_key_exists('google_maps_url', $validated)) {
            return;
        }
        $url = trim((string) $validated['google_maps_url']);
        if ($url === '') {
            $validated['google_maps_url'] = $validated['latitude'] = $validated['longitude'] = null;
            return;
        }
        $cambio = !$property || $property->google_maps_url !== $url;
        if (empty($validated['latitude']) || empty($validated['longitude'])) {
            if (!$cambio && $property?->latitude) {
                $validated['latitude'] = $property->latitude;
                $validated['longitude'] = $property->longitude;
                return;
            }
            $datos = app(\App\Services\GoogleMapsLinkService::class)->resolver($url);
            $validated['latitude'] = $datos['lat'] ?? null;
            $validated['longitude'] = $datos['lng'] ?? null;
        }
    }

    /** POST JSON: resuelve una liga de Google Maps para autollenar la ubicación en el formulario. */
    public function mapsLookup(Request $request)
    {
        $request->validate(['url' => 'required|string|max:1000']);
        if (!\App\Services\GoogleMapsLinkService::esLigaValida($request->input('url'))) {
            return response()->json(['ok' => false, 'error' => 'Esa liga no es de Google Maps. Copia la del botón "Compartir" (maps.app.goo.gl/…) o la de la barra del navegador.'], 422);
        }
        $d = app(\App\Services\GoogleMapsLinkService::class)->resolver($request->input('url'));
        if (!$d) {
            return response()->json(['ok' => false, 'error' => 'No pude leer la ubicación de esa liga. Abre el lugar en Google Maps, toca "Compartir" y copia la liga.'], 422);
        }
        $d['market_colonia_id'] = $d['colony'] ? self::coloniaCatalogo($d['colony']) : null;
        $d['embed'] = $d['lat'] !== null ? \App\Services\GoogleMapsLinkService::embed($d['lat'], $d['lng']) : null;

        return response()->json(['ok' => true] + $d);
    }

    /** "Narvarte Poniente" → id del catálogo de colonias de valuación (sin acentos ni mayúsculas). */
    public static function coloniaCatalogo(string $colonia): ?int
    {
        $n = fn ($s) => \Illuminate\Support\Str::of($s)->ascii()->lower()->replaceMatches('/[^a-z0-9 ]/', '')->squish()->toString();
        $buscada = $n($colonia);
        return MarketColonia::all(['id', 'name'])->first(fn ($c) => $n($c->name) === $buscada)?->id;
    }

    public function fetchStreetView(Property $property, FetchStreetViewPhotoAction $action)
    {
        $property->load('photos');
        $saved = $action->execute($property, forceReplace: false);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $saved,
                'message' => $saved ? 'Foto de fachada generada.' : 'No se encontró imagery de Street View para esta dirección.',
                'photo_url' => $saved ? $property->photos()->latest()->first()?->path : null,
            ]);
        }

        return back()->with(
            $saved ? 'success' : 'warning',
            $saved ? 'Foto de fachada generada desde Street View.' : 'No hay imágenes de Street View para esta dirección. Verifica que la dirección sea correcta.'
        );
    }

    public function publishToEasyBroker(Property $property, EasyBrokerService $ebService)
    {
        $result = $ebService->publish($property);

        if (request()->expectsJson()) {
            return response()->json([
                'success'    => $result['success'],
                'message'    => $result['message'],
                'eb_status'  => $property->fresh()->easybroker_status,
                'public_url' => $property->fresh()->easybroker_public_url,
            ]);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function unpublishFromEasyBroker(Property $property, EasyBrokerService $ebService)
    {
        $result = $ebService->unpublish($property);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => $result['success'],
                'message' => $result['message'],
            ]);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function toggleFeatured(Property $property)
    {
        $property->update(['is_featured' => ! $property->is_featured]);

        $msg = $property->is_featured
            ? "✦ \"{$property->title}\" ahora es Destacada y aparece en el home."
            : "\"{$property->title}\" ya no es Destacada.";

        return back()->with('success', $msg);
    }

    public function scheduleVisit(Request $request, Property $property)
    {
        $validated = $request->validate([
            'client_id'               => 'required|exists:clients,id',
            'description'             => 'nullable|string|max:1000',
            // after_or_equal:today — hallazgo real 2026-10-01: sin esto, se podía agendar (y
            // mandar confirmación por correo) una "visita" con fecha ya pasada. Ver
            // docs/funcionalidades/ (flujo de visitas).
            'scheduled_at_date'       => 'required|date|after_or_equal:today',
            'scheduled_at_time'       => 'required|date_format:H:i',
            'duracion'                => 'nullable|integer|in:30,60,90,120',
            'asesor_id'               => 'nullable|exists:users,id',
            'send_confirmation_email' => 'nullable|boolean',
        ], [
            'scheduled_at_date.after_or_equal' => 'La fecha de la visita no puede ser anterior a hoy.',
        ]);

        $client = Client::findOrFail($validated['client_id']);
        $scheduled = \Carbon\Carbon::parse($validated['scheduled_at_date'] . ' ' . $validated['scheduled_at_time']);

        // Resolve asesor user data
        $asesorUser   = !empty($validated['asesor_id']) ? \App\Models\User::find($validated['asesor_id']) : null;
        $asesorNombre = $asesorUser?->name ?? auth()->user()->name ?? 'Tu asesor';
        $asesorEmail  = $asesorUser?->email ?? '';
        $asesorPhone  = $asesorUser?->phone ?? '';

        $interaction = \App\Models\Interaction::create([
            'client_id'               => $client->id,
            'property_id'             => $property->id,
            'user_id'                 => \Illuminate\Support\Facades\Auth::id(),
            'type'                    => 'visit',
            'description'             => $validated['description'] ?? "Visita agendada para {$property->address}",
            'scheduled_at'            => $scheduled,
            'visit_token'             => \Illuminate\Support\Str::uuid()->toString(),
            'send_confirmation_email' => $request->boolean('send_confirmation_email', true),
        ]);

        // Lead scoring
        app(\App\Services\LeadScoringService::class)->processEvent($client->id, 'visit_scheduled', ['source' => 'interaction']);

        // Passive scoring for property owner
        if ($property->owner && $property->owner->id !== $client->id) {
            app(\App\Services\LeadScoringService::class)->processEvent(
                $property->owner->id,
                'message_sent',
                ['source' => 'property_visit_scheduled', 'property_id' => $property->id]
            );
        }

        // Send confirmation email
        if ($interaction->send_confirmation_email && $client->email) {
            try {
                $duracion = (string) ($validated['duracion'] ?? '30');
                $addressParts = array_filter([$property->address ?? '', $property->colony ?? '', $property->city ?? 'CDMX']);
                $address = urlencode(implode(', ', $addressParts));
                $mapsUrl = $address ? "https://www.google.com/maps/search/?api=1&query={$address}" : '';

                \Illuminate\Support\Facades\Mail::to($client->email)->send(
                    new \App\Mail\V4\Mailables\CitaMail(
                        new \App\Mail\V4\Data\CitaData(
                            email: $client->email,
                            nombre: $client->name,
                            dia_semana: $scheduled->locale('es')->dayName,
                            dia: (string) $scheduled->day,
                            mes: $scheduled->locale('es')->monthName,
                            anio: (string) $scheduled->year,
                            hora: $scheduled->format('g:i A'),
                            duracion: $duracion,
                            direccion: $property->address ?? 'A coordinar',
                            colonia: $property->colony ?? '',
                            asesor: $asesorNombre,
                            visit_token: $interaction->visit_token,
                            maps_url: $mapsUrl,
                            asesor_email: $asesorEmail,
                            asesor_phone: $asesorPhone,
                        )
                    )
                );
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Visit confirmation email failed: ' . $e->getMessage());
            }
        }

        return redirect()->route('properties.show', $property)->with('success', "Visita agendada para {$client->name} el {$scheduled->format('d/m/Y')} a las {$scheduled->format('H:i')}.");
    }
}
