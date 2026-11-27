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
        $volver = redirect()->route('properties.development-profile.edit', $property);

        $sd = app(PredioLookupService::class)->paraValuacion(
            $profile->seduvi_calle, $profile->seduvi_numero, $property->colony, null, $property->address
        );
        if (!$sd || !$sd['encontrado']) {
            return $volver->with('error', 'No encontramos el predio en SEDUVI/catastro. Revisa la calle y el número exterior.');
        }

        $f = $sd['ficha'];
        $cambios = ['seduvi_data' => $sd];
        if ($f['niveles'] !== null && $f['area_libre'] !== null) {
            $cos = round(1 - $f['area_libre'] / 100, 2);
            $clave = \App\Support\FichaPredioData::claveUso((string) $f['uso']) . " {$f['niveles']}/{$f['area_libre']}";
            $cambios += [
                'uso_suelo'          => $clave . ' · ' . $f['uso'],
                'niveles_permitidos' => $f['niveles'],
                'cos'                => $cos,
                'cus'                => round($cos * $f['niveles'], 2),
                'zonificacion_key'   => collect(ConstructorValuationService::ZONIFICACIONES)->search(fn ($z) => ($z['clave'] ?? null) === $clave) ?: null,
            ];
        }
        $profile->update($cambios);

        // Superficie del terreno en la propiedad, solo si estaba vacía
        if (!$property->lot_area && $f['terreno']) {
            $property->update(['lot_area' => round($f['terreno'], 2)]);
        }

        $msg = "Datos de SEDUVI aplicados: {$f['direccion']} · " . ($cambios['uso_suelo'] ?? 'sin zonificación') . ' · ' . number_format((float) $f['terreno'], 0) . ' m².';

        if (!SeduviFichaPdfService::ligaValida($f['liga_seduvi'] ?? null)) {
            return $volver->with('success', $msg)->with('error', 'SEDUVI no tiene liga de ficha para este predio: no se guardó el PDF.');
        }
        try {
            $doc = app(SeduviFichaPdfService::class)->guardar($property, $f['liga_seduvi']);
            $profile->update(['seduvi_document_id' => $doc->id]);
            $msg .= ' Ficha oficial de SEDUVI guardada en PDF.';
        } catch (\Throwable $e) {
            report($e);
            return $volver->with('success', $msg)->with('error', 'No se pudo guardar el PDF de SEDUVI (' . $e->getMessage() . '). Los datos sí se guardaron; intenta de nuevo más tarde.');
        }

        return $volver->with('success', $msg);
    }
}
