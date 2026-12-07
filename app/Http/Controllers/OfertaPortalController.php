<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Operation;
use App\Support\PortalOferta;
use Illuminate\Http\Request;

/**
 * El asesor habilita (o quita) a un comprador para hacer su Carta Oferta desde el Portal por el inmueble de esta
 * operación de venta (2026-12-07, docs/funcionalidades/oferta-desde-portal.md).
 */
class OfertaPortalController extends Controller
{
    public function habilitar(Request $request, Operation $operation)
    {
        abort_unless($operation->type === 'venta' && $operation->property_id, 422, 'Solo operaciones de venta con inmueble.');
        $d = $request->validate(['client_id' => 'required|exists:clients,id']);
        abort_if((int) $d['client_id'] === (int) $operation->client_id, 422, 'El propietario no puede ofertar por su propio inmueble.');
        $c = Client::findOrFail($d['client_id']);
        PortalOferta::habilitar($operation, $c);

        $msg = $c->name . ' ya puede hacer su oferta desde su Portal (Mi proceso de compra).';
        if (! $c->user_id) {
            $msg .= ' Ojo: todavía no tiene acceso al Portal; créaselo desde su ficha o genérale la oferta tú aquí.';
        } elseif (! in_array('compra', (array) ($c->interest_types ?? []), true)) {
            $msg .= ' Ojo: su ficha no dice que es comprador (Le interesa: Compra); márcalo para que vea su proceso de compra en el Portal.';
        }

        return redirect()->route('operations.show', $operation)->with('success', $msg);
    }

    public function quitar(Operation $operation, Client $client)
    {
        PortalOferta::quitar($operation, $client);

        return redirect()->route('operations.show', $operation)->with('success', $client->name . ' ya no ve este inmueble para ofertar en su Portal (sus ofertas hechas se conservan).');
    }
}
