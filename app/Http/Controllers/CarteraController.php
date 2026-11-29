<?php

namespace App\Http\Controllers;

use App\Models\CarteraInvitacion;
use App\Models\FormSubmission;
use App\Services\CarteraService;
use Illuminate\Http\Request;

/**
 * Cartera con permiso (docs/funcionalidades/cartera-con-permiso.md).
 * Públicas (sin sesión): /cartera/{token} muestra el formulario; SOLO un POST da el permiso o la baja
 * (los antivirus de correo abren las ligas solos). CRM: invitar desde la ficha del lead.
 */
class CarteraController extends Controller
{
    public function __construct(private CarteraService $svc) {}

    public function show(string $token)
    {
        $inv = CarteraInvitacion::where('token', $token)->with(['lead', 'client'])->firstOrFail();

        return view('cartera.show', ['inv' => $inv, 'd' => $this->svc->prellenado($inv), 'estado' => null]);
    }

    public function guardar(Request $request, string $token)
    {
        $inv = CarteraInvitacion::where('token', $token)->with(['lead', 'client'])->firstOrFail();

        if ($request->input('accion') === 'no') {
            $this->svc->declinar($inv);

            return view('cartera.show', ['inv' => $inv, 'd' => [], 'estado' => 'no']);
        }

        $d = $request->validate([
            'operacion' => 'required|in:comprar,rentar',
            'tipo' => 'nullable|in:' . implode(',', array_keys(CarteraService::TIPOS)),
            'desde' => 'nullable|string|max:20',
            'hasta' => 'nullable|string|max:20',
            'recamaras' => 'nullable|in:' . implode(',', array_keys(CarteraService::RECAMARAS)),
            'colonias' => 'nullable|string|max:250',
            'correo' => 'nullable|boolean',
            'whatsapp' => 'nullable|boolean',
        ]);
        if (! $request->boolean('correo') && ! $request->boolean('whatsapp')) {
            return back()->withInput()->withErrors(['correo' => 'Elige al menos un medio para avisarte.']);
        }
        $this->svc->confirmar($inv, $d + ['correo' => $request->boolean('correo'), 'whatsapp' => $request->boolean('whatsapp')]);

        return view('cartera.show', ['inv' => $inv->fresh(), 'd' => $inv->fresh()->data, 'estado' => 'si']);
    }

    /** Desde la ficha del lead: por correo (sale ya) o por WhatsApp (abre wa.me con la liga). */
    public function invitar(Request $request, FormSubmission $formSubmission)
    {
        $canal = $request->input('canal') === 'whatsapp' ? 'whatsapp' : 'email';
        if ($canal === 'email' && ! \App\Models\ContactConsent::correo($formSubmission->email)) {
            return back()->with('error', 'Este lead no tiene un correo válido: invítalo por WhatsApp.');
        }
        $inv = $this->svc->invitar($formSubmission, $request->user(), $canal);

        if ($canal === 'whatsapp') {
            $tel = \App\Models\ContactConsent::telefono($formSubmission->phone);
            if (! $tel) {
                return back()->with('error', 'Este lead no tiene WhatsApp.');
            }

            return redirect('https://wa.me/52' . $tel . '?text=' . urlencode($this->svc->mensajeWhatsApp($inv, $request->user())));
        }

        return back()->with($inv->email_status === 'enviado' ? 'success' : 'error', match ($inv->email_status) {
            'enviado' => 'Invitación enviada por correo.',
            'detenido' => 'Invitación creada, pero el correo se detuvo (modo prueba activo).',
            default => 'No se pudo enviar el correo de invitación.',
        });
    }
}
