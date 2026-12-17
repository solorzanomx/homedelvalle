<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\RelacionEnvio;
use App\Support\RelacionLargoPlazo;
use Illuminate\Http\Request;

/** Relación a largo plazo: boletín trimestral, futuros vendedores (RelacionLargoPlazo, 2026-12-16). */
class RelacionController extends Controller
{
    public function index(Request $request)
    {
        $n = RelacionLargoPlazo::numeros();
        $ejemplo = RelacionLargoPlazo::pendientes()->first() ?? RelacionLargoPlazo::lista()->first();
        $vista = RelacionLargoPlazo::html($ejemplo, null, $request->user());
        $futuros = FormSubmission::where(fn ($q) => $q->where('tiene_inmueble', 'si')->orWhereNotNull('compro_at'))->orderByDesc('compro_at')->limit(50)->get();

        return view('admin.relacion.index', compact('n', 'vista', 'futuros'));
    }

    public function enviar(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['super_admin', 'admin'], true), 403, 'Solo un administrador manda el boletín.');
        $request->validate(['aviso' => 'accepted'], ['aviso.accepted' => 'Primero confirma que el Aviso de Privacidad incluye el envío de información del mercado.']);
        $r = RelacionLargoPlazo::enviar($request->user());

        return back()->with($r['enviados'] ? 'success' : 'error', "Boletín: {$r['enviados']} enviados"
            . ($r['detenidos'] ? ", {$r['detenidos']} detenidos por el modo prueba (no se reenvían solos)" : '')
            . ($r['fallidos'] ? ", {$r['fallidos']} fallidos" : '') . '.');
    }

    /** 🏠 ¿Tiene inmueble propio? / compró en… (ficha del lead) */
    public function inmueblePropio(Request $request, FormSubmission $formSubmission)
    {
        $d = $request->validate(['tiene_inmueble' => 'nullable|in:si,no', 'compro_at' => 'nullable|date|before_or_equal:today', 'compro_donde' => 'nullable|string|max:160']);
        $formSubmission->update(['tiene_inmueble' => $d['tiene_inmueble'] ?? null, 'compro_at' => $d['compro_at'] ?? null, 'compro_donde' => $d['compro_donde'] ?? null]);
        \App\Support\LeadSeguimiento::nota($formSubmission, '🏠 ' . (($d['tiene_inmueble'] ?? null) === 'si' ? 'Tiene inmueble propio. ' : '')
            . (! empty($d['compro_at']) ? 'Compró ' . (! empty($d['compro_donde']) ? 'en ' . $d['compro_donde'] . ' ' : '') . 'el ' . \Carbon\Carbon::parse($d['compro_at'])->format('d/m/Y') . ' (aviso a los ' . RelacionLargoPlazo::ANIOS_FUTURO_VENDEDOR . ' años).' : ''), $request->user());

        return back()->with('success', 'Guardado: futuro vendedor.');
    }

    /** Liga pública del boletín: registra el clic y lleva a su destino. */
    public function ir(string $token, string $que)
    {
        $e = RelacionEnvio::where('token', $token)->first();
        abort_unless($e && in_array($que, ['articulo', 'calculadora', 'referido', 'mercado'], true), 404);
        RelacionLargoPlazo::registrarClic($e, $que);

        return redirect()->away(RelacionLargoPlazo::destino($que, $e->lead));
    }
}
