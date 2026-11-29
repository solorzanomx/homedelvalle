<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyDevelopmentProfile;
use App\Services\ConstructorValuationService;
use App\Services\PredioLookupService;
use App\Services\SeduviFichaPdfService;
use Illuminate\Http\Request;

class PropertyDevelopmentProfileController extends Controller
{
    public function edit(Property $property)
    {
        $profile = $property->developmentProfile?->load('seduviDocument');
        $zonificaciones = (new ConstructorValuationService())->getZonificaciones();
        // Calle/número para la consulta SEDUVI: los guardados o, si no, los de la dirección de la propiedad
        $dirParse = PredioLookupService::parsearDireccion($property->address);

        return view('properties.development-profile', compact('property', 'profile', 'zonificaciones', 'dirParse'));
    }

    public function update(Request $request, Property $property)
    {
        $validated = $request->validate([
            'frente' => 'nullable|numeric|min:0',
            'fondo' => 'nullable|numeric|min:0',
            'forma_terreno' => 'nullable|string|max:50',
            'uso_suelo' => 'nullable|string|max:100',
            'zonificacion_key' => 'nullable|string|max:50',
            'cos' => 'nullable|numeric|min:0|max:100',
            'cus' => 'nullable|numeric|min:0|max:100',
            'niveles_permitidos' => 'nullable|integer|min:0|max:255',
            'restricciones' => 'nullable|string',
            'colindancias' => 'nullable|string',
            'servicios' => 'nullable|string',
            'libre_gravamen' => 'nullable|in:0,1',
            'situacion_legal' => 'nullable|string',
            'notes' => 'nullable|string',
            'seduvi_calle' => 'nullable|string|max:150',
            'seduvi_numero' => 'nullable|string|max:20',
            'ocultar_numero' => 'nullable|boolean',
            'entre_calles' => 'nullable|string|max:200',
            'superficie_escritura' => 'nullable|numeric|min:0|max:100000',
            'esquemas' => 'nullable|array',
            'esquemas.*' => 'in:' . implode(',', array_keys(PropertyDevelopmentProfile::ESQUEMAS)),
            'entorno' => 'nullable|string|max:2000',
            'precio_venta_m2' => 'nullable|numeric|min:0|max:1000000',
        ]);
        $validated['ocultar_numero'] = $request->boolean('ocultar_numero');
        $validated['esquemas'] = $validated['esquemas'] ?? [];

        // Tres estados reales (sí / no / sin verificar) — un select con value=""
        // para "sin verificar" no pasa por 'boolean', se normaliza aquí.
        $validated['libre_gravamen'] = $request->filled('libre_gravamen') ? $request->boolean('libre_gravamen') : null;

        // Si eligió una zonificación conocida y no llenó COS/CUS/niveles a mano,
        // se precargan desde el catálogo — puede sobreescribirlos si el predio
        // tiene alguna variante particular.
        if (!empty($validated['zonificacion_key'])) {
            $catalogo = ConstructorValuationService::ZONIFICACIONES[$validated['zonificacion_key']] ?? null;
            if ($catalogo) {
                $validated['cos'] = $validated['cos'] ?? $catalogo['cos'];
                $validated['cus'] = $validated['cus'] ?? $catalogo['cus'];
                $validated['niveles_permitidos'] = $validated['niveles_permitidos'] ?? $catalogo['pisos'];
            }
        }

        $profile = $property->developmentProfile()->updateOrCreate(
            ['property_id' => $property->id],
            $validated
        );

        if ($request->input('accion') === 'seduvi') {
            return $this->traerSeduvi($property, $profile);
        }

        return redirect()->route('properties.show', $property)->with('success', 'Perfil técnico actualizado.');
    }

    /**
     * Botón "Traer datos de SEDUVI": consulta SEDUVI + catastro, llena la normativa con los
     * valores OFICIALES (sobrescribe COS/CUS/niveles) y guarda la ficha oficial en PDF como
     * documento de la propiedad. 2026-11-27, ver docs/funcionalidades/ficha-tecnica-constructoras.md
     */
    private function traerSeduvi(Property $property, PropertyDevelopmentProfile $profile)
    {
        $r = app(\App\Services\PredioSeduviService::class)->aplicar(
            $property, $profile->seduvi_calle, $profile->seduvi_numero, request('seduvi_cuenta')
        );
        $volver = redirect()->route('properties.development-profile.edit', $property);
        if ($r['ok']) $volver->with('success', $r['msg']);
        if ($r['error']) $volver->with('error', $r['error']);
        return $volver;
    }

    /** "Sugerir accesos cercanos": Metro, Metrobús, avenidas y comercio desde OpenStreetMap. Solo sugiere (JSON). */
    public function accesos(Property $property)
    {
        $c = \App\Services\AccesosCercanosService::coordenadas($property);
        if (! $c) {
            return response()->json(['error' => 'El inmueble no tiene ubicación. Pega su liga de Google Maps en la propiedad o trae los datos de SEDUVI.'], 422);
        }
        @set_time_limit(90);   // hasta 3 servidores de OpenStreetMap × 20 s
        $r = app(\App\Services\AccesosCercanosService::class)->sugerir($c['lat'], $c['lng']);
        if (! $r || $r['texto'] === '') {
            return response()->json(['error' => 'No pude consultar los accesos ahora. Escríbelos a mano o vuelve a intentar en unos minutos.'], 503);
        }

        return response()->json(['texto' => $r['texto']]);
    }
}
