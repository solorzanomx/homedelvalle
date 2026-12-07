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
    /**
     * Crear la operación de venta de un inmueble que ya se promueve pero nunca pasó por la captación (2026-12-07): sin
     * ella no hay dónde generar la Carta Oferta ni habilitar al comprador. Nace en Publicación; nunca duplica una activa.
     */
    public function crearVenta(\App\Models\Property $property)
    {
        $activa = Operation::where('type', 'venta')->where('property_id', $property->id)->where('status', 'active')->first();
        if ($activa) {
            return redirect()->route('operations.show', $activa)->with('success', 'Este inmueble ya tenía su operación de venta.');
        }
        abort_unless($property->client_id, 422, 'Primero asigna al propietario en la ficha del inmueble.');
        $op = Operation::create([
            'type' => 'venta', 'stage' => 'publicacion', 'phase' => Operation::PHASE_MAP['publicacion'] ?? 'operacion', 'status' => 'active',
            'property_id' => $property->id, 'client_id' => $property->client_id, 'user_id' => auth()->id(),
            'amount' => $property->price, 'currency' => $property->currency ?: 'MXN',
            'notes' => 'Creada desde la ficha del inmueble (ya estaba en promoción, sin captación en el sistema).',
        ]);
        $svc = app(\App\Services\OperationChecklistService::class);
        $svc->initializeChecklistForStage($op, 'publicacion');
        \App\Models\OperationStageLog::create(['operation_id' => $op->id, 'user_id' => auth()->id(), 'to_stage' => 'publicacion',
            'to_phase' => $op->phase, 'notes' => 'Operación de venta creada desde la ficha del inmueble']);

        return redirect()->route('operations.show', $op)->with('success', 'Listo: operación de venta creada. Ya puedes habilitar compradores y generar ofertas.');
    }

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

    /** Acompañante (papá, abogado…) que ve el proceso del comprador en su propio Portal, solo lectura. */
    public function acompanante(Request $request, Operation $operation)
    {
        $d = $request->validate([
            'comprador_id' => 'required|exists:clients,id',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:30',
            'relacion' => 'nullable|in:' . implode(',', array_keys(\App\Models\CompraAcompanante::RELACIONES)),
        ], ['email.required' => 'El acompañante necesita correo para entrar a su Portal.']);
        $comprador = Client::findOrFail($d['comprador_id']);
        abort_unless(PortalOferta::habilitado($operation, $comprador) || $operation->purchaseOffers()->where('client_id', $comprador->id)->exists(), 422,
            'Primero habilita al comprador en esta operación.');
        $a = PortalOferta::agregarAcompanante($comprador, $d, $request->user()?->id);

        return redirect()->route('operations.show', $operation)->with('success', $a->name . ' ya puede ver la compra de ' . $comprador->name
            . ($a->user_id ? ' en su Portal.' : '. Falta su acceso: abre su ficha y usa «Crear acceso (correo)» o «💬 WhatsApp» en Portal.'));
    }

    public function quitarAcompanante(Operation $operation, \App\Models\CompraAcompanante $acompanante)
    {
        $n = $acompanante->acompanante?->name;
        $acompanante->delete();

        return redirect()->route('operations.show', $operation)->with('success', ($n ?: 'El acompañante') . ' ya no ve esta compra (su ficha se conserva).');
    }

    /**
     * WhatsApp al comprador, lo manda el asesor (nunca automático): 'confirmar' = liga para confirmar la oferta que le
     * llenó; 'respuesta' = aviso de que el propietario aceptó o no.
     */
    public function whatsapp(Operation $operation, \App\Models\PurchaseOffer $purchaseOffer, string $para)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id && $purchaseOffer->client, 404);
        $c = $purchaseOffer->client;
        $tel = \App\Support\LeadResumen::tel10($c->whatsapp ?: $c->phone);
        abort_unless($tel, 404, 'El comprador no tiene teléfono en su ficha.');
        $nombre = explode(' ', trim((string) $c->name))[0] ?: '';
        $inmueble = $operation->property?->title ?? 'el inmueble';
        $portal = rtrim(config('portal.url', 'https://miportal.homedelvalle.mx'), '/');

        $texto = match ($para) {
            'confirmar' => 'Hola' . ($nombre ? " {$nombre}" : '') . ', ' . ($purchaseOffer->hecha_por ? \Illuminate\Support\Str::before($purchaseOffer->hecha_por, ' (') . ' llenó tu Carta Oferta' : 'te preparé tu Carta Oferta') . ' por ' . $inmueble . ' ($'
                . number_format((float) $purchaseOffer->precio_ofertado) . '). Revísala aquí y, si todo está bien, toca «Sí, estoy de acuerdo»: '
                . PortalOferta::urlConfirmar($purchaseOffer) . ' · Cualquier duda, aquí estoy.',
            default => match ($purchaseOffer->status) {
                'accepted' => '¡Hola' . ($nombre ? " {$nombre}" : '') . '! Buenas noticias: el propietario aceptó tu oferta por ' . $inmueble
                    . '. En tu Portal ya ves el siguiente paso: ' . $portal . ' · Te llamo para coordinar el apartado.',
                'rejected' => 'Hola' . ($nombre ? " {$nombre}" : '') . ', te cuento que esta vez el propietario no aceptó tu oferta por ' . $inmueble
                    . '. No te preocupes: ya tienes tus documentos listos y en tu Portal te dejé opciones que cuadran con lo que buscas: ' . $portal . ' · ¿Te late que veamos alguna?',
                default => abort(404),
            },
        };

        return redirect()->away('https://wa.me/52' . $tel . '?text=' . rawurlencode($texto));
    }
}
