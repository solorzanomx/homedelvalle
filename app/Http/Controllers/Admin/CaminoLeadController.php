<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Support\CaminoLead;
use Illuminate\Http\Request;

/** «✓ Hecho» / deshacer un paso del 🧭 Camino de este lead (docs/funcionalidades/camino-del-lead.md). */
class CaminoLeadController extends Controller
{
    public function store(Request $request, FormSubmission $formSubmission)
    {
        $d = $request->validate(['paso' => 'required|integer|min:1|max:10', 'hecho' => 'required|boolean']);
        $ok = CaminoLead::marcar($formSubmission, (int) $d['paso'], (bool) $d['hecho'], $request->user());

        return back()->with($ok ? 'success' : 'error', $ok ? ($d['hecho'] ? 'Paso marcado como hecho.' : 'Marca quitada.') : 'Ese paso no se puede marcar aquí.');
    }
}
