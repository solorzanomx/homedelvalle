<?php

namespace App\Http\Controllers;

use App\Models\ContactConsent;
use App\Support\Entregabilidad;
use Illuminate\Http\Request;

/**
 * Baja de un clic del encabezado List-Unsubscribe (2026-12-22, docs/funcionalidades/entregabilidad-correo.md).
 * GET muestra la página con botón (los antivirus abren las ligas solos: un GET nunca da de baja);
 * POST da de baja: lo manda Gmail/Yahoo con «List-Unsubscribe=One-Click» (sin CSRF) o el botón de la página.
 */
class CorreoBajaController extends Controller
{
    public function show(string $t)
    {
        $email = Entregabilidad::correoDe($t) ?? abort(404);

        return view('correo.baja', ['t' => $t, 'hecho' => (ContactConsent::estado($email, null)['email'] ?? null) === 'optout']);
    }

    public function confirmar(Request $request, string $t)
    {
        $email = Entregabilidad::correoDe($t) ?? abort(404);
        if ((ContactConsent::estado($email, null)['email'] ?? null) !== 'optout') {
            ContactConsent::registrar('email', 'optout', $email, null, $request->has('List-Unsubscribe') ? 'list-unsubscribe' : 'baja-correo');
        }
        if ($request->has('List-Unsubscribe')) {
            return response('', 200);
        }

        return view('correo.baja', ['t' => $t, 'hecho' => true]);
    }
}
