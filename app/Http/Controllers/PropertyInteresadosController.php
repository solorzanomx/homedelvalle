<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertySend;
use App\Models\PropertySendRecipient;
use App\Services\InteresadosService;
use App\Support\ModoPrueba;
use Illuminate\Http\Request;

/** "Enviar a interesados" desde la ficha de la propiedad (docs/funcionalidades/enviar-a-interesados.md). */
class PropertyInteresadosController extends Controller
{
    public function __construct(private InteresadosService $svc) {}

    public function index(Property $property)
    {
        $property->load('marketColonia', 'photos');
        $candidatos = $this->svc->candidatos($property);

        $envios = PropertySend::where('property_id', $property->id)
            ->with(['user', 'recipients' => fn ($q) => $q->orderBy('id'), 'recipients.message'])
            ->latest()->get();

        return view('properties.interesados', [
            'property' => $property,
            'candidatos' => $candidatos,
            'envios' => $envios,
            'asunto' => $this->svc->asuntoSugerido($property),
            'intro' => $this->svc->introSugerida($property),
            'precio' => InteresadosService::precio($property),
            'modoPrueba' => ModoPrueba::activo(),
            'publica' => $this->esPublica($property),
        ]);
    }

    /** La liga personal lleva a la ficha pública: sin publicar, daría 404. */
    private function esPublica(Property $property): bool
    {
        return Property::publiclyVisible()->whereKey($property->id)->exists();
    }

    public function store(Request $request, Property $property)
    {
        if (! $this->esPublica($property)) {
            return back()->with('error', 'Publica la propiedad en el sitio antes de enviarla: la liga del mensaje llevaría a una página que no existe.');
        }
        $data = $request->validate([
            'keys' => 'required|array|min:1',
            'keys.*' => 'string|max:40',
            'subject' => 'required|string|max:150',
            'intro' => 'nullable|string|max:1500',
            'con_correo' => 'nullable|boolean',
        ], ['keys.required' => 'Elige al menos a una persona.']);

        $envio = $this->svc->enviar($property, $request->user(), $data['keys'], $data['subject'], $data['intro'] ?? null, $request->boolean('con_correo'));
        $n = $envio->recipients()->count();
        $wa = $envio->recipients()->whereNotNull('phone')->count();

        return redirect()->route('properties.interesados', $property)
            ->with('success', "Envío listo: {$n} persona(s), {$envio->emails_sent} correo(s) enviados. Faltan {$wa} WhatsApp por mandar (botón verde en cada persona).");
    }

    public function whatsapp(Request $request, PropertySendRecipient $recipient)
    {
        if (! $recipient->phone) {
            return back()->with('error', 'Esta persona no tiene WhatsApp o pidió no recibir mensajes.');
        }
        $this->svc->marcarWhatsApp($recipient, $request->user());

        return redirect('https://wa.me/52' . $recipient->phone . '?text=' . urlencode($this->svc->mensajeWhatsApp($recipient, $request->user())));
    }

    public function noWhatsapp(Request $request, PropertySendRecipient $recipient)
    {
        $this->svc->bajaWhatsApp($recipient, $request->user());

        return back()->with('success', 'Listo: ' . ($recipient->name ?: 'esta persona') . ' ya no recibirá opciones por WhatsApp.');
    }

    /**
     * Desde la ficha del comprador (Vender → Compradores): mandarle UN inmueble que le cuadra.
     * Pasa por el mismo envío (permisos, sin repetir, liga personal); por WhatsApp abre wa.me al instante.
     */
    public function enviarUno(Request $request, Property $property, \App\Models\Client $client)
    {
        $canal = $request->input('canal') === 'mail' ? 'mail' : 'wa';
        if (! Property::publiclyVisible()->whereKey($property->id)->exists()) {
            return back()->with('error', 'Publica la propiedad en el sitio antes de enviarla.');
        }
        $envio = $this->svc->enviar($property, $request->user(), ['client:' . $client->id],
            $this->svc->asuntoSugerido($property), $this->svc->introSugerida($property), $canal === 'mail');
        $r = $envio->recipients()->first();
        if (! $r) {
            $envio->delete();

            return back()->with('error', 'No se envió: ya lo recibió, se dio de baja o ya no le cuadra.');
        }
        if ($canal === 'wa') {
            if (! $r->phone) {
                return back()->with('error', 'No tiene WhatsApp o pidió no recibir mensajes.');
            }
            $this->svc->marcarWhatsApp($r, $request->user());

            return redirect('https://wa.me/52' . $r->phone . '?text=' . urlencode($this->svc->mensajeWhatsApp($r, $request->user())));
        }

        return back()->with($r->email_status === 'enviado' ? 'success' : 'error',
            'Correo: ' . (\App\Models\PropertySendRecipient::ESTADOS_CORREO[$r->email_status] ?? $r->email_status) . '.');
    }
}
