<?php

namespace App\Http\Controllers;

use App\Models\PropertySendRecipient;
use App\Services\InteresadosService;
use Illuminate\Http\Request;

/**
 * Ligas personales de "Enviar a interesados" (dominio público, sin sesión):
 * /i/{token} registra el clic y lleva al inmueble; /baja/{token} da de baja (con botón: los antivirus de
 * correo abren las ligas solos, así que un GET nunca da de baja).
 */
class InteresadoPublicoController extends Controller
{
    public function __construct(private InteresadosService $svc) {}

    public function abrir(Request $request, string $token)
    {
        $r = PropertySendRecipient::where('token', $token)->with('property')->firstOrFail();
        $this->svc->registrarClic($r, $request->query('c') === 'wa' ? 'wa' : 'mail');
        $p = $r->property;

        return redirect()->route('propiedades.show', ['id' => $p->id, 'slug' => $p->slug]);
    }

    public function baja(string $token)
    {
        $r = PropertySendRecipient::where('token', $token)->firstOrFail();

        return view('interesados.baja', ['r' => $r, 'hecho' => (bool) $r->unsubscribed_at]);
    }

    public function confirmarBaja(string $token)
    {
        $r = PropertySendRecipient::where('token', $token)->firstOrFail();
        $this->svc->baja($r);

        return view('interesados.baja', ['r' => $r, 'hecho' => true]);
    }
}
