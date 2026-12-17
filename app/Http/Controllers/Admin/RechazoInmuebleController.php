<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\InmuebleRechazo;
use App\Models\Property;
use App\Support\RechazosInmueble;
use Illuminate\Http\Request;

/** 👎 No le gustó este inmueble, pero sigue buscando (RechazosInmueble, 2026-12-16). Ficha del lead y app. */
class RechazoInmuebleController extends Controller
{
    public function store(Request $request, FormSubmission $formSubmission)
    {
        $d = $request->validate([
            'property_id' => 'nullable|integer|exists:properties,id',
            'inmueble_texto' => 'nullable|string|max:200',
            'motivo' => 'required|in:' . implode(',', array_keys(InmuebleRechazo::MOTIVOS)),
            'nota' => 'nullable|string|max:500',
        ]);
        if (empty($d['property_id']) && trim((string) ($d['inmueble_texto'] ?? '')) === '') {
            return back()->with('error', 'Elige el inmueble o escribe cuál fue.');
        }
        $p = ! empty($d['property_id']) ? Property::find($d['property_id']) : null;
        RechazosInmueble::registrar($formSubmission, $p, $d['inmueble_texto'] ?? null, $d['motivo'], $d['nota'] ?? null, $request->user());

        return back()->with('success', 'Anotado: no le gustó' . ($p ? ' «' . $p->title . '»' : '') . ' (' . mb_strtolower(InmuebleRechazo::MOTIVOS[$d['motivo']]) . '). Sigue buscando: ya no se le ofrece'
            . (in_array($d['motivo'], ['precio', 'zona'], true) ? ' ni otros iguales' : '') . '. Sin seguimiento por WhatsApp: le llega lo nuevo que le cuadre' . (\App\Support\LeadResumen::correoReal($formSubmission->email) ? ' y, mientras, un artículo al mes por correo.' : ' (no tiene correo para nutrición).'));
    }
}
