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
        // Acompañante: ve el proceso del comprador, sin poder hacer nada en su nombre
        $soloLectura = \App\Support\PortalOferta::acompanaA($client);
        $titular  = $client;
        $client   = $soloLectura ?? $client;

        $property = $operation->property;
        // Solo SUS ofertas y SU estado: nunca las de otros compradores ni la etapa del trato del vendedor
        $offer    = \App\Support\PortalOferta::ofertaDe($operation, $client);
        // Comprador adicional (pareja, socio): ve la oferta aceptada del trato (2026-12-20)
        if (! $offer && \App\Support\OfertaAceptada::rolDe($client, $operation) === 'comprador') {
            $offer = \App\Support\OfertaAceptada::aceptada($operation);
        }
        $stage    = \App\Support\PortalOferta::etapa($operation, $client, $offer);
        $bloqueo  = \App\Support\PortalOferta::bloqueo($operation, $client);   // $client = el comprador (también para su acompañante)
        $asesor   = \App\Support\AsesorPortal::para($client, $operation->user, 'Hola, soy ' . $titular->name . '. Tengo una pregunta sobre ' . ($soloLectura ? 'la compra de ' . $client->name : 'mi oferta') . ($property ? ' por ' . $property->title : '') . '.');
        $camino   = \App\Support\CaminoComprador::para($client, $operation, $offer, $stage);

        // Si no se la aceptan: opciones que le cuadran (misma regla que Enviar a interesados), sin el que ofertó
        $opciones = ! $soloLectura && in_array($stage, ['no_aceptada', 'vencida'], true)
            ? collect(app(\App\Services\InteresadosService::class)->inmueblesPara($client))
                ->reject(fn ($f) => $f['property']->id === $operation->property_id || ! empty($f['rechazado']))->take(6)
                ->map(fn ($f) => ['property' => $f['property']->loadMissing('photos'), 'motivos' => array_slice((array) $f['motivos'], 0, 2),
                    'url' => \App\Support\PortalComprador::urlPublica($f['property'])])->values()
            : collect();
        $sala = $offer && \App\Support\SalaDocumentos::abierta($offer) ? \App\Support\SalaDocumentos::url($offer) : null;

        return view('portal.mi-compra', compact('client', 'property', 'operation', 'stage', 'offer', 'bloqueo', 'asesor', 'camino', 'opciones', 'sala', 'soloLectura'));
    }

    /** El comprador genera su Carta Oferta (mismo documento que el CRM). */
    public function ofertar(\Illuminate\Http\Request $request)
    {
        // Vista previa del asesor: ve el formulario, pero nunca genera una oferta a nombre del cliente
        if (session('impersonating_as')) {
            return redirect()->route('portal.mi-compra')->with('error', 'Estás en vista previa: la oferta solo la puede generar el cliente.');
        }
        $client = $this->portalService->getClientForUser(Auth::user());
        abort_unless($client, 403);
        $operation = \App\Support\PortalOferta::operacionDe($client);
        abort_unless($operation, 404);
        // Acompañante (papá que le ayuda a su hija): llena la propuesta A NOMBRE del comprador; el comprador la confirma
        $ayudante = \App\Support\PortalOferta::acompanaA($client) ? $client : null;
        $comprador = $ayudante ? \App\Support\PortalOferta::acompanaA($client) : $client;

        $num = fn ($v) => $v === null || $v === '' ? null : preg_replace('/[^0-9.]/', '', (string) $v);
        $request->merge([
            'precio_ofertado' => $num($request->input('precio_ofertado')),
            'monto_apartado' => $num($request->input('monto_apartado')),
            'pago_firma_contrato' => $num($request->input('pago_firma_contrato')),
            'monto_contado' => $num($request->input('monto_contado')),
            'monto_credito' => $num($request->input('monto_credito')),
        ]);
        $d = $request->validate([
            'precio_ofertado' => 'required|numeric|min:1',
            'monto_apartado' => 'nullable|numeric|min:0',
            'pago_firma_contrato' => 'nullable|numeric|min:0',
            'forma_pago' => 'required|in:' . implode(',', array_keys(\App\Support\PortalOferta::FORMAS_PAGO)),
            'forma_pago_detalle' => 'nullable|string|max:120',
            'monto_contado' => 'nullable|numeric|min:0',
            'monto_credito' => 'nullable|numeric|min:0',
            'vigencia_dias' => 'required|in:' . implode(',', \App\Support\PortalOferta::VIGENCIAS),
            'comentarios' => 'nullable|string|max:1000',
            'first_name' => ($comprador->first_name ? 'nullable' : 'required') . '|string|max:80',
            'last_name_paterno' => ($comprador->last_name_paterno ? 'nullable' : 'required') . '|string|max:80',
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

        $oferta = \App\Support\PortalOferta::crear($operation, $comprador, $d, Auth::user(), $request->ip(), $ayudante);

        return redirect()->route('portal.mi-compra')->with('success', $ayudante
            ? 'Listo: la propuesta ' . $oferta->folio . ' quedó lista. Ahora ' . $comprador->name . ' tiene que confirmarla con un clic en su Portal; avísale.'
            : 'Listo: tu oferta ' . $oferta->folio . ' quedó registrada. Tu asesor la revisa y se la presenta al propietario.');
    }

    /** PDF de SU oferta (autoriza por pertenencia: la oferta es de este comprador). */
    public function descargarOferta(\App\Models\PurchaseOffer $offer)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $comprador = $client ? (\App\Support\PortalOferta::acompanaA($client) ?? $client) : null;
        $deUnComprador = $comprador && $offer->status === 'accepted' && $offer->operation
            && \App\Support\OfertaAceptada::rolDe($comprador, $offer->operation) === 'comprador';   // comprador adicional: la aceptada (2026-12-20)
        abort_unless($comprador && ((int) $offer->client_id === (int) $comprador->id || $deUnComprador), 404);
        // La firmada (DocuSign, papel) manda; si no, el formato vigente (sin nombre del propietario)
        $path = match (true) {
            request('doc') === 'aceptacion' => $offer->status === 'accepted' ? \App\Support\OfertaAceptada::pdfAceptacion($offer) : null,
            (bool) $offer->firmada_path => \App\Support\OfertaAceptada::pdf($offer),
            default => app(\App\Services\PurchaseOfferGeneratorService::class)->pdfVigente($offer),
        };
        abort_unless($path, 404);

        return response()->file($path, ['Content-Type' => mime_content_type($path) ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="Carta-Oferta-' . $offer->folio . '.pdf"']);
    }

    /** El recibo de apartado del trato (firmado fuera o generado): solo compradores y vendedores de ESE trato. */
    public function reciboApartado(\App\Models\Operation $operation)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $comprador = $client ? (\App\Support\PortalOferta::acompanaA($client) ?? $client) : null;
        abort_unless($comprador && \App\Support\OfertaAceptada::rolDe($comprador, $operation), 404);
        $doc = \App\Support\OfertaAceptada::recibosApartado($operation)->first();
        $path = $doc ? \App\Support\SecureFiles::locate($doc->file_path) : null;
        abort_unless($path, 404);

        return response()->file($path, ['Content-Type' => mime_content_type($path) ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="Recibo-de-apartado.' . (pathinfo($path, PATHINFO_EXTENSION) ?: 'pdf') . '"']);
    }

    /** El vendedor ve la Carta Oferta aceptada de su inmueble (solo si es vendedor de ESE trato). */
    public function ofertaAceptadaVendedor(\App\Models\Operation $operation)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        abort_unless($client && \App\Support\OfertaAceptada::rolDe($client, $operation) === 'vendedor', 404);
        $o = \App\Support\OfertaAceptada::aceptada($operation);
        $path = $o ? (request('doc') === 'aceptacion' ? \App\Support\OfertaAceptada::pdfAceptacion($o) : \App\Support\OfertaAceptada::pdf($o)) : null;
        abort_unless($path, 404);

        return response()->file($path, ['Content-Type' => mime_content_type($path) ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="Oferta-aceptada-' . \App\Support\OfertaAceptada::folio($o) . '.pdf"']);
    }

    /** "Me equivoqué": anula la oferta en revisión y abre el formulario con sus datos para corregirlos (2026-12-08). */
    public function corregirOferta(\App\Models\PurchaseOffer $offer)
    {
        abort_if(session('impersonating_as'), 403, 'En la vista previa no se corrige la oferta del cliente.');
        $client = $this->portalService->getClientForUser(Auth::user());
        $comprador = $client ? (\App\Support\PortalOferta::acompanaA($client) ?? $client) : null;
        abort_unless($comprador && (int) $offer->client_id === (int) $comprador->id, 404);
        $datos = \App\Support\PortalOferta::corregir($offer, $client->id !== $comprador->id ? $client->name : null);

        return redirect()->to(route('portal.mi-compra') . '#oferta')->withInput($datos)
            ->with('success', 'Tu oferta ' . $offer->folio . ' quedó anulada. Corrige lo que necesites y genera la nueva: es la que tu asesor presenta.');
    }

    /** "Quiero visitarlo" desde las opciones que le cuadran: tarea para hoy a su asesor. */
    public function quiereVisitar(\App\Models\Property $property)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        abort_unless($client && ! \App\Support\PortalOferta::acompanaA($client) && $property->status === 'available', 404);
        \App\Support\PortalOferta::quiereVisitar($client, $property);

        return back()->with('success', 'Listo: tu asesor te contacta hoy para agendar la visita a ' . $property->title . '.');
    }

    /** Confirmar desde el Portal la oferta que le llenó su asesor. */
    public function confirmarOferta(\Illuminate\Http\Request $request, \App\Models\PurchaseOffer $offer)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        abort_unless($client && (int) $offer->client_id === (int) $client->id && $offer->status === 'pending', 404);
        \App\Support\PortalOferta::confirmar($offer, $request->ip());

        return redirect()->route('portal.mi-compra')->with('success', 'Confirmaste tu oferta ' . $offer->folio . '. Tu asesor ya lo sabe.');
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
