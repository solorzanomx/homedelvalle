<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyListingStrategy;
use App\Services\Marketing\ListingStrategyService;
use App\Services\Property\OtraOperacionService;
use Illuminate\Http\Request;

/**
 * Pestaña "Estrategia" + "Publicar también en renta/venta" (2026-11-27).
 * Ver docs/funcionalidades/estrategia-anuncio.md.
 */
class PropertyStrategyController extends Controller
{
    /** Genera una versión nueva. La llamada a Claude corre DESPUÉS de responder (tarda ~1 min). */
    public function generate(Request $request, Property $property, ListingStrategyService $svc)
    {
        // Observaciones del broker: se guardan en la propiedad y Claude las toma con prioridad
        // sobre los datos capturados (ej. "se compró y remodeló al 100%, no es nueva").
        $v = $request->validate(['strategy_notes' => 'nullable|string|max:2000']);
        if ($request->has('strategy_notes')) {
            $property->update(['strategy_notes' => trim((string) ($v['strategy_notes'] ?? '')) ?: null]);
        }
        if ($request->input('accion') === 'guardar') {
            return $this->volver($property)->with('success', 'Observaciones guardadas. Se usarán en la próxima estrategia que generes.');
        }

        $enCurso = PropertyListingStrategy::where('property_id', $property->id)
            ->where('status', 'generating')->where('created_at', '>=', now()->subMinutes(15))->exists();
        if ($enCurso) {
            return $this->volver($property)->with('error', 'Ya se está generando una estrategia para esta propiedad. Espera a que termine.');
        }

        $s = $svc->iniciar($property, auth()->id());

        dispatch(function () use ($s) {
            @set_time_limit(900); // investigación + estrategia + paquete para constructoras
            app(ListingStrategyService::class)->generar($s);
        })->afterResponse();

        return $this->volver($property)->with('success', 'Generando la estrategia con Claude (primero investiga el mercado en la web y luego escribe: tarda de 2 a 5 minutos). La página se actualiza sola.');
    }

    public function status(Property $property, PropertyListingStrategy $strategy)
    {
        abort_unless($strategy->property_id === $property->id, 404);
        // Si el proceso murió (timeout del servidor), no dejarlo "generando" para siempre
        if ($strategy->status === 'generating' && $strategy->created_at->lt(now()->subMinutes(15))) {
            $strategy->update(['status' => 'error', 'error' => 'La generación no terminó (tiempo agotado). Intenta de nuevo.']);
        }
        return response()->json(['status' => $strategy->status, 'error' => $strategy->error]);
    }

    public function apply(Request $request, Property $property, PropertyListingStrategy $strategy, ListingStrategyService $svc)
    {
        abort_unless($strategy->property_id === $property->id, 404);
        $v = $request->validate([
            'titulo'      => 'nullable|in:' . implode(',', array_keys(ListingStrategyService::LIMITES)),
            'descripcion' => 'nullable|boolean',
        ]);
        $cambios = $svc->aplicar($strategy, $v['titulo'] ?? null, (bool) ($v['descripcion'] ?? false), auth()->id());
        if (!$cambios) {
            return $this->volver($property)->with('error', 'Elige el título y/o la descripción que quieres aplicar.');
        }
        $msg = 'Anuncio actualizado (' . implode(' y ', array_map(fn ($k) => $k === 'title' ? 'título' : 'descripción', array_keys($cambios))) . ').';
        if ($property->easybroker_id) {
            $msg .= ' Recuerda sincronizar EasyBroker en "Media e Integraciones".';
        }
        return $this->volver($property)->with('success', $msg);
    }

    public function otraOperacion(Request $request, Property $property, OtraOperacionService $svc)
    {
        $op = OtraOperacionService::otraOperacion($property);
        $v = $request->validate(['precio' => 'required|numeric|min:1'], [
            'precio.required' => 'Escribe el precio de ' . ($op === 'sale' ? 'venta' : 'renta mensual') . '.',
        ]);
        try {
            $nueva = $svc->duplicar($property, (float) $v['precio']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('properties.edit', $nueva)->with('success',
            'Listo: se creó la publicación en ' . $nueva->operation_label . ' (En captación). Revisa título, descripción y fotos, genera su estrategia y publícala. '
            . 'Cuando una de las dos se venda o rente, la otra se archiva sola.');
    }

    private function volver(Property $property)
    {
        return redirect()->to(route('properties.edit', $property) . '#estrategia');
    }
}
