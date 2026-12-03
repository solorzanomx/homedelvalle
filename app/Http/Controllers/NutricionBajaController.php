<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Support\LeadNutricion;

/** Baja de la nutrición desde el correo (dominio público, sin sesión). Un GET nunca da de baja (antivirus abren ligas). */
class NutricionBajaController extends Controller
{
    public function show(string $token)
    {
        FormSubmission::where('nutricion_token', $token)->firstOrFail();

        return view('nutricion.baja', ['token' => $token, 'hecho' => false]);
    }

    public function confirmar(string $token)
    {
        LeadNutricion::baja(FormSubmission::where('nutricion_token', $token)->firstOrFail());

        return view('nutricion.baja', ['token' => $token, 'hecho' => true]);
    }
}
