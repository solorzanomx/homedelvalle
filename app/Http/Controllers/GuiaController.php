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

    /** Guías nuevas por situación (GuiasLeads). Públicas solo si ya están validadas; el equipo las ve antes desde el CRM. */
    public function ver(Request $request, string $slug)
    {
        abort_unless(isset(\App\Support\GuiasLeads::GUIAS[$slug]) && \App\Support\GuiasLeads::validada($slug), 404);
        if ($request->filled('l') && URL::hasValidSignature($request, false) && ($lead = FormSubmission::find($request->integer('l')))) {
            try {
                \App\Support\GuiasLeads::registrarApertura($lead, $slug);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->file(\App\Support\GuiasLeads::pdf($slug), ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . \Illuminate\Support\Str::slug(\App\Support\GuiasLeads::GUIAS[$slug]['titulo']) . '-Home-del-Valle.pdf"']);
    }

    /** "Desglose de tu sucesión" personal (liga firmada: tiene sus datos). 2026-12-05 */
    public function desglose(Request $request)
    {
        abort_unless($request->filled('l') && URL::hasValidSignature($request, false), 404);
        $lead = FormSubmission::findOrFail($request->integer('l'));
        $pdf = \App\Support\DesgloseSucesion::pdf($lead);
        abort_unless($pdf, 404);
        try {
            \App\Support\DesgloseSucesion::registrarApertura($lead);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->file($pdf, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Desglose-de-tu-sucesion-Home-del-Valle.pdf"',
            'X-Robots-Tag' => 'noindex, nofollow']);
    }

    /** «Panorama de tu caso» personal (liga firmada). Solo si ya está validado su tipo de caso (2026-12-21). */
    public function panorama(Request $request)
    {
        abort_unless($request->filled('l') && URL::hasValidSignature($request, false), 404);
        $lead = FormSubmission::findOrFail($request->integer('l'));
        abort_unless(\App\Support\PanoramaLegal::validado(\App\Support\PanoramaLegal::tipo($lead)), 404);
        $pdf = \App\Support\PanoramaLegal::pdf($lead);
        try {
            \App\Support\PanoramaLegal::registrarApertura($lead);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->file($pdf, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Panorama-de-tu-caso-Home-del-Valle.pdf"',
            'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
