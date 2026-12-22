<?php

namespace App\Http\Controllers;

use App\Models\Broker;
use App\Support\BenitoJuarezColonias;
use App\Support\BrokerCuestionario;
use App\Support\InmuebleLead;
use App\Support\SecureFiles;
use Illuminate\Http\Request;

/**
 * Cuestionario de un broker de Brokers Externos (liga con su token, sin cuenta). Se guarda directo en su ficha.
 * Desde 2026-12-22 pregunta lo que sirve para filtrar (qué opera, tipos, rango, zonas, clientes) y sus credenciales
 * (AMPI, CONOCER, registro estatal, constancia). docs/funcionalidades/brokers-externos.md
 */
class BrokerSelfUpdateController extends Controller
{
    public function show(string $token)
    {
        $broker = Broker::where('verification_token', $token)->firstOrFail();

        if (! BrokerCuestionario::abierto($broker)) {
            return view('broker-verificacion.already-completed', ['lead' => $broker]);
        }

        return view('broker-verificacion.cuestionario', [
            'broker' => $broker, 'token' => $token,
            'colonias' => BenitoJuarezColonias::grouped(),
            'alcaldias' => array_values(array_diff(InmuebleLead::ALCALDIAS, ['Benito Juárez', 'Fuera de la CDMX'])),
        ]);
    }

    public function submit(Request $request, string $token)
    {
        $broker = Broker::where('verification_token', $token)->firstOrFail();

        if (! BrokerCuestionario::abierto($broker)) {
            return view('broker-verificacion.already-completed', ['lead' => $broker]);
        }

        // Sitio web sin «https://» también vale (antes «www.algo.com» rebotaba)
        if ($request->filled('website') && ! preg_match('#^https?://#i', $request->input('website'))) {
            $request->merge(['website' => 'https://' . trim($request->input('website'))]);
        }

        $v = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'operaciones' => 'required|array|min:1',
            'operaciones.*' => 'in:' . implode(',', array_keys(BrokerCuestionario::OPERACIONES)),
            'tipos_inmueble' => 'required|array|min:1',
            'tipos_inmueble.*' => 'in:' . implode(',', array_keys(BrokerCuestionario::TIPOS)),
            'precio_min' => 'nullable|integer|min:0|max:2000000000',
            'precio_max' => 'nullable|integer|min:0|max:2000000000',
            'zonas' => 'nullable|array',
            'zonas.*' => 'string|max:80',
            'otras_zonas' => 'nullable|string|max:255',
            'tipos_cliente' => 'nullable|array',
            'tipos_cliente.*' => 'in:' . implode(',', array_keys(BrokerCuestionario::CLIENTES)),
            'operations_per_year' => 'nullable|in:1-5,6-15,15+',
            'ampi' => 'required|in:0,1',
            'ampi_seccion' => 'nullable|string|max:100',
            'ampi_numero' => 'nullable|string|max:50',
            'conocer' => 'required|in:0,1',
            'registro_estado' => 'nullable|string|max:60',
            'license_number' => 'nullable|string|max:100',
            'constancia' => 'nullable|file|mimes:pdf,jpg,jpeg,png,heic,webp|max:10240',
            'comparte_comision' => 'required|in:0,1',
            'birth_day' => 'required|integer|min:1|max:31',
            'birth_month' => 'required|integer|min:1|max:12',
            'privacidad' => 'accepted',
        ], [
            'operaciones.required' => 'Elige si haces venta, renta o ambas.',
            'tipos_inmueble.required' => 'Elige al menos un tipo de inmueble.',
            'birth_day.required' => 'Elige el día de tu cumpleaños.',
            'birth_month.required' => 'Elige el mes de tu cumpleaños.',
            'privacidad.accepted' => 'Para guardar tus datos necesitamos que aceptes el Aviso de Privacidad.',
        ]);

        $validas = array_merge(BenitoJuarezColonias::validValues(), \App\Support\InmuebleLead::ALCALDIAS);
        $zonas = array_values(array_intersect((array) ($v['zonas'] ?? []), $validas));

        $birthDate = $broker->birth_date;
        if (! empty($v['birth_day']) && ! empty($v['birth_month'])) {
            try {
                $birthDate = \Carbon\Carbon::createSafe(2000, (int) $v['birth_month'], (int) $v['birth_day']);   // solo día y mes
            } catch (\Throwable) {
            }
        }

        $min = $v['precio_min'] ?? null;
        $max = $v['precio_max'] ?? null;
        if ($min && $max && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $datos = [
            'name' => $v['name'],
            'company_name' => $v['company_name'] ?? null,
            'phone' => $v['phone'] ?? $broker->phone,
            'website' => $v['website'] ?? null,
            'operaciones' => $v['operaciones'],
            'tipos_inmueble' => $v['tipos_inmueble'],
            'precio_min' => $min,
            'precio_max' => $max,
            'interest_zones' => $zonas,
            'otras_zonas' => $v['otras_zonas'] ?? null,
            'tipos_cliente' => $v['tipos_cliente'] ?? [],
            'operations_per_year' => $v['operations_per_year'] ?? null,
            'ampi' => $v['ampi'] === '1',
            'ampi_seccion' => $v['ampi'] === '1' ? ($v['ampi_seccion'] ?? null) : null,
            'ampi_numero' => $v['ampi'] === '1' ? ($v['ampi_numero'] ?? null) : null,
            'conocer' => $v['conocer'] === '1',
            'registro_estado' => $v['registro_estado'] ?? null,
            'license_number' => $v['license_number'] ?? null,
            'comparte_comision' => $v['comparte_comision'] === '1',
            'birth_date' => $birthDate,
            'privacidad_aceptada_at' => now(),
            'verification_completed_at' => now(),
        ];
        if ($request->hasFile('constancia')) {
            $datos['constancia_path'] = SecureFiles::store($request->file('constancia'), 'brokers/constancias');
            $datos['credenciales_revisadas_at'] = null;   // constancia nueva: hay que volver a revisarla
        }
        $broker->update($datos);

        BrokerCuestionario::avisarEquipo('Broker llenó su cuestionario',
            "{$broker->name} confirmó sus datos" . (($datos['ampi'] || $datos['conocer']) ? ' y dice tener credenciales: revísalas.' : '.'),
            route('brokers.show', $broker), ['broker_id' => $broker->id]);

        return view('broker-verificacion.thank-you');
    }
}
