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

        // Oferta desde el Portal (2026-12-07): también la operación que el asesor le habilitó para ofertar
        $operation = \App\Support\PortalOferta::operacionDe($client);
        if (!$operation) {
            return redirect()->route('portal.dashboard');
        }
        $operation->load('property.photos');

        $property = $operation->property;
        // Solo SUS ofertas y SU estado: nunca las de otros compradores ni la etapa del trato del vendedor
        $offer    = \App\Support\PortalOferta::ofertaDe($operation, $client);
        $stage    = \App\Support\PortalOferta::etapa($operation, $client, $offer);
        $bloqueo  = \App\Support\PortalOferta::bloqueo($operation, $client);
        $asesor   = \App\Support\AsesorPortal::para($client, $operation->user, 'Hola, soy ' . $client->name . '. Tengo una pregunta sobre mi oferta' . ($property ? ' por ' . $property->title : '') . '.');

        return view('portal.mi-compra', compact('client', 'property', 'operation', 'stage', 'offer', 'bloqueo', 'asesor'));
    }

    /** El comprador genera su Carta Oferta (mismo documento que el CRM). */
    public function ofertar(\Illuminate\Http\Request $request)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        abort_unless($client, 403);
        $operation = \App\Support\PortalOferta::operacionDe($client);
        abort_unless($operation, 404);

        $num = fn ($v) => $v === null || $v === '' ? null : preg_replace('/[^0-9.]/', '', (string) $v);
        $request->merge([
            'precio_ofertado' => $num($request->input('precio_ofertado')),
            'monto_apartado' => $num($request->input('monto_apartado')),
            'pago_firma_contrato' => $num($request->input('pago_firma_contrato')),
        ]);
        $d = $request->validate([
            'precio_ofertado' => 'required|numeric|min:1',
            'monto_apartado' => 'nullable|numeric|min:0',
            'pago_firma_contrato' => 'nullable|numeric|min:0',
            'forma_pago' => 'required|in:' . implode(',', array_keys(\App\Support\PortalOferta::FORMAS_PAGO)),
            'forma_pago_detalle' => 'nullable|string|max:120',
            'vigencia_dias' => 'required|in:' . implode(',', \App\Support\PortalOferta::VIGENCIAS),
            'comentarios' => 'nullable|string|max:1000',
            'first_name' => ($client->first_name ? 'nullable' : 'required') . '|string|max:80',
            'last_name_paterno' => ($client->last_name_paterno ? 'nullable' : 'required') . '|string|max:80',
            'last_name_materno' => 'nullable|string|max:80',
            'revision_digital' => 'nullable|boolean',
            'confirmo' => 'accepted',
        ], [
            'precio_ofertado.required' => 'Escribe el precio que ofreces.',
            'forma_pago.required' => 'Elige cómo vas a pagar.',
            'first_name.required' => 'Escribe tu nombre como aparece en tu identificación.',
            'last_name_paterno.required' => 'Escribe tu apellido paterno.',
            'confirmo.accepted' => 'Confirma que leíste los lineamientos y que tus datos son correctos.',
        ]);

        $oferta = \App\Support\PortalOferta::crear($operation, $client, $d, Auth::user(), $request->ip());

        return redirect()->route('portal.mi-compra')->with('success', 'Listo: tu oferta ' . $oferta->folio . ' quedó registrada. Tu asesor la revisa y se la presenta al propietario.');
    }

    /** PDF de SU oferta (autoriza por pertenencia: la oferta es de este comprador). */
    public function descargarOferta(\App\Models\PurchaseOffer $offer)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        abort_unless($client && (int) $offer->client_id === (int) $client->id, 404);
        if (! $offer->last_pdf_path || ! is_file($offer->last_pdf_path)) {
            app(\App\Services\PurchaseOfferGeneratorService::class)->generatePdf($offer);
            $offer->refresh();
        }

        return response()->file($offer->last_pdf_path, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Carta-Oferta-' . $offer->folio . '.pdf"']);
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
