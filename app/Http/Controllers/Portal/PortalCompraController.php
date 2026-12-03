<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use App\Services\ClientPortalService;
use Illuminate\Support\Facades\Auth;

class PortalCompraController extends Controller
{
    public function __construct(protected ClientPortalService $portalService) {}

    public function show()
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        if (!$client) {
            return redirect()->route('portal.dashboard');
        }

        $operation = Operation::where('secondary_client_id', $client->id)
            ->orWhereHas('purchaseOffers', fn ($q) => $q->where('client_id', $client->id))
            ->with(['property', 'purchaseOffers' => fn ($q) => $q->where('client_id', $client->id)])
            ->latest()
            ->first();

        if (!$operation) {
            return redirect()->route('portal.dashboard');
        }

        $property = $operation->property;
        $stage    = $operation->stage;
        $offer    = $operation->purchaseOffers->sortByDesc('offered_at')->first();

        return view('portal.mi-compra', compact('client', 'property', 'operation', 'stage', 'offer'));
    }

    /** Mi búsqueda (2026-12-03): rango, tipo, colonias y si quiere que le avisemos de opciones nuevas. */
    public function guardarBusqueda(\Illuminate\Http\Request $request)
    {
        $client = app(\App\Services\ClientPortalService::class)->getClientForUser(\Illuminate\Support\Facades\Auth::user());
        abort_unless($client, 403);
        $d = $request->validate([
            'budget_min' => 'nullable|string|max:20', 'budget_max' => 'nullable|string|max:20',
            'property_type' => 'nullable|in:Departamento,Casa,Casa en condominio,Terreno,Oficina,Local',
            'zone_of_interest' => 'nullable|string|max:250',
            'avisar_correo' => 'nullable|boolean', 'avisar_whatsapp' => 'nullable|boolean',
        ]);
        $num = fn ($v) => ($n = (float) preg_replace('/\D/', '', (string) $v)) > 0 ? $n : null;
        [$min, $max] = [$num($d['budget_min'] ?? null), $num($d['budget_max'] ?? null)];
        if ($min && $max && $min > $max) {
            [$min, $max] = [$max, $min];
        }
        $client->update(['budget_min' => $min, 'budget_max' => $max, 'property_type' => $d['property_type'] ?? null, 'zone_of_interest' => $d['zone_of_interest'] ?? null]);
        // Permiso por canal (mismo registro que la cartera y Enviar a interesados)
        if ($client->email) {
            \App\Models\ContactConsent::registrar('email', $request->boolean('avisar_correo') ? 'optin' : 'optout', $client->email, null, 'portal');
        }
        if ($tel = $client->whatsapp ?: $client->phone) {
            \App\Models\ContactConsent::registrar('whatsapp', $request->boolean('avisar_whatsapp') ? 'optin' : 'optout', $client->email, $tel, 'portal');
        }

        return redirect()->route('portal.dashboard')->with('success', 'Guardamos tu búsqueda. Te mostramos lo que cuadra con ella.');
    }
}
