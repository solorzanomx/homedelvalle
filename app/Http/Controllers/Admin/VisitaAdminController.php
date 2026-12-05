<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Interaction;
use App\Support\VisitaCambios;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Cambiar fecha / cancelar / borrar una visita desde el CRM (2026-12-04). Misma regla que la app del celular:
 * App\Support\VisitaCambios. docs/funcionalidades/agendar-visitas.md
 */
class VisitaAdminController extends Controller
{
    public function fecha(Request $request, Interaction $interaction)
    {
        abort_unless($interaction->type === 'visit', 404);
        $d = $request->validate(['fecha' => 'required|date|after_or_equal:today', 'hora' => 'required|date_format:H:i'],
            ['fecha.after_or_equal' => 'Esa fecha ya pasó.']);
        $cuando = Carbon::parse($d['fecha'] . ' ' . $d['hora']);
        if ($error = VisitaCambios::reprogramar($interaction, $cuando, $request->user())) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Visita cambiada al ' . $cuando->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a') . '. Avísale la nueva fecha.');
    }

    public function cancelar(Request $request, Interaction $interaction)
    {
        abort_unless($interaction->type === 'visit', 404);
        VisitaCambios::cancelar($interaction, $request->user());

        return back()->with('success', 'Visita cancelada. Avísale por WhatsApp.');
    }

    public function borrar(Interaction $interaction)
    {
        abort_unless($interaction->type === 'visit', 404);

        return VisitaCambios::borrar($interaction)
            ? back()->with('success', 'Visita borrada.')
            : back()->with('error', 'Ya se le mandó algo de esta visita: cancélala para que quede el registro.');
    }
}
