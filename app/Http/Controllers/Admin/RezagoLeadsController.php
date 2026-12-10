<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LeadSeguimiento;
use App\Support\RezagoLeads;
use Illuminate\Http\Request;

/** Ponerse al día con los leads sin atender (docs/funcionalidades/rezago-leads.md). */
class RezagoLeadsController extends Controller
{
    public function index()
    {
        $grupos = RezagoLeads::agrupados();

        return view('admin.form-submissions.rezago', ['grupos' => $grupos, 'total' => $grupos->sum(fn ($g) => $g['leads']->count())]);
    }

    /** Cierra en lote los de fuera de Benito Juárez sin atender (motivo «fuera de zona»; nunca se borran). */
    public function cerrarFuera(Request $request)
    {
        $n = 0;
        foreach (RezagoLeads::query()->where('zona', 'fuera')->get() as $l) {
            LeadSeguimiento::cerrar($l, 'fuera_de_zona', $request->user(), 'Cerrado en «Ponerse al día» (fuera de Benito Juárez).');
            $n++;
        }

        return back()->with('success', "Cerré {$n} leads de fuera de Benito Juárez (quedan en Perdidos con motivo «fuera de zona»).");
    }
}
