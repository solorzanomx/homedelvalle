<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Support\GuiaIntestado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/** Guías descargables para leads (dominio público, sin sesión). */
class GuiaController extends Controller
{
    public function intestado(Request $request)
    {
        if ($request->filled('l') && URL::hasValidSignature($request, false) && ($lead = FormSubmission::find($request->integer('l')))) {
            try {
                GuiaIntestado::registrarApertura($lead);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->file(GuiaIntestado::pdf(), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Herencia-sin-testamento-Home-del-Valle.pdf"',
        ]);
    }
}
