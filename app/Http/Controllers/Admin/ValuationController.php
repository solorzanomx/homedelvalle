<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Valuation\RecordClosedSaleAction;
use App\Http\Controllers\Controller;
use App\Models\MarketColonia;
use App\Services\PredioLookupService;
use App\Models\MarketComparable;
use App\Models\MarketZone;
use App\Models\Property;
use App\Models\PropertyValuation;
use App\Services\Valuation\ValuationEngine;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ValuationController extends Controller
{
    public function __construct(private ValuationEngine $engine) {}

    public function index(Request $request): View
    {
        $valuations = PropertyValuation::with(['property', 'creator', 'colonia.zone'])
            // Las archivadas (pruebas, duplicados) no estorban: solo con ?archivadas=1 (2026-11-29)
            ->when($request->boolean('archivadas'), fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
            ->when($request->filled('diagnosis'), fn($q) => $q->where('diagnosis', $request->diagnosis))
            ->latest()
            ->paginate(20);

        return view('admin.valuations.index', compact('valuations'));
    }

    /** Campos de la Opinión de Valor que ya están en la ficha de la propiedad (sin inventar los que falten). */
    public static function desdePropiedad(Property $p): array
    {
        $am = (array) ($p->amenities ?? []);
        $tiene = fn (string $k) => in_array($k, $am, true) ? true : null;

        return array_filter([
            'input_floor' => $p->floor_number,
            'input_has_elevator' => $p->has_elevator ?? $tiene('elevador'),
            'input_has_storage' => $p->has_storage ?? $tiene('bodega'),
            'input_m2_exterior' => $p->exterior_area !== null ? (float) $p->exterior_area : null,
            'input_condition' => $p->condition,
            'input_unit_position' => $p->unit_position,
            'input_views' => $p->views,
            'input_legal_status' => $p->legal_status,
            'input_maintenance_fee' => $p->maintenance_fee !== null ? (float) $p->maintenance_fee : null,
            'input_half_bathrooms' => $p->half_bathrooms,
            'input_has_rooftop' => $tiene('roof_garden'),
            'input_has_balcony' => $tiene('balcon') ?? $tiene('terraza'),
            'input_has_service_room' => $tiene('cuarto_servicio'),
            'input_has_gym' => $tiene('gym'),
            'input_has_pool' => $tiene('alberca'),
            'input_address' => $p->address ? trim($p->address . ($p->interior_number ? ' int. ' . $p->interior_number : '') . ($p->colony ? ', ' . $p->colony : '')) : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    public function create(Request $request): View
    {
        $property = $request->filled('property')
            ? Property::with('marketColonia')->findOrFail($request->property)
            : null;

        $colonias = MarketColonia::with('zone')
            ->published()
            ->orderBy('name')
            ->get()
            ->groupBy('zone.name');

        // Pre-fill values from property if provided
        $prefill = [];
        if ($property) {
            $prefill = [
                'input_colonia_id'    => $property->market_colonia_id,
                'input_bedrooms'      => $property->bedrooms,
                'input_bathrooms'     => $property->bathrooms,
                'input_parking'       => $property->parking,
                'input_area_total'    => $property->area,
                'input_area_privada'  => $property->construction_area,
                'input_type'          => match($property->property_type) {
                    'Apartment' => 'apartment',
                    'House'     => 'house',
                    'CondoHouse' => 'condo_house',
                    'Land'      => 'land',
                    'Office'    => 'office',
                    default     => null,
                },
                'input_age'           => $property->year_built ? (date('Y') - $property->year_built) : null,
            ];
        }

        // Viene de "Consulta de predios" (botón Opinión de Valor / Valuar depto): prellenar con
        // lo que dicen SEDUVI + catastro.
        $seduviPrefill = null;
        if ($request->filled('seduvi_calle') && $request->filled('seduvi_numero')) {
            $seduviPrefill = app(PredioLookupService::class)->paraValuacion(
                $request->seduvi_calle, $request->seduvi_numero, $request->seduvi_colonia, $request->seduvi_interior
            );
            if ($seduviPrefill && $seduviPrefill['encontrado']) {
                $f = $seduviPrefill['ficha'];
                $u = $seduviPrefill['unidad'];
                $esDepto = $u && $f['es_condominio'];
                // "CASA UNO", "CASA 2"… dentro de un condominio = casa en condominio (no depto): su terreno es el indiviso
                $esCasaCondo = $esDepto && preg_match('/\bCASA\b/i', (string) ($u['interior'] ?? $u['direccion'] ?? ''));
                $tipo = $request->input('tipo') ?: ($esCasaCondo ? 'condo_house' : ($esDepto ? 'apartment' : 'house'));
                $anio = $u['anio'] ?? $f['anio'];
                $prefill = array_filter([
                    'input_colonia_id'   => PredioLookupService::coloniaDeMercado($f['colonia'])?->id,
                    'input_type'         => $tipo,
                    'input_area_total'   => $esCasaCondo ? ($u['terreno'] ?: $u['construccion']) : ($esDepto ? $u['construccion'] : ($f['terreno'] ? round($f['terreno'], 1) : null)),
                    'input_area_privada' => $esDepto ? $u['construccion'] : ($f['construccion_total'] ? round($f['construccion_total'], 1) : null),
                    'input_age'          => $anio ? max(0, (int) date('Y') - (int) $anio) : null,
                    'input_address'      => trim($f['direccion'] . ($esDepto ? ' ' . $u['interior'] : '') . ', ' . $f['colonia']),
                ], fn ($v) => $v !== null) + $prefill;
            }
        }

        // Viene de una propiedad que ya tiene su ficha SEDUVI guardada (tarjeta "SEDUVI y catastro",
        // por dirección o cuenta catastral — 2026-11-27): usarla, aunque la dirección no se encuentre.
        if (!$seduviPrefill && $property) {
            $guardado = self::seduviDePropiedad($property->id);
            if ($guardado) {
                $seduviPrefill = $guardado;
                $f = $guardado['ficha'];
                $uG = $guardado['unidad'] ?? null;
                $terrenoG = ($uG && ($f['es_condominio'] ?? false)) ? ($uG['terreno'] ?? null) : $f['terreno'];
                $prefill['input_area_total'] = $prefill['input_area_total'] ?: ($property->lot_area ?: ($terrenoG ? round($terrenoG, 1) : null));
                $prefill['input_area_privada'] = $prefill['input_area_privada'] ?: (($uG && ($f['es_condominio'] ?? false)) ? ($uG['construccion'] ?? null) : ($f['construccion_total'] ?? null));
                if (!$prefill['input_type'] && $uG && ($f['es_condominio'] ?? false)) {
                    $prefill['input_type'] = preg_match('/\bCASA\b/i', (string) ($uG['interior'] ?? '')) ? 'condo_house' : 'apartment';
                }
                $prefill['input_colonia_id'] = $prefill['input_colonia_id'] ?: PredioLookupService::coloniaDeMercado($f['colonia'])?->id;
                $prefill['input_address'] = $prefill['input_address'] ?? trim(($property->address ?: $f['direccion']) . ', ' . ($property->colony ?: $f['colonia']));
            }
        }

        // Propiedades disponibles para vincular (selector en el form)
        $properties = Property::with('owner')
            ->orderBy('title')
            ->select('id', 'title', 'client_id', 'address', 'colony')
            ->get();

        // "Capturar una vez" (2026-12-03, docs/funcionalidades/propiedades-captura.md): lo que la propiedad ya sabe
        // (piso, elevador, m² exteriores, conservación, vista, legal, cuota, amenidades) llega precapturado.
        $valuation = $property ? new \App\Models\PropertyValuation(self::desdePropiedad($property)) : null;

        return view('admin.valuations.form', compact('property', 'colonias', 'prefill', 'properties', 'seduviPrefill', 'valuation'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'property_id'          => 'nullable|exists:properties,id',
            'input_colonia_id'     => 'nullable|exists:market_colonias,id',
            'input_colonia_raw'    => 'nullable|string|max:150',
            'input_address'        => 'nullable|string|max:250',
            'input_type'           => 'required|in:apartment,house,condo_house,land,office',
            'input_m2_total'       => 'required|numeric|min:10|max:5000',
            'input_m2_const'       => 'nullable|numeric|min:10|max:5000',
            'input_age_years'      => 'required|integer|min:0|max:150',
            'input_condition'      => 'required|in:excellent,good,fair,poor',
            'input_bedrooms'       => 'required|integer|min:0|max:20',
            'input_bathrooms'      => 'required|integer|min:0|max:20',
            'input_half_bathrooms' => 'nullable|integer|min:0|max:10',
            'input_parking'        => 'required|integer|min:0|max:10',
            'input_parking_type'       => 'nullable|in:regular,tandem,lift',
            'input_building_condition' => 'nullable|in:excellent,good,fair,poor',
            'input_floor'          => 'nullable|integer|min:1|max:50',
            'input_has_elevator'   => 'boolean',
            'input_has_rooftop'    => 'boolean',
            'input_has_balcony'    => 'boolean',
            'input_has_service_room' => 'boolean',
            'input_has_storage'    => 'boolean',
            'input_has_doorman'    => 'boolean',
            'input_has_intercom'   => 'boolean',
            'input_has_security_cameras' => 'boolean',
            'input_has_alarm'      => 'boolean',
            'input_has_gym'        => 'boolean',
            'input_has_pool'       => 'boolean',
            'input_has_lobby'      => 'boolean',
            'input_has_natural_gas'=> 'boolean',
            'input_has_cistern'    => 'boolean',
            'input_street_type'    => 'nullable|in:quiet,residential,principal,commercial,dead_end',
            'input_views'          => 'nullable|in:city,park,garden,street,interior',
            'input_legal_status'   => 'nullable|in:clear,mortgage,pending_deed,succession,unknown',
            'input_m2_exterior'    => 'nullable|numeric|min:0|max:2000',
            'input_water_supply'   => 'nullable|in:cisterna,tinaco,insuficiente',
            'input_maintenance_fee'=> 'nullable|integer|min:0|max:99999',
            'input_renovation_year'=> 'nullable|integer|min:1900|max:' . date('Y'),
            'input_base_price_override' => 'nullable|numeric|min:0|max:9999999',
            'input_unit_position'  => 'nullable|in:exterior,interior',
            'input_orientation'    => 'nullable|in:norte,noreste,este,sureste,sur,suroeste,oeste,noroeste',
            'input_seismic_status' => 'nullable|in:none,damaged_repaired,damaged_reinforced,unknown',
            'input_notes'          => 'nullable|string|max:1000',
            'seduvi_calle'         => 'nullable|string|max:150',
            'seduvi_numero'        => 'nullable|string|max:20',
            'seduvi_colonia'       => 'nullable|string|max:150',
            'seduvi_interior'      => 'nullable|string|max:60',
        ]);
        $data['seduvi_data'] = $this->consultarSeduvi($data);
        unset($data['seduvi_calle'], $data['seduvi_numero'], $data['seduvi_colonia'], $data['seduvi_interior']);

        $data['created_by']           = auth()->id();
        $data['input_has_elevator']   = $request->boolean('input_has_elevator');
        $data['input_has_rooftop']    = $request->boolean('input_has_rooftop');
        $data['input_has_balcony']    = $request->boolean('input_has_balcony');
        $data['input_has_service_room'] = $request->boolean('input_has_service_room');
        $data['input_has_storage']    = $request->boolean('input_has_storage');
        $data['input_has_doorman']    = $request->boolean('input_has_doorman');
        $data['input_has_intercom']   = $request->boolean('input_has_intercom');
        $data['input_has_security_cameras'] = $request->boolean('input_has_security_cameras');
        $data['input_has_alarm']      = $request->boolean('input_has_alarm');
        $data['input_has_gym']        = $request->boolean('input_has_gym');
        $data['input_has_pool']       = $request->boolean('input_has_pool');
        $data['input_has_lobby']      = $request->boolean('input_has_lobby');
        $data['input_has_natural_gas']= $request->boolean('input_has_natural_gas');
        $data['input_has_cistern']    = $request->boolean('input_has_cistern');
        $data['input_half_bathrooms'] = (int) $request->input('input_half_bathrooms', 0);
        // Nullify apartment-specific fields when not apartment
        if (($data['input_type'] ?? '') !== 'apartment') {
            $data['input_unit_position']  = null;
            $data['input_orientation']    = null;
            $data['input_seismic_status'] = null;
        }
        $data['input_parking_type'] = $request->input('input_parking_type', 'regular');
        // Only save building condition for apartments
        if (($data['input_type'] ?? '') !== 'apartment') {
            $data['input_building_condition'] = null;
        }

        $valuation = PropertyValuation::create($data);

        // Calcular inmediatamente
        $result = $this->engine->calculate($valuation);

        // Registrar actividad si hay propiedad con dueño vinculado
        $this->recordValuationActivity($valuation, 'created');

        if ($result->isInsufficient()) {
            return redirect()
                ->route('admin.valuations.show', $valuation)
                ->with('warning', 'Valuación creada, pero no se encontraron datos de mercado para esta colonia. Puedes continuar cuando haya precios registrados.');
        }

        return redirect()
            ->route('admin.valuations.show', $valuation)
            ->with('success', 'Valuación calculada correctamente.');
    }

    public function show(PropertyValuation $valuation): View
    {
        $valuation->load(['property.owner', 'creator', 'colonia.zone', 'snapshot', 'adjustments', 'comparables']);

        // Captación que referencia esta valuación (si existe)
        $captacion = \App\Models\Captacion::where('etapa3_valuation_id', $valuation->id)->first();

        // Ligar a cliente/inmueble y entregar (2026-12-15): lista de clientes (los más nuevos primero) y, ya elegido, sus inmuebles
        $dueno = $valuation->property?->owner;
        $clientes = $dueno ? collect() : \App\Models\Client::orderByDesc('created_at')->limit(500)->get(['id', 'name', 'phone']);
        $elegido = (! $dueno && request('cliente')) ? \App\Models\Client::with('ownedProperties:id,client_id,title,address,status')->find((int) request('cliente')) : null;

        return view('admin.valuations.show', compact('valuation', 'captacion', 'dueno', 'clientes', 'elegido'));
    }

    public function edit(PropertyValuation $valuation): View
    {
        $colonias = MarketColonia::with('zone')
            ->published()
            ->orderBy('name')
            ->get()
            ->groupBy('zone.name');

        $property = $valuation->property;

        $properties = Property::with('owner')
            ->orderBy('title')
            ->select('id', 'title', 'client_id', 'address', 'colony')
            ->get();

        return view('admin.valuations.form', compact('valuation', 'colonias', 'property', 'properties'));
    }

    public function update(Request $request, PropertyValuation $valuation): RedirectResponse
    {
        $data = $request->validate([
            'property_id'          => 'nullable|exists:properties,id',
            'input_colonia_id'     => 'nullable|exists:market_colonias,id',
            'input_colonia_raw'    => 'nullable|string|max:150',
            'input_address'        => 'nullable|string|max:250',
            'input_type'           => 'required|in:apartment,house,condo_house,land,office',
            'input_m2_total'       => 'required|numeric|min:10|max:5000',
            'input_m2_const'       => 'nullable|numeric|min:10|max:5000',
            'input_age_years'      => 'required|integer|min:0|max:150',
            'input_condition'      => 'required|in:excellent,good,fair,poor',
            'input_bedrooms'       => 'required|integer|min:0|max:20',
            'input_bathrooms'      => 'required|integer|min:0|max:20',
            'input_half_bathrooms' => 'nullable|integer|min:0|max:10',
            'input_parking'        => 'required|integer|min:0|max:10',
            'input_parking_type'       => 'nullable|in:regular,tandem,lift',
            'input_building_condition' => 'nullable|in:excellent,good,fair,poor',
            'input_floor'          => 'nullable|integer|min:1|max:50',
            'input_has_elevator'   => 'boolean',
            'input_has_rooftop'    => 'boolean',
            'input_has_balcony'    => 'boolean',
            'input_has_service_room' => 'boolean',
            'input_has_storage'    => 'boolean',
            'input_has_doorman'    => 'boolean',
            'input_has_intercom'   => 'boolean',
            'input_has_security_cameras' => 'boolean',
            'input_has_alarm'      => 'boolean',
            'input_has_gym'        => 'boolean',
            'input_has_pool'       => 'boolean',
            'input_has_lobby'      => 'boolean',
            'input_has_natural_gas'=> 'boolean',
            'input_has_cistern'    => 'boolean',
            'input_street_type'    => 'nullable|in:quiet,residential,principal,commercial,dead_end',
            'input_views'          => 'nullable|in:city,park,garden,street,interior',
            'input_legal_status'   => 'nullable|in:clear,mortgage,pending_deed,succession,unknown',
            'input_m2_exterior'    => 'nullable|numeric|min:0|max:2000',
            'input_water_supply'   => 'nullable|in:cisterna,tinaco,insuficiente',
            'input_maintenance_fee'=> 'nullable|integer|min:0|max:99999',
            'input_renovation_year'=> 'nullable|integer|min:1900|max:' . date('Y'),
            'input_base_price_override' => 'nullable|numeric|min:0|max:9999999',
            'input_unit_position'  => 'nullable|in:exterior,interior',
            'input_orientation'    => 'nullable|in:norte,noreste,este,sureste,sur,suroeste,oeste,noroeste',
            'input_seismic_status' => 'nullable|in:none,damaged_repaired,damaged_reinforced,unknown',
            'input_notes'          => 'nullable|string|max:1000',
            'seduvi_calle'         => 'nullable|string|max:150',
            'seduvi_numero'        => 'nullable|string|max:20',
            'seduvi_colonia'       => 'nullable|string|max:150',
            'seduvi_interior'      => 'nullable|string|max:60',
        ]);
        $data['seduvi_data'] = $this->consultarSeduvi($data);
        unset($data['seduvi_calle'], $data['seduvi_numero'], $data['seduvi_colonia'], $data['seduvi_interior']);

        $data['input_has_elevator']    = $request->boolean('input_has_elevator');
        $data['input_has_rooftop']     = $request->boolean('input_has_rooftop');
        $data['input_has_balcony']     = $request->boolean('input_has_balcony');
        $data['input_has_service_room']= $request->boolean('input_has_service_room');
        $data['input_has_storage']     = $request->boolean('input_has_storage');
        $data['input_has_doorman']     = $request->boolean('input_has_doorman');
        $data['input_has_intercom']    = $request->boolean('input_has_intercom');
        $data['input_has_security_cameras'] = $request->boolean('input_has_security_cameras');
        $data['input_has_alarm']       = $request->boolean('input_has_alarm');
        $data['input_has_gym']         = $request->boolean('input_has_gym');
        $data['input_has_pool']        = $request->boolean('input_has_pool');
        $data['input_has_lobby']       = $request->boolean('input_has_lobby');
        $data['input_has_natural_gas'] = $request->boolean('input_has_natural_gas');
        $data['input_has_cistern']     = $request->boolean('input_has_cistern');
        $data['input_half_bathrooms']  = (int) $request->input('input_half_bathrooms', 0);
        if (($data['input_type'] ?? '') !== 'apartment') {
            $data['input_unit_position']  = null;
            $data['input_orientation']    = null;
            $data['input_seismic_status'] = null;
        }
        $data['input_parking_type'] = $request->input('input_parking_type', 'regular');
        // Only save building condition for apartments
        if (($data['input_type'] ?? '') !== 'apartment') {
            $data['input_building_condition'] = null;
        }

        $oldPropertyId = $valuation->property_id;

        // Guardar property_id explícitamente (fuera del mass-assignment)
        $newPropertyId = $request->input('property_id') ?: null;
        $data['property_id'] = $newPropertyId;

        $valuation->update($data);

        // Segunda garantía: forzar guardado directo en DB
        if ($valuation->property_id !== $newPropertyId) {
            $valuation->forceFill(['property_id' => $newPropertyId])->save();
        }

        $result = $this->engine->calculate($valuation->fresh());

        // Si se vinculó (o cambió) la propiedad, registrar actividad
        if ($newPropertyId && $newPropertyId !== $oldPropertyId) {
            $this->recordValuationActivity($valuation->fresh(), 'linked');
        }

        $msg = $result->isInsufficient()
            ? 'Datos actualizados. Sin precios de mercado para recalcular.'
            : 'Valuación recalculada correctamente.';

        return redirect()
            ->route('admin.valuations.show', $valuation)
            ->with('success', $msg);
    }

    /** Cambiar estado: draft → final → delivered */
    public function updateStatus(Request $request, PropertyValuation $valuation): RedirectResponse
    {
        $request->validate(['status' => 'required|in:draft,final,delivered']);
        // Cifras fuera de lo razonable: no se finaliza ni entrega hasta revisarlas (2026-11-29)
        if ($request->status !== 'draft' && ! empty($valuation->base_meta['alerta'])) {
            return back()->with('error', $valuation->base_meta['alerta']);
        }

        $valuation->update([
            'status'       => $request->status,
            'delivered_at' => $request->status === 'delivered' ? now() : $valuation->delivered_at,
        ]);

        return back()->with('success', 'Estado actualizado.');
    }

    /** Archivar / desarchivar (pruebas, duplicados): sale de la lista sin borrarse. */
    public function archivar(PropertyValuation $valuation): RedirectResponse
    {
        $valuation->update(['archived_at' => $valuation->archived_at ? null : now()]);

        return back()->with('success', $valuation->archived_at ? 'Valuación archivada (no se borró; está en "Archivadas").' : 'Valuación de vuelta en la lista.');
    }

    public function destroy(PropertyValuation $valuation): RedirectResponse
    {
        $valuation->delete();

        return redirect()
            ->route('admin.valuations.index')
            ->with('success', 'Valuación eliminada.');
    }

    /** Generate and stream valuation PDF */
    public function pdf(PropertyValuation $valuation)
    {
        $valuation->load(['property', 'colonia.zone', 'adjustments']);

        // Portada + cuerpo (rediseño 2026-12-15). Se GUARDA en el disco privado y queda como documento del cliente
        // (antes solo se anotaba la ruta: el documento apuntaba a un archivo que no existía).
        $ruta = \App\Support\EntregaOpinionValor::guardarPdf($valuation, auth()->user());
        $pdf = \App\Support\SecureFiles::get($ruta);
        $filename = basename($ruta);

        // Registrar actividad de descarga en el timeline del cliente
        $this->recordValuationActivity($valuation, 'pdf_generated');

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /** Manual sale recording — for closed deals not tracked in Operations */
    public function recordSale(Request $request, PropertyValuation $valuation, RecordClosedSaleAction $action): RedirectResponse
    {
        $request->validate([
            'actual_sale_price' => 'required|numeric|min:1',
            'closed_at'         => 'nullable|date',
        ]);

        $action->execute(
            $valuation,
            (float) $request->actual_sale_price,
            $request->filled('closed_at') ? \Carbon\Carbon::parse($request->closed_at) : null,
        );

        return back()->with('success', 'Precio de cierre registrado. Comparable guardado.');
    }

    /** PATCH /{valuation}/authorize — ajuste de precio y autorización para presentación */
    public function authorizePrice(Request $request, PropertyValuation $valuation): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'price_override'       => 'nullable|numeric|min:100000|max:999999999',
            'price_override_notes' => 'nullable|string|max:1000',
            'action'               => 'required|in:save,authorize,clear',
        ]);

        $action = $request->input('action');

        if ($action === 'clear') {
            $valuation->update([
                'price_override'            => null,
                'price_override_notes'      => null,
                'price_override_by'         => null,
                'price_override_at'         => null,
                'price_override_authorized' => false,
            ]);

            return response()->json(['success' => true, 'message' => 'Ajuste eliminado. Se usará el precio calculado.']);
        }

        $valuation->update([
            'price_override'       => $request->input('price_override') ?: null,
            'price_override_notes' => $request->input('price_override_notes') ?: null,
        ]);

        if ($action === 'authorize') {
            $valuation->update([
                'price_override_authorized' => true,
                'price_override_by'         => auth()->id(),
                'price_override_at'         => now(),
            ]);

            return response()->json([
                'success'      => true,
                'authorized'   => true,
                'message'      => 'Precio autorizado para presentación.',
                'authorized_by'=> auth()->user()->name,
                'authorized_at'=> $valuation->price_override_at->format('d M Y H:i'),
                'final_price'  => number_format((int) $request->input('price_override'), 0, '.', ','),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Ajuste guardado.']);
    }

    /** Analytics dashboard — accuracy tracking by zone */
    /**
     * Consulta SEDUVI + catastro para la valuación: calle/número explícitos (bloque "Datos
     * oficiales del predio" del form) o, si no, la dirección escrita libre. 2026-11-26: pedido de
     * Alejandro — TODA valuación debe incluir lo que digan SEDUVI y catastro.
     */
    /** SEDUVI/catastro ya guardado en el Perfil técnico de la propiedad, o null. */
    private static function seduviDePropiedad(int $propertyId): ?array
    {
        $sd = \App\Models\PropertyDevelopmentProfile::where('property_id', $propertyId)->value('seduvi_data');
        $sd = is_string($sd) ? json_decode($sd, true) : $sd;
        return ($sd['encontrado'] ?? false) ? $sd : null;
    }

    private function consultarSeduvi(array $data): ?array
    {
        $colonia = $data['seduvi_colonia'] ?? null;
        if (!$colonia && !empty($data['input_colonia_id'])) {
            $colonia = MarketColonia::find($data['input_colonia_id'])?->name;
        }
        $colonia = $colonia ?: ($data['input_colonia_raw'] ?? null);

        try {
            $r = app(PredioLookupService::class)->paraValuacion(
                $data['seduvi_calle'] ?? null,
                $data['seduvi_numero'] ?? null,
                $colonia,
                $data['seduvi_interior'] ?? null,
                $data['input_address'] ?? null,
            );
            // Si por dirección no sale (ej. número con letra), usar lo que ya se guardó en la propiedad
            // (consulta por cuenta catastral) — 2026-11-27
            if ((!$r || !$r['encontrado']) && !empty($data['property_id'])) {
                return self::seduviDePropiedad((int) $data['property_id']) ?? $r;
            }
            return $r;
        } catch (\Throwable $e) {
            // La consulta es un extra: nunca debe impedir guardar la valuación.
            report($e);
            return null;
        }
    }

    public function analytics(): View
    {
        $closedValuations = PropertyValuation::with('colonia.zone')
            ->whereNotNull('actual_sale_price')
            ->whereNotNull('accuracy_pct')
            ->latest('sale_recorded_at')
            ->get();

        // Per-zone stats
        $zoneStats = $closedValuations
            ->groupBy(fn($v) => $v->colonia?->zone?->name ?? 'Sin zona')
            ->map(fn($group) => [
                'count'        => $group->count(),
                'avg_accuracy' => round($group->avg('accuracy_pct'), 1),
                'avg_sale'     => (int) $group->avg('actual_sale_price'),
                'above_count'  => $group->where('accuracy_pct', '>', 0)->count(),
                'below_count'  => $group->where('accuracy_pct', '<', 0)->count(),
            ]);

        // Own comparables count
        $ownComparables = MarketComparable::where('source', 'own')->count();

        return view('admin.valuations.analytics', compact('closedValuations', 'zoneStats', 'ownComparables'));
    }

    // ── Helpers privados ────────────────────────────────────────────────────────

    /**
     * Registra una interacción en el timeline del cliente dueño del inmueble.
     * $event: 'created' | 'linked' | 'pdf_generated'
     */
    private function recordValuationActivity(PropertyValuation $valuation, string $event): void
    {
        $property = $valuation->property ?? $valuation->load('property.owner')->property;
        $client   = $property?->owner;

        if (! $client) return;

        $folio  = 'OV-' . str_pad($valuation->id, 5, '0', STR_PAD_LEFT);
        $colonia = $valuation->colonia?->name ?? $valuation->input_colonia_raw ?? 'inmueble';
        $precio  = $valuation->suggested_list_price
            ? ' — Valor estimado: $' . number_format($valuation->suggested_list_price) . ' MXN'
            : '';

        $description = match($event) {
            'created'       => "Se generó la Opinión de Valor {$folio} para {$colonia}{$precio}.",
            'linked'        => "La Opinión de Valor {$folio} fue vinculada a este inmueble ({$colonia}{$precio}).",
            'pdf_generated' => "Se generó el PDF de la Opinión de Valor {$folio} ({$colonia}{$precio}).",
            default         => "Actividad en Opinión de Valor {$folio}.",
        };

        \App\Models\Interaction::create([
            'client_id'    => $client->id,
            'property_id'  => $property->id,
            'valuation_id' => $valuation->id,
            'user_id'      => auth()->id(),
            'type'         => 'valuation',
            'description'  => $description,
        ]);
    }

    /**
     * Crea/actualiza un registro de Document tipo 'opinion_valor' para el cliente.
     */
    private function recordValuationDocument(PropertyValuation $valuation, string $filename): void
    {
        $property = $valuation->property;
        $client   = $property?->owner;

        if (! $client) return;

        $folio = 'OV-' . str_pad($valuation->id, 5, '0', STR_PAD_LEFT);

        // Upsert: si ya existe un doc de esta valuación, actualizarlo
        \App\Models\Document::updateOrCreate(
            ['valuation_id' => $valuation->id, 'category' => 'opinion_valor'],
            [
                'client_id'   => $client->id,
                'property_id' => $property?->id,
                'uploaded_by' => auth()->id(),
                'label'       => "Opinión de Valor {$folio}",
                'file_path'   => 'valuations/' . $filename,
                'file_name'   => $filename,
                'mime_type'   => 'application/pdf',
                'file_size'   => 0,
                'status'      => 'verified',
            ]
        );
    }
}
